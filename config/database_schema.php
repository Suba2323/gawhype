<?php

require_once __DIR__ . '/env.php';

function appInitialTableDefinitions(): array
{
    $path = envValue('APP_DATABASE_SCHEMA_FILE', dirname(__DIR__) . '/database_schema.sql');
    $schema = is_readable($path) ? file_get_contents($path) : false;

    // The canonical schema also contains database-selection and seed statements.
    if ($schema === false || !preg_match_all('/^CREATE TABLE IF NOT EXISTS ([a-z_][a-z0-9_]*)[ \t]*\([\s\S]*?^\)[^;\r\n]*;/mi', $schema, $definitions)) {
        throw new RuntimeException('Database table definitions are unavailable.');
    }

    return array_combine($definitions[1], $definitions[0]);
}
