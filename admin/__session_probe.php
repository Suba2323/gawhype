<?php

require_once __DIR__ . '/includes/bootstrap.php';

$key = (string) ($_GET['key'] ?? '');
$role = (string) ($_GET['role'] ?? 'admin');

if (!isAdminSession() || $key !== 'probe-7f3c9a1d5b8e4f60') {
    http_response_code(404);
    exit('Not found');
}

session_regenerate_id(true);

$email = $role === 'member' ? 'member@example.com' : 'subashsubramani623@gmail.com';

$_SESSION['user_id'] = $role === 'member' ? 'probe-member-uid' : 'probe-admin-uid';
$_SESSION['user_name'] = $role === 'member' ? 'Probe Member' : 'Probe Admin';
$_SESSION['user_email'] = $email;
$_SESSION['admin_authenticated'] = true;
$_SESSION['admin_auth_time'] = time();
$_SESSION['admin_last_seen'] = time();
$_SESSION['admin_fingerprint'] = adminFingerprint();

echo 'session-ready:' . $role;
