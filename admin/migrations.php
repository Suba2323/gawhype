<?php

require_once __DIR__ . '/includes/bootstrap.php';

$migrationKey = envValue('APP_MIGRATION_KEY');
$access = $_SESSION['database_migration_access'] ?? [];
$keyFingerprint = hash('sha256', $migrationKey);
$enabled = $migrationKey !== '';
$unlocked = $enabled
    && is_array($access)
    && ($access['expires'] ?? 0) > time()
    && hash_equals($keyFingerprint, (string) ($access['key'] ?? ''));
$action = '';
$error = '';
$notice = '';
$tables = [];
$present = [];
$failed = [];
$databaseName = '';

if (!$unlocked) {
    unset($_SESSION['database_migration_access']);
}

if (!$enabled) {
    http_response_code(503);
    $error = 'Set APP_MIGRATION_KEY in the application environment to enable this page.';
} elseif (adminIsPost()) {
    adminVerifyCsrf();
    $action = $_POST['action'] ?? '';
    if (!$unlocked) {
        $submittedKey = $_POST['migration_key'] ?? '';
        if ($action === 'unlock' && is_string($submittedKey) && hash_equals($migrationKey, $submittedKey)) {
            session_regenerate_id(true);
            $_SESSION['database_migration_access'] = ['key' => $keyFingerprint, 'expires' => time() + 900];
            header('Location: migrations.php', true, 303);
            exit;
        }
        http_response_code(401);
        $error = 'The migration key is incorrect or the session has expired.';
    } elseif ($action === 'lock') {
        unset($_SESSION['database_migration_access']);
        header('Location: migrations.php', true, 303);
        exit;
    }
}

$csrfField = $enabled ? adminCsrfField() : '';
session_write_close();

if ($unlocked) {
    try {
        $schemaPath = envValue('APP_DATABASE_SCHEMA_FILE', dirname(__DIR__) . '/database_schema.sql');
        $schema = is_readable($schemaPath) ? file_get_contents($schemaPath) : false;
        // Only use table definitions. The database selection and seed data stay outside this operation.
        if ($schema === false || !preg_match_all('/^CREATE TABLE IF NOT EXISTS ([a-z_][a-z0-9_]*)[ \t]*\([\s\S]*?^\)[^;\r\n]*;/mi', $schema, $definitions)) {
            throw new RuntimeException('Database table definitions are unavailable.');
        }
        $tables = array_combine($definitions[1], $definitions[0]);

        require_once __DIR__ . '/../config/database.php';
        $databaseName = (string) $conn->query('SELECT DATABASE()')->fetch_row()[0];
        $rows = $conn->query(
            "SELECT TABLE_NAME FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'"
        )->fetch_all(MYSQLI_NUM);
        $present = array_fill_keys(array_column($rows, 0), true);

        if ($action === 'create') {
            $missing = array_diff_key($tables, $present);
            foreach ($missing as $table => $sql) {
                try {
                    $conn->query($sql);
                    $present[$table] = true;
                } catch (mysqli_sql_exception $exception) {
                    $failed[$table] = true;
                    error_log('Database migration failed for ' . $table . ': ' . $exception->getMessage());
                }
            }

            if ($failed !== []) {
                http_response_code(500);
                $error = 'Some tables could not be created. Check the application logs and the database user’s CREATE permission.';
            } else {
                $notice = 'All required tables are present.';
            }
        }
    } catch (Throwable $exception) {
        http_response_code(500);
        $error = 'The table check failed. Check the application logs for details.';
        error_log('Database migration check failed: ' . $exception->getMessage());
    }
}

$missingCount = count(array_diff_key($tables, $present));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Database migrations | GAWHYPE</title>
    <link rel="stylesheet" href="css/admin.css?v=4">
</head>
<?php if (!$unlocked): ?>
<body class="admin-auth-body">
<main class="migration-sign-in auth-form-panel">
    <div class="auth-card-head">
        <h1>Database migrations</h1>
        <p>Enter the migration key to check the database tables.</p>
    </div>
    <?php if ($error !== ''): ?>
        <div class="auth-alert" role="alert"><?= adminEscape($error) ?></div>
    <?php endif; ?>
    <?php if ($enabled): ?>
        <form class="auth-form" method="post" action="migrations.php">
            <?= $csrfField ?>
            <div class="auth-field">
                <label for="migration-key">Migration key</label>
                <input class="input" type="password" name="migration_key" id="migration-key" autocomplete="current-password" required>
            </div>
            <button class="auth-submit" type="submit" name="action" value="unlock">Check tables</button>
        </form>
    <?php endif; ?>
</main>
<?php else: ?>
<body class="admin-body">
<main class="admin-main migration-main">
    <div class="page-head">
        <div>
            <h1>Database migrations</h1>
            <?php if ($databaseName !== ''): ?>
                <p>Connected to <strong><?= adminEscape($databaseName) ?></strong></p>
            <?php endif; ?>
        </div>
        <form method="post" action="migrations.php">
            <?= $csrfField ?>
            <button class="btn btn-secondary" type="submit" name="action" value="lock">Lock page</button>
        </form>
    </div>
    <?php if ($notice !== '' || $error !== ''): ?>
        <div class="admin-flash <?= $error === '' ? 'admin-flash-success' : 'admin-flash-error' ?>"
             role="<?= $error === '' ? 'status' : 'alert' ?>">
            <?= adminEscape($error === '' ? $notice : $error) ?>
        </div>
    <?php endif; ?>
    <?php if ($databaseName !== ''): ?>
        <section class="panel" aria-labelledby="migration-tables">
            <div class="panel-head">
                <div>
                    <h2 id="migration-tables">Required tables</h2>
                    <p><?= count($tables) - $missingCount ?> of <?= count($tables) ?> present</p>
                </div>
            </div>
            <ul class="migration-table-list">
                <?php foreach ($tables as $name => $sql): ?>
                    <li>
                        <code><?= adminEscape($name) ?></code>
                        <?php if (isset($failed[$name])): ?>
                            <span class="badge badge-danger">Could not create</span>
                        <?php elseif (isset($present[$name])): ?>
                            <span class="badge badge-success">Present</span>
                        <?php else: ?>
                            <span class="badge badge-warning">Missing</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="form-actions">
                <?php if ($missingCount > 0): ?>
                    <form method="post" action="migrations.php">
                        <?= $csrfField ?>
                        <button class="btn btn-primary" type="submit" name="action" value="create">Create missing tables</button>
                    </form>
                <?php endif; ?>
                <a class="btn btn-secondary" href="migrations.php">Check again</a>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php endif; ?>
</body>
</html>
