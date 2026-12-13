<?php

require_once __DIR__ . '/../config/redirect.php';

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if (is_string($requestPath) && str_ends_with(rtrim($requestPath, '/'), '/server_log')) {
    $target = appBasePath() . '/admin/server_log.php';
    $query = http_build_query($_GET);
    header('Location: ' . $target . ($query === '' ? '' : '?' . $query));
    exit;
}

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/includes/server_log.php';
adminRequireServerLogCredentials();
require_once __DIR__ . '/includes/bootstrap.php';

$logPath = appErrorLogPath();
$entries = $logPath === null ? [] : adminReadServerLog($logPath);
$q = is_string($_GET['q'] ?? null) ? trim(substr($_GET['q'], 0, 200)) : '';
$level = is_string($_GET['level'] ?? null) ? $_GET['level'] : '';
$level = isset(SERVER_LOG_LEVELS[$level]) ? $level : '';
$filterParams = array_filter(['q' => $q, 'level' => $level], static fn (string $value): bool => $value !== '');
$refreshUrl = 'server_log.php' . ($filterParams === [] ? '' : '?' . http_build_query($filterParams));

$counts = array_fill_keys(array_keys(SERVER_LOG_LEVELS), 0);
$matches = [];
foreach ($entries ?? [] as $entry) {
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
    <link rel="stylesheet" href="css/admin.css?v=2">
</head>
<body class="admin-body">
<main class="admin-main server-log-main">
<div class="page-head">
    <div>
        <h1>Server logs</h1>
        <p>PHP errors and application messages from GAWHYPE, newest first.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= adminEscape($refreshUrl) ?>">Refresh logs</a>
    </div>
</div>

<?php if ($logPath === null): ?>
    <div class="admin-flash admin-flash-info" role="status">
        <span>Log capture is disabled. Set <code>APP_ERROR_LOG=true</code> to enable it.</span>
    </div>
<?php elseif ($entries === null): ?>
    <div class="admin-flash admin-flash-error" role="alert">
        <span>The PHP log could not be read. Check that PHP has permission to write to and read from the configured log location.</span>
    </div>
<?php else: ?>
    <?php if ($entries !== []): ?>
        <section class="settings-summary server-log-summary" aria-label="Recent entries by severity">
            <?php foreach (SERVER_LOG_LEVELS as $key => [$label, $badge, $description]): ?>
                <a class="summary-tile" href="?<?= adminEscape(http_build_query(['level' => $key])) ?>">
                    <span class="badge <?= adminEscape($badge) ?>"><?= adminEscape($label) ?></span>
                    <strong><?= adminFormatNumber($counts[$key]) ?></strong>
                    <small><?= adminEscape($description) ?></small>
                </a>
            <?php endforeach; ?>
        </section>

        <form class="filter-panel" method="get" action="server_log.php">
            <div class="filter-bar">
                <div class="filter-field">
                    <label for="logSearch">Search messages</label>
                    <input class="input" type="search" id="logSearch" name="q" value="<?= adminEscape($q) ?>"
                           maxlength="200" placeholder="Message or file name">
                </div>
                <div class="filter-field">
                    <label for="logLevel">Severity</label>
                    <select class="select" id="logLevel" name="level">
                        <option value="">All severities</option>
                        <?php foreach (SERVER_LOG_LEVELS as $key => [$label]): ?>
                            <option value="<?= adminEscape($key) ?>" <?= $level === $key ? 'selected' : '' ?>><?= adminEscape($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-actions">
                    <button class="btn btn-primary" type="submit">Apply filters</button>
                    <a class="btn btn-secondary" href="server_log.php">Reset</a>
                </div>
            </div>
        </form>
    <?php endif; ?>

    <section class="panel" aria-labelledby="log-entries">
        <div class="panel-head">
            <div>
                <h2 id="log-entries">Recent entries</h2>
                <p><?= adminFormatNumber($total) ?> of <?= adminFormatNumber(count($entries)) ?> loaded. This view shows up to <?= SERVER_LOG_MAX_ENTRIES ?> entries from the latest 256 KB.</p>
            </div>
            <?php if ($totalPages > 1): ?>
                <span class="count-note">Page <?= $page ?> of <?= $totalPages ?></span>
            <?php endif; ?>
        </div>

        <?php if ($visibleEntries === []): ?>
            <div class="empty-state">
                <?php if ($entries === []): ?>
                    <strong>No PHP log entries yet</strong>
                    <p>PHP errors and messages from GAWHYPE will appear here as they are recorded.</p>
                <?php else: ?>
                    <strong>No entries match your filters</strong>
                    <p>Try another search term or severity.</p>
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

        <?= adminPagination($page, $totalPages, $filterParams) ?>
    </section>
<?php endif; ?>
</main>
</body>
</html>
