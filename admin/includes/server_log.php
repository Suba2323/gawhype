<?php

const SERVER_LOG_MAX_BYTES = 256 * 1024;
const SERVER_LOG_MAX_ENTRIES = 200;
const SERVER_LOG_LEVELS = [
    'error' => ['Error', 'badge-danger', 'Fatal errors, parse errors and uncaught exceptions'],
    'warning' => ['Warning', 'badge-warning', 'Problems PHP can continue running after'],
    'notice' => ['Notice', 'badge-info', 'PHP notices and deprecation messages'],
    'application' => ['Application', 'badge-neutral', 'Messages written by GAWHYPE'],
];

function adminRequireServerLogCredentials(): void
{
    header('Cache-Control: no-store, private');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    $username = envValue('SERVER_LOG_USERNAME', 'admin');
    $passwordHash = envValue('SERVER_LOG_PASSWORD_HASH');
    if ($username === '' || (password_get_info($passwordHash)['algo'] ?? null) === null) {
        http_response_code(503);
        exit('Server log sign-in is not configured.');
    }

    $suppliedUser = $_SERVER['PHP_AUTH_USER'] ?? '';
    $suppliedPassword = $_SERVER['PHP_AUTH_PW'] ?? '';
    if ($suppliedUser !== '' && strlen($suppliedPassword) <= 72
        && password_verify($suppliedPassword, $passwordHash) && hash_equals($username, $suppliedUser)) {
        return;
    }

    header('WWW-Authenticate: Basic realm="GAWHYPE Server Logs", charset="UTF-8"');
    http_response_code(401);
    exit('Sign in to view the GAWHYPE server logs.');
}

/**
 * Read a bounded snapshot and keep multiline exceptions together as one entry.
 */
function adminReadServerLog(string $path): ?array
{
    if (!file_exists($path)) {
        return is_writable(dirname($path)) ? [] : null;
    }

    $file = is_file($path) ? @fopen($path, 'rb') : false;
    if ($file === false) {
        return null;
    }

    try {
        $stat = fstat($file);
        if ($stat === false) {
            return null;
        }

        // Include the byte before the window to detect a partial first line.
        $offset = max(0, $stat['size'] - SERVER_LOG_MAX_BYTES);
        if (fseek($file, max(0, $offset - 1)) !== 0) {
            return null;
        }
        $contents = stream_get_contents($file, min($stat['size'], SERVER_LOG_MAX_BYTES + 1));
        if ($contents === false) {
            return null;
        }
    } finally {
        fclose($file);
    }

    $timestampPattern = '\[([0-9]{2}-[A-Za-z]{3}-[0-9]{4} [0-9]{2}:[0-9]{2}:[0-9]{2}[^\]\r\n]*)\] ';
    if ($offset > 0) {
        // Discard any leading fragment, including lines from an older stack trace.
        $lineEnd = strpos($contents, "\n");
        $contents = $lineEnd === false ? '' : substr($contents, $lineEnd + 1);
        if (!preg_match('/^' . $timestampPattern . '/m', $contents, $first, PREG_OFFSET_CAPTURE)) {
            return [];
        }
        $contents = substr($contents, $first[0][1]);
    }

    $records = preg_split('/(?=^' . $timestampPattern . ')/m', $contents, -1, PREG_SPLIT_NO_EMPTY);
    $recent = array_reverse(array_slice($records, -SERVER_LOG_MAX_ENTRIES));
    $entries = [];

    foreach ($recent as $record) {
        $time = '';
        if (preg_match('/^' . $timestampPattern . '/', $record, $match)) {
            $time = $match[1];
            $record = substr($record, strlen($match[0]));
        }

        $record = trim($record);
        if ($record === '') {
            continue;
        }

        $level = match (true) {
            preg_match('/^PHP (?:Fatal error|Parse error|Recoverable fatal error|Error)\b/i', $record) === 1 => 'error',
            str_starts_with($record, 'PHP Warning:') => 'warning',
            preg_match('/^PHP (?:Notice|Deprecated|Strict Standards)\b/i', $record) === 1 => 'notice',
            default => 'application',
        };
        $lines = explode("\n", $record, 2);
        $entries[] = [
            'time' => $time,
            'level' => $level,
            'message' => rtrim($lines[0]),
            'details' => $lines[1] ?? '',
        ];
    }

    return $entries;
}
