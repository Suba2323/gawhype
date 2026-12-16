<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database_schema.php';

function runDatabaseMigrations(mysqli $connection, array $migrations): void
{
    $locked = $connection->query(
        "SELECT GET_LOCK(CONCAT('gawhype:', LEFT(SHA2(DATABASE(), 256), 55)), 60)"
    )->fetch_row()[0];
    if ((int) $locked !== 1) {
        throw new RuntimeException('Could not acquire the database migration lock.');
    }

    $connection->query(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            version VARCHAR(128) NOT NULL PRIMARY KEY,
            checksum CHAR(64) NOT NULL,
            applied_at TIMESTAMP NULL DEFAULT NULL
        ) ENGINE=InnoDB'
    );
    $recorded = array_column(
        $connection->query('SELECT version, checksum, applied_at FROM schema_migrations')->fetch_all(MYSQLI_ASSOC),
        null,
        'version'
    );
    foreach ($recorded as $version => $record) {
        if ($record['applied_at'] === null) {
            throw new RuntimeException("Migration {$version} stopped before completion. Review the database and runtime logs before retrying.");
        }
    }

    $pending = [];
    foreach ($migrations as $version => $sql) {
        $checksum = hash('sha256', $sql);
        $record = $recorded[$version] ?? null;
        if ($record === null) {
            $pending[$version] = [$checksum, $sql];
            continue;
        }
        if ($record['checksum'] !== $checksum) {
            throw new RuntimeException("Migration {$version} changed after it was recorded.");
        }
    }

    $recordMigration = $connection->prepare('INSERT INTO schema_migrations (version, checksum) VALUES (?, ?)');
    $finishMigration = $connection->prepare('UPDATE schema_migrations SET applied_at = CURRENT_TIMESTAMP WHERE version = ?');
    foreach ($pending as $version => [$checksum, $sql]) {
        fwrite(STDOUT, "Applying migration {$version}.\n");
        $recordMigration->execute([$version, $checksum]);

        // DDL can commit implicitly. Leave the record unfinished if any statement fails.
        $connection->multi_query($sql);
        do {
            $result = $connection->store_result();
            if ($result instanceof mysqli_result) {
                $result->free();
            }
        } while ($connection->more_results() && $connection->next_result());

        $finishMigration->execute([$version]);
        fwrite(STDOUT, "Applied migration {$version}.\n");
    }
    if ($pending === []) {
        fwrite(STDOUT, "Database is up to date.\n");
    }
}

$exitCode = 0;
try {
    $directory = envValue('APP_DATABASE_MIGRATIONS_DIR', dirname(__DIR__) . '/database/migrations');
    $files = is_dir($directory) ? glob($directory . '/*.sql') : false;
    if ($files === false) {
        throw new RuntimeException('Database migration directory is unavailable.');
    }

    $migrations = ['00000000000000_initial_tables' => implode("\n", appInitialTableDefinitions())];
    foreach ($files as $file) {
        $version = basename($file, '.sql');
        if (!preg_match('/\A[1-9][0-9]{13}_[a-z0-9_]{1,100}\z/', $version)) {
            throw new RuntimeException("Invalid migration filename: {$version}.sql");
        }
        $sql = file_get_contents($file);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException("Migration {$version}.sql is empty or unreadable.");
        }
        $migrations[$version] = $sql;
    }
    $migrations = array_map(static fn (string $sql): string => str_replace("\r\n", "\n", $sql), $migrations);
    ksort($migrations, SORT_STRING);

    require_once __DIR__ . '/../config/database.php';
    $conn = db();
    runDatabaseMigrations($conn, $migrations);
} catch (Throwable $exception) {
    fwrite(STDERR, 'Database migration failed: ' . $exception->getMessage() . PHP_EOL);
    $exitCode = 1;
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
exit($exitCode);
