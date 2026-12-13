
<?php
require_once __DIR__ . '/config/firebase_auth.php';
require_once __DIR__ . '/config/redirect.php';
require_once __DIR__ . '/config/activity.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['success' => false, 'message' => 'Use the login form.'], 405);
}

$input = readJsonRequest();
$email = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');
$remember = filter_var($input['remember'] ?? false, FILTER_VALIDATE_BOOLEAN);
$redirectTarget = safeRedirectTarget(
    is_string($input['redirect'] ?? null) ? $input['redirect'] : null,
    'index.php'
);

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || strlen($password) > 4096) {
    sendJson(['success' => false, 'message' => 'Enter a valid email and password.'], 422);
}

try {
    require_once __DIR__ . '/config/database.php';

    // Expired lockouts start with a fresh count on the next attempt.
    $cleanup = $conn->prepare(
        'DELETE FROM login_attempts
         WHERE email = ? AND locked_until IS NOT NULL
         AND locked_until <= UTC_TIMESTAMP()'
    );
    $cleanup->bind_param('s', $email);
    $cleanup->execute();
    $cleanup->close();

    $check = $conn->prepare(
        'SELECT failed_attempts,
         GREATEST(TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), locked_until), 0) AS seconds_left
         FROM login_attempts WHERE email = ?'
    );
    $check->bind_param('s', $email);
    $check->execute();
    $attempt = $check->get_result()->fetch_assoc();
    $check->close();

    if ($attempt && (int) $attempt['seconds_left'] > 0) {
        sendJson([
            'success' => false,
            'message' => 'Too many incorrect passwords. Try again in ' . (int) $attempt['seconds_left'] . ' seconds.',
        ], 429);
    }

    // Firebase login
    $signedIn = firebaseAuthRequest('accounts:signInWithPassword', [
        'email' => $email,
        'password' => $password,
        'returnSecureToken' => true,
    ]);

    if ($signedIn['status'] !== 200 || empty($signedIn['data']['idToken'])) {
        $code = firebaseErrorCode($signedIn);

        error_log('Firebase sign-in rejected with code: ' . ($code !== '' ? $code : 'UNKNOWN'));

        if (in_array($code, [
            'API_KEY_INVALID',
            'PROJECT_NOT_FOUND',
            'CONFIGURATION_NOT_FOUND',
            'OPERATION_NOT_ALLOWED'
        ], true)) {
            sendJson([
                'success' => false,
                'message' => 'Firebase Authentication is not configured correctly. Please contact the support team.',
            ], 503);
        }

        if (in_array($code, [
            'INVALID_PASSWORD',
            'EMAIL_NOT_FOUND',
            'INVALID_LOGIN_CREDENTIALS'
        ], true)) {

            $record = $conn->prepare(
                'INSERT INTO login_attempts (email, failed_attempts, locked_until)
                 VALUES (?, 1, NULL)
                 ON DUPLICATE KEY UPDATE
                 locked_until = IF(failed_attempts >= 4,
                 DATE_ADD(UTC_TIMESTAMP(), INTERVAL 5 MINUTE), locked_until),
                 failed_attempts = failed_attempts + 1'
            );

            $record->bind_param('s', $email);
            $record->execute();
            $record->close();

            $check = $conn->prepare(
                'SELECT failed_attempts,
                 GREATEST(TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), locked_until), 0) AS seconds_left
                 FROM login_attempts WHERE email = ?'
            );

            $check->bind_param('s', $email);
            $check->execute();
            $attempt = $check->get_result()->fetch_assoc();
            $check->close();

            if ($attempt && (int) $attempt['seconds_left'] > 0) {
                sendJson([
                    'success' => false,
                    'message' => 'Five incorrect password attempts. This account is locked for 5 minutes.'
                ], 429);
            }

            $remaining = max(0, 5 - (int) ($attempt['failed_attempts'] ?? 0));

            sendJson([
                'success' => false,
                'message' => 'Invalid email or password. ' . $remaining . ' attempt(s) remaining before a 5-minute lock.'
            ], 401);
        }

        if ($code === 'TOO_MANY_ATTEMPTS_TRY_LATER') {
            sendJson([
                'success' => false,
                'message' => 'Firebase temporarily blocked sign-in attempts. Wait a few minutes and try again.'
            ], 429);
        }

        if ($code === 'USER_DISABLED') {
            sendJson([
                'success' => false,
                'message' => 'This account has been disabled. Please contact the support team.'
            ], 403);
        }

        if ($code === 'MISSING_PASSWORD') {
            sendJson([
                'success' => false,
                'message' => 'The password was not included in the sign-in request. Refresh the page and enter your password again.'
            ], 422);
        }

        sendJson([
            'success' => false,
            'message' => 'The email or password is incorrect. Please check your details and try again.'
        ], 401);
    }

    // Clear failed login attempts
    $clear = $conn->prepare('DELETE FROM login_attempts WHERE email = ?');
    $clear->bind_param('s', $email);
    $clear->execute();
    $clear->close();

    // Verify Firebase user
    $user = firebaseUserFromToken((string) $signedIn['data']['idToken']);

    if (empty($user['emailVerified'])) {
        sendJson([
            'success' => false,
            'message' => 'Please confirm your email using the link Firebase sent you before logging in. Check your inbox and spam folder.',
        ], 403);
    }

    $firebaseUid = (string) $user['localId'];
    $userEmail = strtolower((string) ($user['email'] ?? ''));
    $displayName = trim((string) ($user['displayName'] ?? ''));

    // Start the user session first so we can record its identifier.
    startFirebaseUserSession($user, $remember);

    try {
        $saveUser = $conn->prepare(
            'INSERT INTO users (firebase_uid, email, display_name, last_login_at)
             VALUES (?, ?, NULLIF(?, \'\'), NOW())
             ON DUPLICATE KEY UPDATE
                email = VALUES(email),
                display_name = COALESCE(NULLIF(VALUES(display_name), \'\'), display_name),
                last_login_at = NOW()'
        );
        $saveUser->bind_param('sss', $firebaseUid, $userEmail, $displayName);
        $saveUser->execute();
        $saveUser->close();

        $sessionHash = hash('sha256', session_id());
        $ipAddress = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
        $loginStatus = 'success';

        $saveLogin = $conn->prepare(
            'INSERT INTO login_history
                (firebase_uid, email, login_status, session_hash, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $saveLogin->bind_param('ssssss', $firebaseUid, $userEmail, $loginStatus, $sessionHash, $ipAddress, $userAgent);
        $saveLogin->execute();
        $saveLogin->close();
    } catch (Throwable $historyError) {
        // A history failure must not block an otherwise successful sign-in.
        error_log('Login history error: ' . $historyError->getMessage());
    }

    logUserActivity('login', 'login.php', 'Successful sign-in');

    sendJson(['success' => true, 'redirect' => $redirectTarget]);

} catch (Throwable $error) {

    error_log('Firebase login error: ' . $error->getMessage());

    sendJson([
        'success' => false,
        'message' => 'Login is unavailable. Check the Firebase API key, MySQL connection, and PHP OpenSSL/mysqli extensions.'
    ], 503);
}
