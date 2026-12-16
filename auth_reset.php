<?php
require_once __DIR__ . '/config/firebase_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['success' => false, 'message' => 'Use the password reset form.'], 405);
}

$inputEmail = readJsonRequest()['email'] ?? null;
$email = strtolower(trim(is_string($inputEmail) ? $inputEmail : ''));
if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJson(['success' => false, 'message' => 'Enter a valid email address.'], 422);
}

try {
    $response = firebaseAuthRequest('accounts:sendOobCode', [
        'requestType' => 'PASSWORD_RESET',
        'email' => $email,
    ]);
} catch (Throwable $error) {
    error_log('Firebase password reset request failed: ' . $error->getMessage());
    sendJson([
        'success' => false,
        'message' => 'The password reset service is unavailable. Please contact the support team if this continues.',
    ], 503);
}

$code = firebaseErrorCode($response);
if ($response['status'] !== 200 && !in_array($code, ['EMAIL_NOT_FOUND', 'USER_NOT_FOUND'], true)) {
    sendJson([
        'success' => false,
        'message' => 'The password reset service is unavailable. Please contact the support team if this continues.',
    ], 503);
}

sendJson([
    'success' => true,
    'message' => 'If that email is registered, Firebase has sent a password reset link. Check your inbox and spam folder.',
]);
