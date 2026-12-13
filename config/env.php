<?php

function appEnvFilePath(): string
{
    return dirname(__DIR__) . '/.env';
}

function loadEnvFile(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $envFile = appEnvFilePath();
    if (!is_readable($envFile)) {
        return;
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $index => $line) {
        if ($index === 0 && str_starts_with($line, "\xEF\xBB\xBF")) {
            $line = substr($line, 3);
        }
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        // Use the file value when a hosting variable is empty.
        if ($name === '' || (string) getenv($name) !== '' || (string) ($_ENV[$name] ?? '') !== '') {
            continue;
        }

        if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
            $value = substr($value, 1, -1);
        }

        $_ENV[$name] = $value;
    }
}

function envValue(string $name, string $default = ''): string
{
    loadEnvFile();
    if (isset($_ENV[$name])) {
        return (string) $_ENV[$name];
    }
    $value = getenv($name);
    return $value === false ? $default : $value;
}

function appErrorLogPath(): ?string
{
    $setting = trim(envValue('APP_ERROR_LOG', 'true'));
    return match (strtolower($setting)) {
        '', 'true' => __DIR__ . '/gawhype-error.log',
        'false' => null,
        default => $setting,
    };
}

loadEnvFile();
if (appErrorLogPath() !== null) {
    ini_set('error_log', appErrorLogPath());
    ini_set('log_errors', '1');

    if (isset($_SERVER['REQUEST_METHOD']) && !defined('APP_SKIP_REQUEST_LOG')) {
        register_shutdown_function(static function (): void {
            $status = http_response_code() ?: 200;
            $method = preg_replace('/[^A-Z]/', '', substr($_SERVER['REQUEST_METHOD'], 0, 16));
            $path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
            $path = preg_replace('/[\x00-\x1F\x7F]/', '', substr($path, 0, 512));
            $elapsed = max(0, (int) round((microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true))) * 1000));
            error_log(sprintf('HTTP %d %s %s (%d ms)', $status, $method, $path, $elapsed));
        });
    }
}
