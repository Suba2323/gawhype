<?php

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Users';
$activeNav = 'users';

$q = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? 'all');
if (!in_array($status, ['all', 'active', 'inactive', 'never'], true)) {
    $status = 'all';
}
$page = adminPageNumber();
$dbError = '';
$users = [];
$totalRows = 0;
$totalPages = 1;

$summary = [
    'total' => 0,
    'active' => 0,
    'new' => 0,
    'never' => 0,
];

try {
    $conn = db();

    $summaryRow = $conn->query(
        "SELECT
            COUNT(*) AS total,
            SUM(last_login_at IS NOT NULL AND last_login_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS active,
            SUM(created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS new,
            SUM(last_login_at IS NULL) AS never
         FROM users"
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
        $where[] = '(u.display_name LIKE ? OR u.email LIKE ? OR u.firebase_uid LIKE ?)';
        $like = '%' . $q . '%';
        $types .= 'sss';
        array_push($values, $like, $like, $like);
    }

    if ($status === 'active') {
        $where[] = 'u.last_login_at IS NOT NULL AND u.last_login_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
    } elseif ($status === 'inactive') {
        $where[] = 'u.last_login_at IS NOT NULL AND u.last_login_at < DATE_SUB(NOW(), INTERVAL 30 DAY)';
    } elseif ($status === 'never') {
        $where[] = 'u.last_login_at IS NULL';
    }

    $whereSql = $where === [] ? '1 = 1' : implode(' AND ', $where);

    $countStatement = $conn->prepare('SELECT COUNT(*) AS total FROM users u WHERE ' . $whereSql);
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
        'SELECT u.firebase_uid, u.email, u.display_name, u.created_at, u.last_login_at,
                (SELECT COUNT(*) FROM login_history lh
                    WHERE lh.firebase_uid = u.firebase_uid AND lh.login_status = \'success\') AS login_count,
                (SELECT COUNT(*) FROM user_activity a
                    WHERE a.firebase_uid = u.firebase_uid) AS activity_count
         FROM users u
         WHERE ' . $whereSql . '
         ORDER BY u.created_at DESC, u.id DESC
         LIMIT ? OFFSET ?'
    );
    $listStatement->bind_param($listTypes, ...$listValues);
    $listStatement->execute();
    $users = $listStatement->get_result()->fetch_all(MYSQLI_ASSOC);
    $listStatement->close();
} catch (Throwable $error) {
    $dbError = 'The user list could not be loaded. Check the database connection and import database_schema.sql if the tables are missing.';
    error_log('Admin users error: ' . $error->getMessage());
}

$filterParams = ['q' => $q, 'status' => $status];

require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Users</h1>
        <p>Registered GAWHYPE members, their sign-in status, and a shortcut into each member's full activity history.</p>
    </div>
</div>

<?php if ($dbError !== ''): ?>
    <div class="admin-flash admin-flash-error" role="alert"><span><?= adminEscape($dbError) ?></span></div>
<?php endif; ?>

<section class="settings-summary" aria-label="User summary">
    <div class="summary-tile"><span>Total users</span><strong><?= adminFormatNumber($summary['total']) ?></strong></div>
    <div class="summary-tile"><span>Active (30 days)</span><strong><?= adminFormatNumber($summary['active']) ?></strong></div>
    <div class="summary-tile"><span>New (7 days)</span><strong><?= adminFormatNumber($summary['new']) ?></strong></div>
    <div class="summary-tile"><span>Never signed in</span><strong><?= adminFormatNumber($summary['never']) ?></strong></div>
</section>

<form class="filter-panel" method="get" action="users.php">
    <div class="filter-bar">
        <div class="filter-field">
            <label for="userSearch">Search</label>
            <input class="input" type="search" id="userSearch" name="q" value="<?= adminEscape($q) ?>" placeholder="Name, email, or user ID">
        </div>
        <div class="filter-field">
            <label for="userStatus">Account status</label>
            <select class="select" id="userStatus" name="status">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All users</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active in last 30 days</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                <option value="never" <?= $status === 'never' ? 'selected' : '' ?>>Never signed in</option>
            </select>
        </div>
        <div class="filter-actions">
            <button class="btn btn-primary" type="submit">Apply filters</button>
            <a class="btn btn-secondary" href="users.php">Reset</a>
        </div>
    </div>
</form>

<article class="panel">
    <div class="panel-head">
        <div>
            <h2>Member directory</h2>
            <p><?= adminFormatNumber($totalRows) ?> user<?= $totalRows === 1 ? '' : 's' ?> found<?= $q !== '' ? ' for your search' : '' ?>.</p>
        </div>
        <span class="count-note">Page <?= $page ?> of <?= $totalPages ?></span>
    </div>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Registered</th>
                    <th>Last login</th>
                    <th>Status</th>
                    <th><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users === []): ?>
                    <tr><td class="row-empty" colspan="6">No users match these filters yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <?php
                        [$statusLabel, $statusBadge] = adminUserStatus($user['last_login_at'] ?? null);
                        $uid = (string) $user['firebase_uid'];
                        $name = trim((string) ($user['display_name'] ?? ''));
                        ?>
                        <tr>
                            <td>
                                <a class="cell-title" href="user.php?uid=<?= rawurlencode($uid) ?>"><?= adminEscape($name !== '' ? $name : 'Unnamed member') ?></a>
                                <span class="cell-sub mono"><span class="hash" title="<?= adminEscape($uid) ?>"><?= adminEscape($uid) ?></span></span>
                            </td>
                            <td><?= adminEscape($user['email']) ?></td>
                            <td class="cell-nowrap">
                                <?= adminEscape(adminDate($user['created_at'])) ?>
                                <span class="cell-sub"><?= adminFormatNumber($user['login_count'] ?? 0) ?> login<?= (int) ($user['login_count'] ?? 0) === 1 ? '' : 's' ?> · <?= adminFormatNumber($user['activity_count'] ?? 0) ?> action<?= (int) ($user['activity_count'] ?? 0) === 1 ? '' : 's' ?></span>
                            </td>
                            <td class="cell-nowrap">
                                <?= adminEscape(adminDateTime($user['last_login_at'])) ?>
                            </td>
                            <td><span class="badge <?= adminEscape($statusBadge) ?>"><?= adminEscape($statusLabel) ?></span></td>
                            <td class="cell-nowrap">
                                <a class="btn btn-secondary btn-sm" href="user.php?uid=<?= rawurlencode($uid) ?>">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?= adminPagination($page, $totalPages, $filterParams) ?>
</article>

<?php require __DIR__ . '/includes/footer.php'; ?>
