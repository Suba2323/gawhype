<?php

require_once __DIR__ . '/config/firebase_auth.php';
require_once __DIR__ . '/config/user_profiles.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    sendJson(['success' => false, 'message' => 'Use the registration form.'], 405);
}

$input = readJsonRequest();
$email = strtolower(trim(is_string($input['email'] ?? null) ? $input['email'] : ''));
$name = trim(is_string($input['full_name'] ?? null) ? $input['full_name'] : '');
$password = is_string($input['password'] ?? null) ? $input['password'] : '';

if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJson(['success' => false, 'message' => 'Enter a valid email address.'], 422);
}
if (!preg_match('/\A[^\p{Cc}]{1,120}\z/u', $name)) {
    sendJson(['success' => false, 'message' => 'Enter your full name using 1 to 120 characters.'], 422);
}
if (
    strlen($password) < 8 || strlen($password) > 4096
    || !preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password)
    || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)
) {
    sendJson(['success' => false, 'message' => 'Use at least 8 characters with uppercase and lowercase letters, a number, and a symbol.'], 422);
}

try {
    require_once __DIR__ . '/config/database.php';
    $connection = db();
    $connection->query('SELECT firebase_uid, display_name, email, created_at FROM users LIMIT 0');

    $created = firebaseAuthRequest('accounts:signUp', [
        'email' => $email,
        'password' => $password,
        'displayName' => $name,
        'returnSecureToken' => true,
    ]);

    if ($created['status'] !== 200 || empty($created['data']['idToken']) || empty($created['data']['localId'])) {
        $code = firebaseErrorCode($created);
        if (in_array($code, ['API_KEY_INVALID', 'PROJECT_NOT_FOUND', 'CONFIGURATION_NOT_FOUND', 'OPERATION_NOT_ALLOWED'], true)) {
            error_log('Firebase registration configuration error: ' . $code);
            sendJson(['success' => false, 'message' => 'Registration is temporarily unavailable. Please try again later.'], 503);
        }
        $message = match ($code) {
            'EMAIL_EXISTS' => 'An account already exists for that email. Try logging in.',
            'INVALID_EMAIL' => 'Enter a valid email address.',
            default => str_starts_with($code, 'WEAK_PASSWORD')
                ? 'Choose a stronger password.'
                : 'Firebase could not create the account. Please try again later.',
        };
        sendJson(['success' => false, 'message' => $message], 400);
    }

    $profileSaved = false;
    try {
        $profile = $created['data'];
        $profile['displayName'] = $name;
        $profile['email'] = $email;
        saveFirebaseProfile($connection, $profile);
        $profileSaved = true;
    } catch (Throwable $error) {
        error_log('Registration user save error: ' . $error->getMessage());
    }

    $verificationSent = false;
    try {
        $verification = firebaseAuthRequest('accounts:sendOobCode', [
            'requestType' => 'VERIFY_EMAIL',
            'idToken' => $created['data']['idToken'],
        ]);
        $verificationSent = $verification['status'] === 200;
        if (!$verificationSent) {
            error_log('Firebase verification email failed: ' . firebaseErrorCode($verification));
        }
    } catch (Throwable $error) {
        error_log('Firebase verification email failed: ' . $error->getMessage());
    }

    if (!$profileSaved) {
        $next = $verificationSent ? 'Confirm your email and sign in to complete registration.' : 'Contact support to complete registration.';
        sendJson(['success' => false, 'message' => 'Your sign-in account was created, but your registration record could not be saved. ' . $next], 503);
    }
    if (!$verificationSent) {
        sendJson(['success' => true, 'message' => 'Your account was created, but we could not send the confirmation email. Please contact support.']);
    }

    sendJson(['success' => true, 'message' => 'Your account is ready. Check your inbox and spam folder and confirm your address before logging in.']);
} catch (Throwable $error) {
    error_log('Firebase registration error: ' . $error->getMessage());
    sendJson(['success' => false, 'message' => 'Registration is temporarily unavailable. Please try again later.'], 503);
}
