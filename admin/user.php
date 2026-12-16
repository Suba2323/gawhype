<?php

require_once __DIR__ . '/includes/auth.php';

$uidInput = $_GET['uid'] ?? $_GET['id'] ?? null;
$uid = is_string($uidInput) ? trim($uidInput) : '';
if ($uid === '' || strlen($uid) > 128) {
    adminRedirect('users.php');
}

$pageTitle = 'User details';
$activeNav = 'users';
$dbError = '';
$user = null;
$stats = [
    'logins' => 0,
    'denied' => 0,
    'activities' => 0,
    'video_views' => 0,
    'instagram_clicks' => 0,
    'last_activity' => null,
];
$activities = [];
$logins = [];

try {
    $conn = db();

    $find = $conn->prepare(
        'SELECT firebase_uid, email, display_name, created_at, last_login_at
         FROM users WHERE firebase_uid = ? LIMIT 1'
    );
    $find->bind_param('s', $uid);
    $find->execute();
    $user = $find->get_result()->fetch_assoc();
    $find->close();

    if (is_array($user)) {
        $statStatement = $conn->prepare(
            "SELECT
                (SELECT COUNT(*) FROM login_history WHERE firebase_uid = ? AND login_status = 'success') AS logins,
                (SELECT COUNT(*) FROM login_history WHERE firebase_uid = ? AND login_status = 'denied') AS denied,
                (SELECT COUNT(*) FROM user_activity WHERE firebase_uid = ?) AS activities,
                (SELECT COUNT(*) FROM user_activity WHERE firebase_uid = ? AND activity_type = 'video_view') AS video_views,
                (SELECT COUNT(*) FROM user_activity WHERE firebase_uid = ? AND activity_type = 'instagram_click') AS instagram_clicks,
                (SELECT MAX(created_at) FROM user_activity WHERE firebase_uid = ?) AS last_activity"
        );
        $statStatement->bind_param('ssssss', $uid, $uid, $uid, $uid, $uid, $uid);
        $statStatement->execute();
        $statRow = $statStatement->get_result()->fetch_assoc();
        $statStatement->close();

        if (is_array($statRow)) {
            foreach ($stats as $key => $value) {
                $stats[$key] = $key === 'last_activity' ? ($statRow[$key] ?? null) : (int) ($statRow[$key] ?? 0);
            }
        }

        $activityStatement = $conn->prepare(
            'SELECT activity_type, page, details, ip_address, created_at
             FROM user_activity WHERE firebase_uid = ?
             ORDER BY created_at DESC, id DESC LIMIT 15'
        );
        $activityStatement->bind_param('s', $uid);
        $activityStatement->execute();
        $activities = $activityStatement->get_result()->fetch_all(MYSQLI_ASSOC);
        $activityStatement->close();

        $loginStatement = $conn->prepare(
            'SELECT login_status, session_hash, ip_address, user_agent, login_at
             FROM login_history WHERE firebase_uid = ?
             ORDER BY login_at DESC, id DESC LIMIT 10'
        );
        $loginStatement->bind_param('s', $uid);
        $loginStatement->execute();
        $logins = $loginStatement->get_result()->fetch_all(MYSQLI_ASSOC);
        $loginStatement->close();
    }
} catch (Throwable $error) {
    $dbError = 'This member profile could not be loaded from the database.';
    error_log('Admin user detail error: ' . $error->getMessage());
}

