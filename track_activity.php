<?php
require_once __DIR__ . '/config/firebase_auth.php';
require_once __DIR__ . '/config/access_control.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['success' => false, 'message' => 'Use the activity tracker.'], 405);
}

startAppSession();
if (empty($_SESSION['user_id'])) {
    sendJson(['success' => false, 'message' => 'Please sign in to continue.'], 401);
}

$input = readJsonRequest();
$type = (string) ($input['type'] ?? '');
$page = basename((string) ($input['page'] ?? ''));
$detail = trim((string) ($input['detail'] ?? ''));

$allowedTypes = ['video_click', 'video_view', 'instagram_click', 'feature_access'];
$allowedPages = ['index.php', 'videos.php', 'instagram.php'];

if (!in_array($type, $allowedTypes, true) || !in_array($page, $allowedPages, true)) {
    sendJson(['success' => false, 'message' => 'Unknown activity.'], 422);
}

logUserActivity($type, $page, $detail !== '' ? $detail : null);

sendJson(['success' => true]);
