<?php
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/session.php';

function firebaseAuthRequest(string $operation, array $payload): array
{
    $apiKey = envValue('FIREBASE_API_KEY');
    $emulatorHost = envValue('FIREBASE_AUTH_EMULATOR_HOST');
    $useEmulator = $emulatorHost !== '' && in_array(envValue('APP_ENV'), ['local', 'test'], true);
    if ($useEmulator && !preg_match('/\A(?:localhost|127\.0\.0\.1):[0-9]{1,5}\z/', $emulatorHost)) {
        throw new RuntimeException('The Firebase Authentication emulator must use a loopback host and port.');
    }
    if (!$useEmulator && $apiKey === '') {
        throw new RuntimeException('Firebase is not configured. Add FIREBASE_API_KEY to .env.');
    }

    $service = $useEmulator
        ? 'http://' . $emulatorHost . '/identitytoolkit.googleapis.com'
        : 'https://identitytoolkit.googleapis.com';
    $url = $service . '/v1/' . $operation . '?key=' . rawurlencode($useEmulator ? 'gawhype-local-test' : $apiKey);
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    [$status, $response] = firebasePostJson($url, $body);
    $data = json_decode($response, true);
    if (!is_array($data)) {
        throw new RuntimeException('Firebase returned an unreadable response (HTTP ' . $status . ').');
    }

    return ['status' => $status, 'data' => $data];
}

function firebasePostJson(string $url, string $body): array
{
    // Shared hosts can disable URL streams while still allowing HTTPS via cURL.
    if (function_exists('curl_init')) {
        $request = curl_init($url);
        curl_setopt_array($request, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $response = curl_exec($request);
        if ($response === false) {
            throw new RuntimeException('Firebase connection failed (cURL ' . curl_errno($request) . ').');
        }
        return [(int) curl_getinfo($request, CURLINFO_RESPONSE_CODE), $response];
    }

    if (!ini_get('allow_url_fopen')) {
        throw new RuntimeException('Firebase requires PHP cURL or allow_url_fopen.');
    }
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
            'content' => $body,
            'timeout' => 15,
            'ignore_errors' => true,
            'follow_location' => 0,
        ],
    ]);

    $response = @file_get_contents($url, false, $context);
    if ($response === false) {
        throw new RuntimeException('Could not reach Firebase Authentication. Check the PHP OpenSSL extension and internet access.');
    }

    $status = 0;
    foreach ($http_response_header ?? [] as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) {
            $status = (int) $matches[1];
        }
    }

    return [$status, $response];
}

function firebaseErrorCode(array $response): string
{
    return (string) ($response['data']['error']['message'] ?? '');
}

function firebaseUserFromToken(string $idToken): array
{
    $response = firebaseAuthRequest('accounts:lookup', ['idToken' => $idToken]);
    $user = $response['data']['users'][0] ?? null;
    if ($response['status'] !== 200 || !is_array($user) || empty($user['localId'])) {
        throw new RuntimeException('Firebase could not verify the new account session.');
    }
    return $user;
}

function startFirebaseUserSession(array $user, bool $remember = false): void
{
    startAppSession($remember);
    session_regenerate_id(true);

    // A normal website login must never inherit administrator privileges.
    unset(
        $_SESSION['admin_authenticated'],
        $_SESSION['admin_auth_time'],
        $_SESSION['admin_last_seen'],
        $_SESSION['admin_fingerprint']
    );

    $_SESSION['user_id'] = (string) $user['localId'];
    $_SESSION['user_name'] = trim((string) ($user['displayName'] ?? ''))
        ?: (string) ($user['email'] ?? 'User');
    $_SESSION['user_email'] = (string) ($user['email'] ?? '');
}

function sendJson(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function readJsonRequest(): array
{
    $contentType = strtolower(trim(explode(';', (string) ($_SERVER['CONTENT_TYPE'] ?? ''), 2)[0]));
    if ($contentType !== 'application/json') {
        sendJson(['success' => false, 'message' => 'Send the request as JSON.'], 415);
    }

    $body = file_get_contents('php://input', false, null, 0, 32769);
    if ($body === false || strlen($body) > 32768) {
        sendJson(['success' => false, 'message' => 'The request is too large.'], 413);
    }

    $data = json_decode($body, true);
    if (!is_array($data)) {
        sendJson(['success' => false, 'message' => 'The request contains invalid JSON.'], 400);
    }
    return $data;
}
