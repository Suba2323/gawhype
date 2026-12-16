<?php

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
$dbError = '';

$summary = [
    'total_logins' => 0,
    'video_views' => 0,
    'instagram_clicks' => 0,
    'active_users' => 0,
    'recent_activities' => 0,
    'new_users' => 0,
    'logins_7d' => 0,
    'total_videos' => 0,
    'published_videos' => 0,
];
$trend = [];
$typeCounts = [];
$recentActivity = [];
$latestUsers = [];
$latestLogins = [];
$catalogTotals = [];
$registeredCount = null;

try {
    $registeredCount = (int) db()->query('SELECT COUNT(*) FROM users')->fetch_row()[0];
} catch (Throwable $error) {
    error_log('Dashboard registration total failed: ' . $error->getMessage());
}

try {
    $catalogTotals = db()->query(
        "SELECT
            COUNT(CASE WHEN section = 'publications' THEN 1 END) AS publications,
            COUNT(CASE WHEN section = 'publications' AND category = 'articles' THEN 1 END) AS articles,
            COUNT(CASE WHEN section = 'publications' AND category = 'surveys' THEN 1 END) AS surveys,
            COUNT(CASE WHEN section = 'publications' AND category = 'reports' THEN 1 END) AS reports,
            COUNT(CASE WHEN section = 'knowledge-collection' THEN 1 END) AS knowledge
         FROM catalog_entries"
    )->fetch_assoc();
} catch (Throwable $error) {
    error_log('Dashboard catalog totals failed: ' . $error->getMessage());
}

