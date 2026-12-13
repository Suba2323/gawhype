<?php

const SERVER_LOG_MAX_BYTES = 256 * 1024;
const SERVER_LOG_LEVELS = [
    'success' => ['Success', 'badge-success', 'HTTP responses with a 2xx status'],
    'error' => ['Error', 'badge-danger', 'PHP errors and HTTP responses with a 4xx or 5xx status'],
    'warning' => ['Warning', 'badge-warning', 'Problems PHP can continue running after'],
    'notice' => ['Notice', 'badge-info', 'PHP notices and deprecation messages'],
    'redirect' => ['Redirect', 'badge-info', 'HTTP responses with a 3xx status'],
    'application' => ['Application', 'badge-neutral', 'Messages written by GAWHYPE'],
];

function adminServerLogSignIn(string $url): ?string
{
    $username = envValue('SERVER_LOG_USERNAME', 'admin');
    $password = envValue('SERVER_LOG_PASSWORD');
    if ($username === '' || $password === '') {
        unset($_SESSION['server_log_access']);
        http_response_code(503);
        if (!is_readable(appEnvFilePath())) {
            return 'PHP cannot read the website’s htdocs/.env file. Check the file location and read permissions.';
        }

        $missing = [];
        if ($username === '') {
            $missing[] = 'SERVER_LOG_USERNAME';
        }
        if ($password === '') {
            $missing[] = 'SERVER_LOG_PASSWORD';
        }
        return 'PHP can read htdocs/.env. Check the value for ' . implode(' and ', $missing) . '.';
    }

    $credentialFingerprint = hash('sha256', $username . "\0" . $password);
    $session = $_SESSION['server_log_access'] ?? [];
    if (is_array($session)
        && ($session['expires'] ?? 0) > time()
        && hash_equals($credentialFingerprint, (string) ($session['credentials'] ?? ''))) {
        if (adminIsPost()) {
            adminVerifyCsrf();
            if (($_POST['action'] ?? '') === 'logout') {
                unset($_SESSION['server_log_access']);
            }
            header('Location: ' . $url, true, 303);
            exit;
        }

        $_SESSION['server_log_access']['expires'] = time() + 7200;
        return null;
    }

    unset($_SESSION['server_log_access']);
    if (!adminIsPost()) {
        return '';
    }

    adminVerifyCsrf();
    $suppliedUser = $_POST['username'] ?? '';
    $suppliedPassword = $_POST['password'] ?? '';
    if (is_string($suppliedUser) && is_string($suppliedPassword)
        && hash_equals($username, $suppliedUser) && hash_equals($password, $suppliedPassword)) {
        session_regenerate_id(true);
        $_SESSION['server_log_access'] = ['credentials' => $credentialFingerprint, 'expires' => time() + 7200];
        header('Location: ' . $url, true, 303);
        exit;
    }

    http_response_code(401);
    return 'The username or password is incorrect.';
}

/**
 * Read a bounded snapshot and keep multiline exceptions together as one entry.
 */
function adminReadServerLog(string $path, int $before = 0): ?array
{
    if (!file_exists($path)) {
        return is_writable(dirname($path)) ? ['entries' => [], 'olderBefore' => 0] : null;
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

        $end = $before > 0 ? min($before, $stat['size']) : $stat['size'];
        $offset = max(0, $end - SERVER_LOG_MAX_BYTES);
        // Include the byte before the window to detect a partial first line.
        if (fseek($file, max(0, $offset - 1)) !== 0) {
            return null;
        }
        $contents = stream_get_contents($file, $end - max(0, $offset - 1));
        if ($contents === false) {
            return null;
        }
    } finally {
        fclose($file);
    }

    $timestampPattern = '\[([0-9]{2}-[A-Za-z]{3}-[0-9]{4} [0-9]{2}:[0-9]{2}:[0-9]{2}[^\]\r\n]*)\] ';
    $olderBefore = $offset;
    if ($offset > 0) {
        // Discard any leading fragment, including lines from an older stack trace.
        $lineEnd = strpos($contents, "\n");
        $contents = $lineEnd === false ? '' : substr($contents, $lineEnd + 1);
        if ($lineEnd !== false && preg_match('/^' . $timestampPattern . '/m', $contents, $first, PREG_OFFSET_CAPTURE)) {
            $olderBefore = $offset + $lineEnd + $first[0][1];
            $contents = substr($contents, $first[0][1]);
        }
    }

    $records = preg_split('/(?=^' . $timestampPattern . ')/m', $contents, -1, PREG_SPLIT_NO_EMPTY);
    $entries = [];

    foreach (array_reverse($records) as $record) {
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
            preg_match('/^HTTP 2[0-9]{2} /', $record) === 1 => 'success',
            preg_match('/^HTTP 3[0-9]{2} /', $record) === 1 => 'redirect',
            preg_match('/^HTTP [45][0-9]{2} /', $record) === 1 => 'error',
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

    return ['entries' => $entries, 'olderBefore' => $olderBefore];
}
