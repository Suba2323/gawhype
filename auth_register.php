
<?php

require_once __DIR__ . '/config/firebase_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson([
        'success' => false,
        'message' => 'Use the registration form.'
    ], 405);
}

$input = readJsonRequest();

$email = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJson([
        'success' => false,
        'message' => 'Enter a valid email address.'
    ], 422);
}

// Validate password
if (
    strlen($password) < 8 ||
    strlen($password) > 4096 ||
    !preg_match('/[a-z]/', $password) ||
    !preg_match('/[A-Z]/', $password) ||
    !preg_match('/[0-9]/', $password) ||
    !preg_match('/[^A-Za-z0-9]/', $password)
) {
    sendJson([
        'success' => false,
        'message' => 'Use at least 8 characters with uppercase and lowercase letters, a number, and a symbol.'
    ], 422);
}

try {

    // Create Firebase account
    $created = firebaseAuthRequest('accounts:signUp', [
        'email' => $email,
        'password' => $password,
        'returnSecureToken' => true,
    ]);

    if (
        $created['status'] !== 200 ||
        empty($created['data']['idToken'])
    ) {

        $code = firebaseErrorCode($created);

        if (in_array($code, [
            'API_KEY_INVALID',
            'PROJECT_NOT_FOUND',
            'CONFIGURATION_NOT_FOUND',
            'OPERATION_NOT_ALLOWED'
        ], true)) {

            sendJson([
                'success' => false,
                'message' => 'Firebase Authentication is not configured correctly. Please contact the support team.'
            ], 503);
        }

        $message = match ($code) {

            'EMAIL_EXISTS' =>
                'An account already exists for that email. Try logging in.',

            'INVALID_EMAIL' =>
                'Enter a valid email address.',

            default =>
                str_starts_with($code, 'WEAK_PASSWORD')
                    ? 'Choose a stronger password.'
                    : 'Firebase could not create the account. Check the Firebase settings and try again.',
        };

        sendJson([
            'success' => false,
            'message' => $message
        ], 400);
    }
    // Save the registered user in MySQL. A database problem must not leave the
    // Firebase account created but the visitor stuck on an error screen.
    try {
        require_once __DIR__ . '/config/database.php';

        $firebaseUid = (string) $created['data']['localId'];
        $saveUser = $conn->prepare(
            'INSERT INTO users (firebase_uid, email)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE email = VALUES(email)'
        );

        $saveUser->bind_param('ss', $firebaseUid, $email);
        $saveUser->execute();
        $saveUser->close();
    } catch (Throwable $userSaveError) {
        error_log('Registration user save error: ' . $userSaveError->getMessage());
    }

    // Send email verification
    $verification = firebaseAuthRequest('accounts:sendOobCode', [
        'requestType' => 'VERIFY_EMAIL',
        'idToken' => (string) $created['data']['idToken'],
    ]);

    if ($verification['status'] !== 200) {

        error_log(
            'Firebase verification email failed: ' .
            firebaseErrorCode($verification)
        );

        sendJson([
            'success' => true,
            'message' => 'Your account was created, but we could not send the confirmation email. Please contact the support team for help.'
        ]);
    }

    // Registration successful
    sendJson([
        'success' => true,
        'message' => 'Your account is ready. Check your inbox and spam folder for the Firebase confirmation email, then confirm your address before logging in.'
    ]);

} catch (Throwable $error) {

    // Save error in log file
    error_log(
        'Firebase registration error: ' .
        $error->getMessage()
    );

    file_put_contents(
        __DIR__ . '/firebase_error.log',
        date('Y-m-d H:i:s') . ' - ' .
        $error->getMessage() . PHP_EOL,
        FILE_APPEND
    );

    sendJson([
        'success' => false,
        'message' => 'Registration is unavailable. Check the Firebase API key and PHP OpenSSL extension.'
    ], 503);
}