try {
    $conn = db();

    $summaryRow = $conn->query(
        "SELECT
            (SELECT COUNT(*) FROM login_history WHERE login_status = 'success') AS total_logins,
            (SELECT COUNT(*) FROM user_activity WHERE activity_type = 'video_view') AS video_views,
            (SELECT COUNT(*) FROM user_activity WHERE activity_type = 'instagram_click') AS instagram_clicks,
            (SELECT COUNT(*) FROM (
                SELECT firebase_uid AS uid FROM login_history
                WHERE login_status = 'success' AND login_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                UNION
                SELECT firebase_uid AS uid FROM user_activity
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ) AS active_members) AS active_users,
            (SELECT COUNT(*) FROM user_activity WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS recent_activities,
            (SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS new_users,
            (SELECT COUNT(*) FROM login_history WHERE login_status = 'success' AND login_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS logins_7d,
            (SELECT COUNT(*) FROM videos) AS total_videos,
            (SELECT COUNT(*) FROM videos WHERE status = 'published') AS published_videos"
    )->fetch_assoc();

    if (is_array($summaryRow)) {
        $summary = array_map('intval', $summaryRow);
    }

    $today = (string) $conn->query('SELECT DATE(NOW()) AS today')->fetch_assoc()['today'];
    $activityByDay = [];
    $loginByDay = [];

    $activityRows = $conn->query(
        'SELECT DATE(created_at) AS day, COUNT(*) AS total
         FROM user_activity
         WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
         GROUP BY DATE(created_at)'
    );
    while ($row = $activityRows->fetch_assoc()) {
        $activityByDay[(string) $row['day']] = (int) $row['total'];
    }

    $loginRows = $conn->query(
        "SELECT DATE(login_at) AS day, COUNT(*) AS total
         FROM login_history
         WHERE login_status = 'success' AND login_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
         GROUP BY DATE(login_at)"
    );
    while ($row = $loginRows->fetch_assoc()) {
        $loginByDay[(string) $row['day']] = (int) $row['total'];
    }

    for ($offset = 13; $offset >= 0; $offset--) {
        $day = date('Y-m-d', strtotime($today . ' -' . $offset . ' days'));
        $trend[] = [
            'day' => $day,
            'label' => date('M j', strtotime($day)),
            'activity' => $activityByDay[$day] ?? 0,
            'logins' => $loginByDay[$day] ?? 0,
        ];
    }

    $typeRows = $conn->query('SELECT activity_type, COUNT(*) AS total FROM user_activity GROUP BY activity_type');
    while ($row = $typeRows->fetch_assoc()) {
        $typeCounts[(string) $row['activity_type']] = (int) $row['total'];
    }

    $recentActivity = $conn->query(
        'SELECT a.firebase_uid, a.email, a.activity_type, a.page, a.details, a.created_at, u.display_name
         FROM user_activity a
         LEFT JOIN users u ON u.firebase_uid = a.firebase_uid
         ORDER BY a.created_at DESC, a.id DESC
         LIMIT 10'
    )->fetch_all(MYSQLI_ASSOC);

    $latestUsers = $conn->query(
        'SELECT firebase_uid, email, display_name, created_at
         FROM users
         ORDER BY created_at DESC, id DESC
         LIMIT 6'
    )->fetch_all(MYSQLI_ASSOC);

    $latestLogins = $conn->query(
        "SELECT lh.firebase_uid, lh.email, lh.login_status, lh.login_at, u.display_name
         FROM login_history lh
         LEFT JOIN users u ON u.firebase_uid = lh.firebase_uid
         ORDER BY lh.login_at DESC, lh.id DESC
         LIMIT 5"
    )->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $error) {
    $dbError = 'Dashboard activity could not be loaded. Check the database and applied migrations.';
    error_log('Admin dashboard error: ' . $error->getMessage());
}

$videoActivity = ($typeCounts['video_click'] ?? 0) + ($typeCounts['video_view'] ?? 0);
$instagramActivity = $typeCounts['instagram_click'] ?? 0;
$loginActivity = $typeCounts['login'] ?? 0;
$otherActivity = max(0, array_sum($typeCounts) - $videoActivity - $instagramActivity - $loginActivity);
$trackedTotal = array_sum($typeCounts);

$donutSegments = [
    ['label' => 'Videos', 'value' => $videoActivity, 'color' => '#741f4e'],
    ['label' => 'Instagram', 'value' => $instagramActivity, 'color' => '#c04478'],
    ['label' => 'Sign-ins', 'value' => $loginActivity, 'color' => '#e0a2bd'],
    ['label' => 'Other', 'value' => $otherActivity, 'color' => '#d8c3ce'],
];

$donutStops = [];
$donutAngle = 0.0;
if ($trackedTotal > 0) {
    foreach ($donutSegments as $segment) {
        if ($segment['value'] <= 0) {
            continue;
        }
        $nextAngle = $donutAngle + ($segment['value'] / $trackedTotal) * 360;
        $donutStops[] = $segment['color'] . ' ' . round($donutAngle, 2) . 'deg ' . round($nextAngle, 2) . 'deg';
        $donutAngle = $nextAngle;
    }
}
$donutBackground = $donutStops === []
    ? '#eadde4 0deg 360deg'
    : implode(', ', $donutStops);

$chartWidth = 760;
$chartHeight = 232;
$chartLeft = 38;
$chartRight = 14;
$chartTop = 16;
$chartBottom = 32;
$plotWidth = $chartWidth - $chartLeft - $chartRight;
$plotHeight = $chartHeight - $chartTop - $chartBottom;
$trendCount = count($trend);
$maxTrend = 1;
foreach ($trend as $point) {
    $maxTrend = max($maxTrend, $point['activity'], $point['logins']);
}
$maxTrend = (int) ceil($maxTrend * 1.15);
$stepX = $trendCount > 1 ? $plotWidth / ($trendCount - 1) : 0;

$activityPolyline = [];
$loginPolyline = [];
$areaPath = 'M ' . $chartLeft . ' ' . ($chartTop + $plotHeight);

foreach ($trend as $index => $point) {
    $x = $chartLeft + ($index * $stepX);
    $activityY = $chartTop + $plotHeight - (($point['activity'] / $maxTrend) * $plotHeight);
    $loginY = $chartTop + $plotHeight - (($point['logins'] / $maxTrend) * $plotHeight);

    $activityPolyline[] = round($x, 1) . ',' . round($activityY, 1);
    $loginPolyline[] = round($x, 1) . ',' . round($loginY, 1);
    $areaPath .= ' L ' . round($x, 1) . ' ' . round($activityY, 1);
}
$areaPath .= ' L ' . ($chartLeft + $plotWidth) . ' ' . ($chartTop + $plotHeight) . ' Z';

$gridLines = [];
for ($line = 0; $line <= 4; $line++) {
    $y = $chartTop + ($plotHeight / 4) * $line;
    $value = (int) round($maxTrend - ($maxTrend / 4) * $line);
    $gridLines[] = ['y' => $y, 'value' => $value];
}

$hasTrendData = false;
foreach ($trend as $point) {
    if ($point['activity'] > 0 || $point['logins'] > 0) {
        $hasTrendData = true;
        break;
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Dashboard overview</h1>
        <p>Registrations, published and draft content, and activity across GAWHYPE.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="users.php">View registered users</a>
        <a class="btn btn-primary" href="publications.php?action=add">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Add publication
        </a>
    </div>
</div>

<?php if ($dbError !== ''): ?>
    <div class="admin-flash admin-flash-error" role="alert"><span><?= adminEscape($dbError) ?></span></div>
<?php endif; ?>

<?php
$overview = [
    ['Total Registered Users', $registeredCount, 'users.php'],
    ['Total Publications', $catalogTotals['publications'] ?? null, 'publications.php'],
    ['Total Articles', $catalogTotals['articles'] ?? null, 'publications.php?category=articles'],
    ['Total Surveys', $catalogTotals['surveys'] ?? null, 'publications.php?category=surveys'],
    ['Total Reports', $catalogTotals['reports'] ?? null, 'publications.php?category=reports'],
    ['Total Knowledge Collection Entries', $catalogTotals['knowledge'] ?? null, 'knowledge-collection.php'],
];
?>
<section class="metric-grid admin-overview" aria-label="Registration and content totals">
    <?php foreach ($overview as [$label, $count, $href]): ?>
        <a class="metric-card overview-card" href="<?= adminEscape($href) ?>">
            <div class="metric-top">
                <span class="metric-label"><?= adminEscape($label) ?></span>
                <span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
            </div>
            <strong class="metric-value<?= $count === null ? ' metric-unavailable' : '' ?>"><?= $count === null ? 'Unavailable' : adminFormatNumber($count) ?></strong>
        </a>
    <?php endforeach; ?>
</section>

<section class="metric-grid" aria-label="Engagement totals">
    <article class="metric-card">
        <div class="metric-top">
            <span class="metric-label">New registrations</span>
            <span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 20a5.5 5.5 0 0 1 11 0"/><path d="M16 5.5a3 3 0 0 1 0 5.8M17 14.5a5 5 0 0 1 3.5 4.8"/></svg></span>
        </div>
        <strong class="metric-value"><?= adminFormatNumber($summary['new_users']) ?></strong>
        <span class="metric-meta">Registered in the last 7 days</span>
    </article>

    <article class="metric-card">
        <div class="metric-top">
            <span class="metric-label">Successful logins</span>
            <span class="metric-icon is-green" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg></span>
        </div>
        <strong class="metric-value"><?= adminFormatNumber($summary['total_logins']) ?></strong>
        <span class="metric-meta"><strong><?= adminFormatNumber($summary['logins_7d']) ?></strong> in the last 7 days</span>
    </article>

    <article class="metric-card">
        <div class="metric-top">
            <span class="metric-label">Video views</span>
            <span class="metric-icon is-plum" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m10 9 5 3-5 3z"/></svg></span>
        </div>
        <strong class="metric-value"><?= adminFormatNumber($summary['video_views']) ?></strong>
        <span class="metric-meta"><strong><?= adminFormatNumber($summary['published_videos']) ?></strong> of <?= adminFormatNumber($summary['total_videos']) ?> videos published</span>
    </article>

    <article class="metric-card">
        <div class="metric-top">
            <span class="metric-label">Instagram clicks</span>
            <span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/></svg></span>
        </div>
        <strong class="metric-value"><?= adminFormatNumber($summary['instagram_clicks']) ?></strong>
        <span class="metric-meta">Clicks recorded on this website only</span>
    </article>

    <article class="metric-card">
        <div class="metric-top">
            <span class="metric-label">Active users</span>
            <span class="metric-icon is-blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 12h3l2.2-6 3.6 12 2.4-8 1.8 4H21"/></svg></span>
        </div>
        <strong class="metric-value"><?= adminFormatNumber($summary['active_users']) ?></strong>
        <span class="metric-meta">Signed in or active in the last 30 days</span>
    </article>

    <article class="metric-card">
        <div class="metric-top">
            <span class="metric-label">Recent activities</span>
            <span class="metric-icon is-gold" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg></span>
        </div>
        <strong class="metric-value"><?= adminFormatNumber($summary['recent_activities']) ?></strong>
        <span class="metric-meta">Tracked events in the last 7 days</span>
    </article>
</section>

<section class="chart-grid" aria-label="Analytics">
    <article class="panel">
        <div class="panel-head">
            <div>
                <h2>Activity trend</h2>
                <p>Tracked activity and successful sign-ins over the last 14 days.</p>
            </div>
            <a class="panel-link" href="activities.php">View all activity</a>
        </div>

        <?php if (!$hasTrendData): ?>
            <div class="chart-empty">
                <div>
                    <strong>No activity recorded yet</strong><br>
                    Video views, Instagram clicks, and sign-ins will appear here.
                </div>
            </div>
        <?php else: ?>
            <div class="trend-chart">
                <svg viewBox="0 0 <?= $chartWidth ?> <?= $chartHeight ?>" role="img" aria-label="Activity and sign-in trend for the last 14 days">
                    <defs>
                        <linearGradient id="activityFill" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#c04478" stop-opacity="0.22"/>
                            <stop offset="100%" stop-color="#c04478" stop-opacity="0.01"/>
                        </linearGradient>
                    </defs>

                    <?php foreach ($gridLines as $line): ?>
                        <line x1="<?= $chartLeft ?>" y1="<?= round($line['y'], 1) ?>" x2="<?= $chartWidth - $chartRight ?>" y2="<?= round($line['y'], 1) ?>" stroke="#f0e4ea" stroke-width="1"/>
                        <text x="<?= $chartLeft - 8 ?>" y="<?= round($line['y'] + 4, 1) ?>" fill="#9a8894" font-size="10" text-anchor="end"><?= $line['value'] ?></text>
                    <?php endforeach; ?>

                    <path d="<?= adminEscape($areaPath) ?>" fill="url(#activityFill)"/>
                    <polyline points="<?= adminEscape(implode(' ', $activityPolyline)) ?>" fill="none" stroke="#c04478" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <polyline points="<?= adminEscape(implode(' ', $loginPolyline)) ?>" fill="none" stroke="#481837" stroke-width="2" stroke-dasharray="5 5" stroke-linecap="round" stroke-linejoin="round"/>

                    <?php foreach ($trend as $index => $point): ?>
                        <?php if ($index % 2 === 0 || $index === $trendCount - 1): ?>
                            <text x="<?= round($chartLeft + ($index * $stepX), 1) ?>" y="<?= $chartHeight - 10 ?>" fill="#9a8894" font-size="10" text-anchor="middle"><?= adminEscape($point['label']) ?></text>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </svg>
            </div>
            <div class="chart-legend">
                <span class="legend-item"><span class="legend-dot"></span> Tracked activity</span>
                <span class="legend-item"><span class="legend-dot is-login"></span> Successful sign-ins</span>
            </div>
        <?php endif; ?>
    </article>

    <article class="panel">
        <div class="panel-head">
            <div>
                <h2>Activity mix</h2>
                <p>All tracked in-site events by category.</p>
            </div>
        </div>
        <div class="donut-wrap">
            <div class="donut" style="background: conic-gradient(<?= adminEscape($donutBackground) ?>)" role="img" aria-label="Activity breakdown chart">
                <div class="donut-center">
                    <strong><?= adminFormatNumber($trackedTotal) ?></strong>
                    <span>events</span>
                </div>
            </div>
            <div class="donut-legend">
                <?php foreach ($donutSegments as $segment): ?>
                    <div class="donut-legend-row">
                        <span><span class="legend-dot" style="background: <?= adminEscape($segment['color']) ?>"></span><?= adminEscape($segment['label']) ?></span>
                        <strong><?= adminFormatNumber($segment['value']) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </article>
</section>

<section class="dashboard-grid">
    <article class="panel">
        <div class="panel-head">
            <div>
                <h2>Recent activity</h2>
                <p>Newest tracked events recorded inside the website.</p>
            </div>
            <a class="panel-link" href="activities.php">View all</a>
        </div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Activity</th>
                        <th>Details</th>
                        <th>Date &amp; time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recentActivity === []): ?>
                        <tr><td class="row-empty" colspan="4">No activity recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentActivity as $activity): ?>
                            <?php [$activityLabel, $activityBadge] = adminActivityLabel((string) $activity['activity_type']); ?>
                            <tr>
                                <td>
                                    <a class="cell-title" href="user.php?uid=<?= rawurlencode((string) $activity['firebase_uid']) ?>">
                                        <?= adminEscape(($activity['display_name'] ?: $activity['email']) ?: 'Unknown user') ?>
                                    </a>
                                    <span class="cell-sub"><?= adminEscape($activity['email']) ?></span>
                                </td>
                                <td><span class="badge <?= adminEscape($activityBadge) ?>"><?= adminEscape($activityLabel) ?></span></td>
                                <td><?= adminEscape(adminTruncate($activity['details'] ?: $activity['page'], 38)) ?></td>
                                <td class="cell-nowrap"><?= adminEscape(adminDateTime($activity['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>

    <div>
        <article class="panel">
            <div class="panel-head">
                <div>
                    <h2>Newest members</h2>
                    <p>Latest registrations.</p>
                </div>
                <a class="panel-link" href="users.php">All users</a>
            </div>
            <div class="table-wrap">
                <table class="admin-table" style="min-width: 0">
                    <thead>
                        <tr><th>Member</th><th>Joined</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($latestUsers === []): ?>
                            <tr><td class="row-empty" colspan="2">No registered users yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($latestUsers as $user): ?>
                                <tr>
                                    <td>
                                        <a class="cell-title" href="user.php?id=<?= rawurlencode((string) $user['firebase_uid']) ?>"><?= adminEscape($user['display_name'] ?: $user['email']) ?></a>
                                        <span class="cell-sub"><?= adminEscape($user['email']) ?></span>
                                    </td>
                                    <td class="cell-nowrap"><?= adminEscape(adminDate($user['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="panel">
            <div class="panel-head">
                <div>
                    <h2>Recent sign-ins</h2>
                    <p>Latest login records.</p>
                </div>
                <a class="panel-link" href="login_history.php">History</a>
            </div>
            <div class="table-wrap">
                <table class="admin-table" style="min-width: 0">
                    <thead>
                        <tr><th>Member</th><th>When</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($latestLogins === []): ?>
                            <tr><td class="row-empty" colspan="2">No sign-ins recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($latestLogins as $login): ?>
                                <tr>
                                    <td>
                                        <span class="cell-title"><?= adminEscape($login['display_name'] ?: $login['email']) ?></span>
                                        <span class="cell-sub"><?= adminEscape($login['login_status']) ?></span>
                                    </td>
                                    <td class="cell-nowrap"><?= adminEscape(adminDateTime($login['login_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
