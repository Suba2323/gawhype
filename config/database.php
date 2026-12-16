<?php
require_once __DIR__ . '/env.php';

/** Open the shared mysqli connection on its first use. */
function db(): mysqli
{
    static $connection = null;
    if ($connection instanceof mysqli) {
        return $connection;
    }

    $dbHost = envValue('DB_HOST', '127.0.0.1');
    $dbUsername = envValue('DB_USER');
    $dbPassword = envValue('DB_PASSWORD');
    $dbName = envValue('DB_NAME');
    $dbPort = (int) envValue('DB_PORT', '3306');

    if ($dbUsername === '' || $dbName === '') {
        throw new RuntimeException('Set DB_USER and DB_NAME in the project .env file.');
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $database = new mysqli($dbHost, $dbUsername, $dbPassword, $dbName, $dbPort);
    $database->set_charset('utf8mb4');
    $connection = $database;

    return $connection;
}
