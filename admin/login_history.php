<?php

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Login history';
$activeNav = 'login_history';

$q = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? 'all');
if (!in_array($status, ['all', 'success', 'denied'], true)) {
    $status = 'all';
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

$summary = ['total' => 0, 'success' => 0, 'denied' => 0, 'today' => 0];

try {
    $conn = db();

    $summaryRow = $conn->query(
        "SELECT
            COUNT(*) AS total,
            SUM(login_status = 'success') AS success,
            SUM(login_status = 'denied') AS denied,
            SUM(login_at >= CURDATE()) AS today
         FROM login_history"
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
        $where[] = '(lh.email LIKE ? OR u.display_name LIKE ? OR lh.firebase_uid LIKE ?)';
        $like = '%' . $q . '%';
        $types .= 'sss';
        array_push($values, $like, $like, $like);
    }

    if ($status !== 'all') {
        $where[] = 'lh.login_status = ?';
        $types .= 's';
        $values[] = $status;
    }

    if ($from !== '') {
        $where[] = 'lh.login_at >= ?';
        $types .= 's';
        $values[] = $from . ' 00:00:00';
    }

    if ($to !== '') {
        $where[] = 'lh.login_at <= ?';
        $types .= 's';
        $values[] = $to . ' 23:59:59';
    }

    $whereSql = $where === [] ? '1 = 1' : implode(' AND ', $where);

    $countStatement = $conn->prepare(
        'SELECT COUNT(*) AS total
         FROM login_history lh
         LEFT JOIN users u ON u.firebase_uid = lh.firebase_uid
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
        'SELECT lh.firebase_uid, lh.email, lh.login_status, lh.session_hash,
                lh.ip_address, lh.user_agent, lh.login_at, u.display_name
         FROM login_history lh
         LEFT JOIN users u ON u.firebase_uid = lh.firebase_uid
         WHERE ' . $whereSql . '
         ORDER BY lh.login_at DESC, lh.id DESC
         LIMIT ? OFFSET ?'
    );
    $listStatement->bind_param($listTypes, ...$listValues);
    $listStatement->execute();
    $records = $listStatement->get_result()->fetch_all(MYSQLI_ASSOC);
    $listStatement->close();
} catch (Throwable $error) {
    $dbError = 'Login history could not be loaded from the database.';
    error_log('Admin login history error: ' . $error->getMessage());
}

$filterParams = ['q' => $q, 'status' => $status, 'from' => $from, 'to' => $to];

require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Login history</h1>
        <p>Every authentication record, including denied administrator attempts. Search by member or narrow the list by status and date.</p>
    </div>
</div>

<?php if ($dbError !== ''): ?>
    <div class="admin-flash admin-flash-error" role="alert"><span><?= adminEscape($dbError) ?></span></div>
<?php endif; ?>

<section class="settings-summary" aria-label="Login summary">
    <div class="summary-tile"><span>All records</span><strong><?= adminFormatNumber($summary['total']) ?></strong></div>
    <div class="summary-tile"><span>Successful</span><strong><?= adminFormatNumber($summary['success']) ?></strong></div>
    <div class="summary-tile"><span>Denied</span><strong><?= adminFormatNumber($summary['denied']) ?></strong></div>
    <div class="summary-tile"><span>Today</span><strong><?= adminFormatNumber($summary['today']) ?></strong></div>
</section>

<form class="filter-panel" method="get" action="login_history.php">
    <div class="filter-bar">
        <div class="filter-field">
            <label for="historySearch">Search</label>
            <input class="input" type="search" id="historySearch" name="q" value="<?= adminEscape($q) ?>" placeholder="Name, email, or user ID">
        </div>
        <div class="filter-field">
            <label for="historyStatus">Status</label>
            <select class="select" id="historyStatus" name="status">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All statuses</option>
                <option value="success" <?= $status === 'success' ? 'selected' : '' ?>>Successful</option>
                <option value="denied" <?= $status === 'denied' ? 'selected' : '' ?>>Denied</option>
            </select>
        </div>
        <div class="filter-field">
            <label for="historyFrom">From date</label>
            <input class="input" type="date" id="historyFrom" name="from" value="<?= adminEscape($from) ?>">
        </div>
        <div class="filter-field">
            <label for="historyTo">To date</label>
            <input class="input" type="date" id="historyTo" name="to" value="<?= adminEscape($to) ?>">
        </div>
        <div class="filter-actions">
            <button class="btn btn-primary" type="submit">Apply filters</button>
            <a class="btn btn-secondary" href="login_history.php">Reset</a>
        </div>
    </div>
</form>

<article class="panel">
    <div class="panel-head">
        <div>
            <h2>Authentication records</h2>
            <p><?= adminFormatNumber($totalRows) ?> record<?= $totalRows === 1 ? '' : 's' ?> found.</p>
        </div>
        <span class="count-note">Page <?= $page ?> of <?= $totalPages ?></span>
    </div>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Session information</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($records === []): ?>
                    <tr><td class="row-empty" colspan="6">No login records match these filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($records as $record): ?>
                        <?php
                        $recordStatus = (string) ($record['login_status'] ?? 'success');
                        $recordBadge = $recordStatus === 'success' ? 'badge-success' : 'badge-danger';
                        $displayName = trim((string) ($record['display_name'] ?? ''));
                        $sessionHash = (string) ($record['session_hash'] ?? '');
                        $userAgent = trim((string) ($record['user_agent'] ?? ''));
                        ?>
                        <tr>
                            <td>
                                <a class="cell-title" href="user.php?uid=<?= rawurlencode((string) $record['firebase_uid']) ?>">
                                    <?= adminEscape($displayName !== '' ? $displayName : 'Unknown member') ?>
                                </a>
                                <span class="cell-sub mono"><span class="hash" title="<?= adminEscape((string) $record['firebase_uid']) ?>"><?= adminEscape((string) $record['firebase_uid']) ?></span></span>
                            </td>
                            <td><?= adminEscape($record['email']) ?></td>
                            <td class="cell-nowrap"><?= adminEscape(adminDate($record['login_at'])) ?></td>
                            <td class="cell-nowrap"><?= adminEscape(adminTime($record['login_at'])) ?></td>
                            <td><span class="badge <?= adminEscape($recordBadge) ?>"><?= adminEscape(ucfirst($recordStatus)) ?></span></td>
                            <td>
                                <?php if ($sessionHash !== ''): ?>
                                    <span class="cell-sub mono hash" title="<?= adminEscape($sessionHash) ?>"><?= adminEscape($sessionHash) ?></span>
                                <?php else: ?>
                                    <span class="cell-sub">No session issued</span>
                                <?php endif; ?>
                                <span class="cell-sub">IP: <?= adminEscape((string) (($record['ip_address'] ?? '') !== '' ? $record['ip_address'] : 'Unknown')) ?></span>
                                <?php if ($userAgent !== ''): ?>
                                    <span class="cell-sub" title="<?= adminEscape($userAgent) ?>"><?= adminEscape(adminTruncate($userAgent, 46)) ?></span>
                                <?php endif; ?>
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
