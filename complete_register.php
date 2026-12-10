
<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/config/database.php';

$email = $_SESSION['verified_email'] ?? '';

if (!$email) {
    echo json_encode(['success' => false, 'message' => 'Please verify your email first.']);
    exit;
}

$stmt = $conn->prepare(
    "SELECT full_name, email, password_hash
     FROM email_otps WHERE email = ? LIMIT 1"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Registration details not found.']);
    exit;
}

$stmt = $conn->prepare(
    "INSERT INTO users (name, email, password)
     VALUES (?, ?, ?)"
);
$stmt->bind_param(
    "sss",
    $user['full_name'],
    $user['email'],
    $user['password_hash']
);

if ($stmt->execute()) {
    $stmt->close();

    $delete = $conn->prepare("DELETE FROM email_otps WHERE email = ?");
    $delete->bind_param("s", $email);
    $delete->execute();
    $delete->close();

    unset($_SESSION['pending_email'], $_SESSION['verified_email']);

    echo json_encode(['success' => true, 'message' => 'Registration successful!']);
} else {
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'Account creation failed.']);
}
?>
