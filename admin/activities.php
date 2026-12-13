<?php

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Activity';
$activeNav = 'activities';

$q = trim((string) ($_GET['q'] ?? ''));
$type = (string) ($_GET['type'] ?? 'all');
$allowedTypes = ['all', 'login', 'restricted_access', 'video_click', 'video_view', 'instagram_click', 'feature_access'];
if (!in_array($type, $allowedTypes, true)) {
    $type = 'all';
}
$from = adminValidDate($_GET['from'] ?? '') ?? '';
$to = adminValidDate($_GET['to'] ?? '') ?? '';
if ($from !== '' && $to !== '' && $from > $to) {
    [$from, $to] = [$to, $from];
}

$page = adminPageNumber();
$dbError = '';
$records = [];
$totalRows = 0;
$totalPages = 1;

$summary = [
    'total' => 0,
    'video_views' => 0,
    'video_clicks' => 0,
    'instagram_clicks' => 0,
    'today' => 0,
];

try {
    $conn = db();

    $summaryRow = $conn->query(
        "SELECT
            COUNT(*) AS total,
            SUM(activity_type = 'video_view') AS video_views,
            SUM(activity_type = 'video_click') AS video_clicks,
            SUM(activity_type = 'instagram_click') AS instagram_clicks,
            SUM(created_at >= CURDATE()) AS today
         FROM user_activity"
    )->fetch_assoc();

    if (is_array($summaryRow)) {
        foreach ($summary as $key => $value) {
            $summary[$key] = (int) ($summaryRow[$key] ?? 0);
        }
    }

    $where = [];
    $types = '';
    $values = [];

    if ($q !== '') {
        $where[] = '(a.email LIKE ? OR u.display_name LIKE ? OR a.firebase_uid LIKE ?)';
        $like = '%' . $q . '%';
        $types .= 'sss';
        array_push($values, $like, $like, $like);
    }

    if ($type !== 'all') {
        $where[] = 'a.activity_type = ?';
        $types .= 's';
        $values[] = $type;
    }

    if ($from !== '') {
        $where[] = 'a.created_at >= ?';
        $types .= 's';
        $values[] = $from . ' 00:00:00';
    }

    if ($to !== '') {
        $where[] = 'a.created_at <= ?';
        $types .= 's';
        $values[] = $to . ' 23:59:59';
    }

    $whereSql = $where === [] ? '1 = 1' : implode(' AND ', $where);

    $countStatement = $conn->prepare(
        'SELECT COUNT(*) AS total
         FROM user_activity a
         LEFT JOIN users u ON u.firebase_uid = a.firebase_uid
         WHERE ' . $whereSql
    );
    if ($types !== '') {
        $countStatement->bind_param($types, ...$values);
    }
    $countStatement->execute();
    $totalRows = (int) ($countStatement->get_result()->fetch_assoc()['total'] ?? 0);
    $countStatement->close();

    $totalPages = max(1, (int) ceil($totalRows / ADMIN_PER_PAGE));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * ADMIN_PER_PAGE;

    $listTypes = $types . 'ii';
    $listValues = array_merge($values, [ADMIN_PER_PAGE, $offset]);

    $listStatement = $conn->prepare(
        'SELECT a.firebase_uid, a.email, a.activity_type, a.page, a.details,
                a.ip_address, a.created_at, u.display_name
         FROM user_activity a
         LEFT JOIN users u ON u.firebase_uid = a.firebase_uid
         WHERE ' . $whereSql . '
         ORDER BY a.created_at DESC, a.id DESC
         LIMIT ? OFFSET ?'
    );
    $listStatement->bind_param($listTypes, ...$listValues);
    $listStatement->execute();
    $records = $listStatement->get_result()->fetch_all(MYSQLI_ASSOC);
    $listStatement->close();
} catch (Throwable $error) {
    $dbError = 'Activity records could not be loaded from the database.';
    error_log('Admin activity error: ' . $error->getMessage());
}

$filterParams = ['q' => $q, 'type' => $type, 'from' => $from, 'to' => $to];

require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Activity</h1>
        <p>Video views, video button clicks, Instagram clicks, and sign-ins tracked inside the GAWHYPE website.</p>
    </div>
</div>

<?php if ($dbError !== ''): ?>
    <div class="admin-flash admin-flash-error" role="alert"><span><?= adminEscape($dbError) ?></span></div>
<?php endif; ?>

