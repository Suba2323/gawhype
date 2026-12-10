
<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$email = $_SESSION['pending_email'] ?? '';
$otp = trim($_POST['otp'] ?? '');

if (!$email || !preg_match('/^[0-9]{6}$/', $otp)) {
    echo json_encode(['success' => false, 'message' => 'Invalid OTP']);
    exit;
}

$stmt = $conn->prepare(
    "SELECT id, otp_hash, expires_at, attempts
     FROM email_otps WHERE email = ? LIMIT 1"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'OTP not found']);
    exit;
}

if ((int)$row['attempts'] >= 5) {
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Request a new OTP.']);
    exit;
}

if (strtotime($row['expires_at']) < time()) {
    echo json_encode(['success' => false, 'message' => 'OTP expired. Request a new OTP.']);
    exit;
}

if (!password_verify($otp, $row['otp_hash'])) {
    $stmt = $conn->prepare(
        "UPDATE email_otps SET attempts = attempts + 1 WHERE id = ?"
    );
    $stmt->bind_param("i", $row['id']);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => false, 'message' => 'Incorrect OTP']);
    exit;
}

$_SESSION['verified_email'] = $email;
echo json_encode(['success' => true, 'message' => 'OTP verified successfully']);
?>
