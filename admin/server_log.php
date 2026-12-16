<?php

require_once __DIR__ . '/../config/redirect.php';

$basePath = appBasePath();
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if (is_string($requestPath) && str_ends_with(rtrim($requestPath, '/'), '/server_log')) {
    $query = http_build_query($_GET);
    header('Location: ' . $basePath . '/server/log' . ($query === '' ? '' : '?' . $query), true, 307);
    exit;
}

define('APP_SKIP_REQUEST_LOG', true);
require_once __DIR__ . '/includes/bootstrap.php';
requireAdminAuth();
require_once __DIR__ . '/includes/server_log.php';

$logUrl = is_string($requestPath) && str_ends_with(rtrim($requestPath, '/'), '/server/log')
    ? $basePath . '/server/log'
    : $basePath . '/admin/server_log.php';
$stylesheet = $basePath . '/admin/css/admin.css?v=3';
$signInError = adminServerLogSignIn($logUrl);
if ($signInError !== null) {
    require __DIR__ . '/includes/server_log_sign_in.php';
    return;
}

$signOutField = adminCsrfField();
session_write_close();
$logPath = appErrorLogPath();
$before = filter_input(INPUT_GET, 'before', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$window = $logPath === null ? null : adminReadServerLog($logPath, $before);
$entries = $window['entries'] ?? [];
$q = is_string($_GET['q'] ?? null) ? trim(substr($_GET['q'], 0, 200)) : '';
$level = is_string($_GET['level'] ?? null) ? $_GET['level'] : '';
$level = isset(SERVER_LOG_LEVELS[$level]) ? $level : '';
$filterParams = array_filter(['q' => $q, 'level' => $level], static fn (string $value): bool => $value !== '');
$refreshUrl = $logUrl . ($filterParams === [] ? '' : '?' . http_build_query($filterParams));
$windowParams = $before > 0 ? ['before' => $before] : [];
$olderBefore = $window['olderBefore'] ?? 0;

$counts = array_fill_keys(array_keys(SERVER_LOG_LEVELS), 0);
$matches = [];
foreach ($entries as $entry) {
    $counts[$entry['level']]++;
    if ($level !== '' && $entry['level'] !== $level) {
        continue;
    }
    if ($q !== '' && stripos($entry['message'] . "\n" . $entry['details'], $q) === false) {
        continue;
    }
    $matches[] = $entry;
}

$total = count($matches);
$totalPages = max(1, (int) ceil($total / ADMIN_PER_PAGE));
$page = min(is_string($_GET['page'] ?? null) ? adminPageNumber() : 1, $totalPages);
$visibleEntries = array_slice($matches, ($page - 1) * ADMIN_PER_PAGE, ADMIN_PER_PAGE);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#481837">
    <meta name="robots" content="noindex, nofollow">
    <title>Server logs | GAWHYPE</title>
    <link rel="stylesheet" href="<?= adminEscape($stylesheet) ?>">
</head>
<body class="admin-body">
<main class="admin-main server-log-main">
<div class="page-head">
    <div>
        <h1>Server logs</h1>
        <p>Successful requests, HTTP errors and PHP messages from GAWHYPE, newest first.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= adminEscape($refreshUrl) ?>"><?= $before > 0 ? 'Latest entries' : 'Refresh logs' ?></a>
        <form method="post" action="<?= adminEscape($logUrl) ?>">
            <?= $signOutField ?>
            <button class="btn btn-secondary" type="submit" name="action" value="logout">Sign out</button>
        </form>
    </div>
</div>

<?php if ($logPath === null): ?>
    <div class="admin-flash admin-flash-info" role="status">
        <span>Log capture is disabled. Set <code>APP_ERROR_LOG=true</code> to enable it.</span>
    </div>
<?php elseif ($window === null): ?>
    <div class="admin-flash admin-flash-error" role="alert">
        <span>The PHP log could not be read. Check that PHP has permission to write to and read from the configured log location.</span>
    </div>
<?php else: ?>
    <?php if ($entries !== []): ?>
        <section class="settings-summary server-log-summary" aria-label="Entries by type">
            <?php foreach (SERVER_LOG_LEVELS as $key => [$label, $badge, $description]): ?>
                <a class="summary-tile" href="?<?= adminEscape(http_build_query(['level' => $key] + $windowParams)) ?>">
                    <span class="badge <?= adminEscape($badge) ?>"><?= adminEscape($label) ?></span>
                    <strong><?= adminFormatNumber($counts[$key]) ?></strong>
                    <small><?= adminEscape($description) ?></small>
                </a>
            <?php endforeach; ?>
        </section>

        <form class="filter-panel" method="get" action="<?= adminEscape($logUrl) ?>">
            <?php if ($before > 0): ?><input type="hidden" name="before" value="<?= $before ?>"><?php endif; ?>
            <div class="filter-bar">
                <div class="filter-field">
                    <label for="logSearch">Search messages</label>
                    <input class="input" type="search" id="logSearch" name="q" value="<?= adminEscape($q) ?>"
                           maxlength="200" placeholder="Message or file name">
                </div>
                <div class="filter-field">
                    <label for="logLevel">Entry type</label>
                    <select class="select" id="logLevel" name="level">
                        <option value="">All entries</option>
                        <?php foreach (SERVER_LOG_LEVELS as $key => [$label]): ?>
                            <option value="<?= adminEscape($key) ?>" <?= $level === $key ? 'selected' : '' ?>><?= adminEscape($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-actions">
                    <button class="btn btn-primary" type="submit">Apply filters</button>
                    <a class="btn btn-secondary" href="<?= adminEscape($logUrl . ($before > 0 ? '?before=' . $before : '')) ?>">Reset</a>
                </div>
            </div>
        </form>
    <?php endif; ?>

    <section class="panel" aria-labelledby="log-entries">
        <div class="panel-head">
            <div>
                <h2 id="log-entries"><?= $before > 0 ? 'Older entries' : 'Recent entries' ?></h2>
                <p><?= adminFormatNumber($total) ?> of <?= adminFormatNumber(count($entries)) ?> entries in this view. Dates and times use the server’s timezone.</p>
            </div>
            <?php if ($totalPages > 1): ?>
                <span class="count-note">Page <?= $page ?> of <?= $totalPages ?></span>
            <?php endif; ?>
        </div>

        <?php if ($visibleEntries === []): ?>
            <div class="empty-state">
                <?php if ($entries === []): ?>
                    <strong>No entries in this view</strong>
                    <p>Requests and PHP messages appear here as they are recorded.</p>
                <?php else: ?>
                    <strong>No entries match your filters</strong>
                    <p>Try another search term or entry type.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <ul class="server-log-list">
                <?php foreach ($visibleEntries as $entry): ?>
                    <?php [$label, $badge] = SERVER_LOG_LEVELS[$entry['level']]; ?>
                    <li class="server-log-entry">
                        <div class="server-log-meta">
                            <span class="badge <?= adminEscape($badge) ?>"><?= adminEscape($label) ?></span>
                            <span class="count-note"><?= adminEscape($entry['time'] ?: 'Time unavailable') ?></span>
                        </div>
                        <p class="server-log-message mono"><?= adminEscape($entry['message']) ?></p>
                        <?php if ($entry['details'] !== ''): ?>
                            <details class="server-log-details">
                                <summary>Show details</summary>
                                <pre><?= adminEscape($entry['details']) ?></pre>
                            </details>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?= adminPagination($page, $totalPages, $filterParams + $windowParams) ?>
        <?php if ($olderBefore > 0): ?>
            <div class="server-log-older">
                <a class="btn btn-secondary" href="?<?= adminEscape(http_build_query(['before' => $olderBefore] + $filterParams)) ?>">Load older entries</a>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
</main>
</body>
</html>