if (!is_array($user)) {
    require __DIR__ . '/includes/header.php';
    ?>
    <a class="back-link" href="users.php">&larr; Back to users</a>
    <div class="empty-state">
        <strong>User not found</strong>
        <p><?= $dbError !== '' ? adminEscape($dbError) : 'No member matches this user ID. The account may have been removed.' ?></p>
        <a class="btn btn-primary" href="users.php">Return to users</a>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$name = trim((string) ($user['display_name'] ?? ''));
$displayName = $name !== '' ? $name : 'Unnamed member';
$initial = strtoupper(substr($displayName, 0, 1));
[$statusLabel, $statusBadge] = adminUserStatus($user['last_login_at'] ?? null);
$email = (string) $user['email'];

require __DIR__ . '/includes/header.php';
?>
<a class="back-link" href="users.php">&larr; Back to users</a>

<div class="page-head">
    <div>
        <h1><?= adminEscape($displayName) ?></h1>
        <p>Member profile, sign-in history, and in-site activity for <?= adminEscape($email) ?>.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="activities.php?q=<?= rawurlencode($email) ?>">All activity</a>
        <a class="btn btn-secondary" href="login_history.php?q=<?= rawurlencode($email) ?>">All sign-ins</a>
    </div>
</div>

<?php if ($dbError !== ''): ?>
    <div class="admin-flash admin-flash-error" role="alert"><span><?= adminEscape($dbError) ?></span></div>
<?php endif; ?>

<section class="detail-grid">
    <aside class="profile-card">
        <div class="profile-head">
            <span class="profile-avatar" aria-hidden="true"><?= adminEscape($initial) ?></span>
            <div>
                <h2><?= adminEscape($displayName) ?></h2>
                <p><?= adminEscape($email) ?></p>
            </div>
        </div>

        <dl class="profile-list">
            <div>
                <dt>User ID</dt>
                <dd class="mono"><?= adminEscape((string) $user['firebase_uid']) ?></dd>
            </div>
            <div>
                <dt>Account status</dt>
                <dd><span class="badge <?= adminEscape($statusBadge) ?>"><?= adminEscape($statusLabel) ?></span></dd>
            </div>
            <div>
                <dt>Registered</dt>
                <dd><?= adminEscape(adminDateTime($user['created_at'])) ?></dd>
            </div>
            <div>
                <dt>Last login</dt>
                <dd><?= adminEscape(adminDateTime($user['last_login_at'])) ?></dd>
            </div>
            <div>
                <dt>Last tracked activity</dt>
                <dd><?= adminEscape(adminDateTime($stats['last_activity'])) ?></dd>
            </div>
        </dl>

        <div class="detail-stats">
            <div class="detail-stat"><span>Successful logins</span><strong><?= adminFormatNumber($stats['logins']) ?></strong></div>
            <div class="detail-stat"><span>Tracked actions</span><strong><?= adminFormatNumber($stats['activities']) ?></strong></div>
            <div class="detail-stat"><span>Video views</span><strong><?= adminFormatNumber($stats['video_views']) ?></strong></div>
            <div class="detail-stat"><span>Instagram clicks</span><strong><?= adminFormatNumber($stats['instagram_clicks']) ?></strong></div>
        </div>
    </aside>

    <div class="detail-main">
        <article class="panel">
            <div class="panel-head">
                <div>
                    <h2>Recent activity</h2>
                    <p>Latest in-site events for this member.</p>
                </div>
                <a class="panel-link" href="activities.php?q=<?= rawurlencode($email) ?>">View all</a>
            </div>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Activity</th>
                            <th>Details</th>
                            <th>Date &amp; time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($activities === []): ?>
                            <tr><td class="row-empty" colspan="3">No in-site activity recorded for this member yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($activities as $activity): ?>
                                <?php [$activityLabel, $activityBadge] = adminActivityLabel((string) $activity['activity_type']); ?>
                                <tr>
                                    <td><span class="badge <?= adminEscape($activityBadge) ?>"><?= adminEscape($activityLabel) ?></span></td>
                                    <td>
                                        <?= adminEscape(adminTruncate($activity['details'] ?: $activity['page'], 52)) ?>
                                        <span class="cell-sub mono"><?= adminEscape((string) ($activity['ip_address'] ?? '')) ?></span>
                                    </td>
                                    <td class="cell-nowrap"><?= adminEscape(adminDateTime($activity['created_at'])) ?></td>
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
                    <h2>Sign-in history</h2>
                    <p>Authentication attempts recorded for this member.</p>
                </div>
                <a class="panel-link" href="login_history.php?q=<?= rawurlencode($email) ?>">View all</a>
            </div>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Session / IP</th>
                            <th>Date &amp; time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($logins === []): ?>
                            <tr><td class="row-empty" colspan="3">No sign-in records for this member yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($logins as $login): ?>
                                <?php
                                $loginStatus = (string) $login['login_status'];
                                $loginBadge = $loginStatus === 'success' ? 'badge-success' : 'badge-danger';
                                ?>
                                <tr>
                                    <td><span class="badge <?= adminEscape($loginBadge) ?>"><?= adminEscape(ucfirst($loginStatus)) ?></span></td>
                                    <td>
                                        <?php if (!empty($login['session_hash'])): ?>
                                            <span class="cell-sub mono hash" title="<?= adminEscape((string) $login['session_hash']) ?>"><?= adminEscape((string) $login['session_hash']) ?></span>
                                        <?php else: ?>
                                            <span class="cell-sub">No session issued</span>
                                        <?php endif; ?>
                                        <span class="cell-sub"><?= adminEscape((string) ($login['ip_address'] ?? 'Unknown IP')) ?></span>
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
