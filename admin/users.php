<?php

$backgroundDirectoryRefresh = ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'
    && ($_SERVER['HTTP_X_GAWHYPE_DIRECTORY_REFRESH'] ?? '') === '1';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Registered Users';
$activeNav = 'users';
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$q = preg_match('/\A.{0,254}/su', $q, $match) ? $match[0] : '';
$page = adminPageNumber();
$dbError = '';
$users = [];
$totalRegistered = 0;
$totalRows = 0;
$totalPages = 1;
$filterParams = $q === '' ? [] : ['q' => $q];
$filter = $q === '' ? '' : ' WHERE (LOCATE(?, display_name) > 0 OR LOCATE(?, email) > 0)';
$params = $q === '' ? [] : [$q, $q];
$order = ' ORDER BY created_at DESC, id DESC';
$columns = 'firebase_uid, display_name, email, created_at';

if (adminIsPost()) {
    adminVerifyCsrf();
    if (($_POST['action'] ?? null) !== 'export') {
        adminRedirect('users.php');
    }

    try {
        $export = db()->prepare("SELECT $columns FROM users" . $filter . $order);
        $export->execute($params);
        $export->bind_result($uid, $name, $email, $createdAt);
    } catch (Throwable $error) {
        error_log('User CSV export failed: ' . $error->getMessage());
        adminFlash('error', 'The export could not be generated. Please try again.');
        adminRedirect('users.php');
    }

    session_write_close();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="gawhype-registered-users.csv"');
    $csv = fopen('php://output', 'w');
    fwrite($csv, "\xEF\xBB\xBF");
    fputcsv($csv, ['User ID', 'Full Name', 'Email Address', 'Registration Date'], ',', '"', '');
    $csvText = static function (?string $value): string {
        $value ??= '';
        // Neutralize spreadsheet formulas, including those after whitespace.
        return preg_match('/\A(?:[\x09\x0A\x0D]|\s*[=+\-@＝＋－＠])/u', $value) ? "'" . $value : $value;
    };

    while ($export->fetch()) {
        fputcsv($csv, [$csvText($uid), $csvText($name), $csvText($email), $createdAt], ',', '"', '');
    }
    fclose($csv);
    $export->close();
    exit;
}

try {
    $connection = db();
    $totalRegistered = (int) $connection->query('SELECT COUNT(*) FROM users')->fetch_row()[0];
    $totalRows = $totalRegistered;
    if ($q !== '') {
        $count = $connection->prepare('SELECT COUNT(*) FROM users' . $filter);
        $count->execute($params);
        $totalRows = (int) $count->get_result()->fetch_row()[0];
        $count->close();
    }

    $totalPages = max(1, (int) ceil($totalRows / ADMIN_PER_PAGE));
    $page = min($page, $totalPages);
    $list = $connection->prepare("SELECT $columns FROM users" . $filter . $order . ' LIMIT ? OFFSET ?');
    $list->execute([...$params, ADMIN_PER_PAGE, ($page - 1) * ADMIN_PER_PAGE]);
    $users = $list->get_result()->fetch_all(MYSQLI_ASSOC);
    $list->close();
} catch (Throwable $error) {
    $dbError = 'The user list could not be loaded. Please try again.';
    error_log('Registered users query failed: ' . $error->getMessage());
}

$refreshUrl = 'users.php?' . http_build_query($filterParams + ['page' => $page]);
$exportUrl = 'users.php' . ($filterParams ? '?' . http_build_query($filterParams) : '');

require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div><h1>Registered Users</h1></div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= adminEscape($refreshUrl) ?>">Refresh records</a>
        <form method="post" action="<?= adminEscape($exportUrl) ?>">
            <?= adminCsrfField() ?>
            <button class="btn btn-primary" name="action" value="export" type="submit">Export CSV</button>
        </form>
    </div>
</div>

<form class="filter-panel filter-bar user-search" method="get" action="users.php">
    <div class="filter-field">
        <label for="user-search">Search by name or email address</label>
        <input class="input" type="search" id="user-search" name="q" value="<?= adminEscape($q) ?>" maxlength="254">
    </div>
    <div class="filter-actions">
        <button class="btn btn-primary" type="submit">Search</button>
        <?php if ($q !== ''): ?>
            <a class="btn btn-secondary" href="users.php">Clear search</a>
        <?php endif; ?>
    </div>
</form>

<div data-user-directory <?= $dbError === '' ? 'data-directory-ready' : '' ?>>
    <?php if ($dbError !== ''): ?>
        <div class="admin-flash admin-flash-error" role="alert"><?= adminEscape($dbError) ?></div>
    <?php else: ?>
        <article class="panel">
            <div class="panel-head">
                <div>
                    <h2><?= adminFormatNumber($totalRegistered) ?> registered <?= $totalRegistered === 1 ? 'user' : 'users' ?></h2>
                    <?php if ($q !== ''): ?>
                        <p><?= adminFormatNumber($totalRows) ?> matching <?= $totalRows === 1 ? 'record' : 'records' ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($users === []): ?>
                <div class="empty-state"><strong><?= $q === '' ? 'No registered users yet' : 'No users match your search' ?></strong></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col">User ID</th>
                                <th scope="col">Full Name</th>
                                <th scope="col">Email Address</th>
                                <th scope="col">Registration Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><a class="panel-link" href="user.php?uid=<?= rawurlencode($user['firebase_uid']) ?>" aria-label="View details for <?= adminEscape($user['email']) ?>"><?= adminEscape($user['firebase_uid']) ?></a></td>
                                    <td><?= adminEscape($user['display_name'] ?: '—') ?></td>
                                    <td><?= adminEscape($user['email']) ?></td>
                                    <td class="cell-nowrap"><?= adminEscape(adminDate($user['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?= adminPagination($page, $totalPages, $filterParams) ?>
            <?php endif; ?>
        </article>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