<section class="settings-summary" aria-label="Activity summary">
    <div class="summary-tile"><span>All events</span><strong><?= adminFormatNumber($summary['total']) ?></strong></div>
    <div class="summary-tile"><span>Video views</span><strong><?= adminFormatNumber($summary['video_views']) ?></strong></div>
    <div class="summary-tile"><span>Video clicks</span><strong><?= adminFormatNumber($summary['video_clicks']) ?></strong></div>
    <div class="summary-tile"><span>Instagram clicks</span><strong><?= adminFormatNumber($summary['instagram_clicks']) ?></strong></div>
    <div class="summary-tile"><span>Today</span><strong><?= adminFormatNumber($summary['today']) ?></strong></div>
</section>

<form class="filter-panel" method="get" action="activities.php">
    <div class="filter-bar">
        <div class="filter-field">
            <label for="activitySearch">Search</label>
            <input class="input" type="search" id="activitySearch" name="q" value="<?= adminEscape($q) ?>" placeholder="Name, email, or user ID">
        </div>
        <div class="filter-field">
            <label for="activityType">Activity type</label>
            <select class="select" id="activityType" name="type">
                <option value="all" <?= $type === 'all' ? 'selected' : '' ?>>All activity</option>
                <option value="video_view" <?= $type === 'video_view' ? 'selected' : '' ?>>Video views</option>
                <option value="video_click" <?= $type === 'video_click' ? 'selected' : '' ?>>Video clicks</option>
                <option value="instagram_click" <?= $type === 'instagram_click' ? 'selected' : '' ?>>Instagram clicks</option>
                <option value="login" <?= $type === 'login' ? 'selected' : '' ?>>Sign-ins</option>
                <option value="restricted_access" <?= $type === 'restricted_access' ? 'selected' : '' ?>>Member page access</option>
                <option value="feature_access" <?= $type === 'feature_access' ? 'selected' : '' ?>>Feature access</option>
            </select>
        </div>
        <div class="filter-field">
            <label for="activityFrom">From date</label>
            <input class="input" type="date" id="activityFrom" name="from" value="<?= adminEscape($from) ?>">
        </div>
        <div class="filter-field">
            <label for="activityTo">To date</label>
            <input class="input" type="date" id="activityTo" name="to" value="<?= adminEscape($to) ?>">
        </div>
        <div class="filter-actions">
            <button class="btn btn-primary" type="submit">Apply filters</button>
            <a class="btn btn-secondary" href="activities.php">Reset</a>
        </div>
    </div>
</form>

<article class="panel">
    <div class="panel-head">
        <div>
            <h2>Tracked events</h2>
            <p><?= adminFormatNumber($totalRows) ?> event<?= $totalRows === 1 ? '' : 's' ?> found.</p>
        </div>
        <span class="count-note">Page <?= $page ?> of <?= $totalPages ?></span>
    </div>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Activity</th>
                    <th>Page</th>
                    <th>Details</th>
                    <th>Date &amp; time</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($records === []): ?>
                    <tr><td class="row-empty" colspan="5">No activity matches these filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($records as $record): ?>
                        <?php
                        [$activityLabel, $activityBadge] = adminActivityLabel((string) $record['activity_type']);
                        $displayName = trim((string) ($record['display_name'] ?? ''));
                        ?>
                        <tr>
                            <td>
                                <a class="cell-title" href="user.php?uid=<?= rawurlencode((string) $record['firebase_uid']) ?>">
                                    <?= adminEscape($displayName !== '' ? $displayName : $record['email']) ?>
                                </a>
                                <span class="cell-sub"><?= adminEscape($record['email']) ?></span>
                            </td>
                            <td><span class="badge <?= adminEscape($activityBadge) ?>"><?= adminEscape($activityLabel) ?></span></td>
                            <td class="mono"><?= adminEscape((string) ($record['page'] ?? '—')) ?></td>
                            <td>
                                <?= adminEscape(adminTruncate($record['details'] ?: '—', 56)) ?>
                                <span class="cell-sub mono">IP: <?= adminEscape((string) (($record['ip_address'] ?? '') !== '' ? $record['ip_address'] : 'Unknown')) ?></span>
                            </td>
                            <td class="cell-nowrap"><?= adminEscape(adminDateTime($record['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?= adminPagination($page, $totalPages, $filterParams) ?>
</article>

<?php require __DIR__ . '/includes/footer.php'; ?>
