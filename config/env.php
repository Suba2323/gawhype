<?php

function loadEnvFile(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $envFile = dirname(__DIR__) . '/.env';
    if (!is_readable($envFile)) {
        return;
    }

    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        if ($name === '' || getenv($name) !== false || isset($_ENV[$name])) {
            continue;
        }

        if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
            $value = substr($value, 1, -1);
        }

        putenv($name . '=' . $value);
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
if (($errorLogPath = appErrorLogPath()) !== null) {
    ini_set('error_log', $errorLogPath);
    ini_set('log_errors', '1');
}
