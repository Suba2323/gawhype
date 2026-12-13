<?php

require_once __DIR__ . '/env.php';

/**
 * Record an in-site activity for the signed-in user.
 *
 * Logging failures never stop the page from loading, because tracking is
 * secondary to the user's request.
 */
function logUserActivity(string $activityType, ?string $page = null, ?string $details = null): void
{
    $userId = (string) ($_SESSION['user_id'] ?? '');
    if ($userId === '') {
        return;
    }

    $allowedTypes = [
        'login',
        'restricted_access',
        'video_click',
        'video_view',
        'instagram_click',
        'feature_access',
    ];

    if (!in_array($activityType, $allowedTypes, true)) {
        return;
    }

    $email = strtolower(trim((string) ($_SESSION['user_email'] ?? '')));
    $page = $page === null ? null : substr($page, 0, 191);
    $details = $details === null ? null : substr($details, 0, 255);
    $ipAddress = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

    try {
        require_once __DIR__ . '/database.php';
        $conn = db();

        $statement = $conn->prepare(
            'INSERT INTO user_activity
                (firebase_uid, email, activity_type, page, details, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->bind_param(
            'sssssss',
            $userId,
            $email,
            $activityType,
            $page,
            $details,
            $ipAddress,
            $userAgent
        );
        $statement->execute();
        $statement->close();
    } catch (Throwable $error) {
        error_log('User activity logging failed: ' . $error->getMessage());
    }
}
