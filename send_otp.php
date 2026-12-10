
<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/config/database.php';
require_once 'mail_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$name = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Enter valid details. Password must be at least 8 characters.']);
    exit;
}

$otp = (string) random_int(100000, 999999);
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$otpHash = password_hash($otp, PASSWORD_DEFAULT);
$expiresAt = date('Y-m-d H:i:s', time() + 300);

$stmt = $conn->prepare(
    "DELETE FROM email_otps WHERE email = ?"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare(
    "INSERT INTO email_otps
    (full_name, email, password_hash, otp_hash, expires_at)
    VALUES (?, ?, ?, ?, ?)"
);
$stmt->bind_param(
    "sssss",
    $name,
    $email,
    $passwordHash,
    $otpHash,
    $expiresAt
);

if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}
$stmt->close();

if (sendOTP($email, $otp)) {
    $_SESSION['pending_email'] = $email;
    echo json_encode(['success' => true, 'message' => 'OTP sent to your email']);
} else {
    $stmt = $conn->prepare("DELETE FROM email_otps WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => false, 'message' => 'Email could not be sent. Check mail settings.']);
}
?>
