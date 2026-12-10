
<?php
require_once __DIR__ . '/env.php';

$host = envValue('DB_HOST', '127.0.0.1');
$username = envValue('DB_USER');
$password = envValue('DB_PASSWORD');
$database = envValue('DB_NAME');
$port = (int) envValue('DB_PORT', '3306');

if ($username === '' || $database === '') {
    throw new RuntimeException('Set DB_USER and DB_NAME in the project .env file.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($host, $username, $password, $database, $port);
$conn->set_charset("utf8mb4");
?>
