<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/redirect.php';
require_once __DIR__ . '/activity.php';

/**
 * Protect a page and remember where the visitor was going so they can be
 * returned there after signing in.
 */
function requireSignedInUser(bool $trackAccess = true): void
{
    startAppSession();

    if (empty($_SESSION['user_id'])) {
        $target = currentRelativeDestination();
        $loginPath = appBasePath() . '/login.php';
        header('Location: ' . $loginPath . '?redirect=' . rawurlencode($target));
        exit;
    }

    if ($trackAccess) {
        $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($script !== '' && !in_array($script, ['index.php', 'login.php', 'register.php', 'logout.php'], true)) {
            logUserActivity('restricted_access', $script);
        }
    }
}

function requireGuestUser(): void
{
    startAppSession();

    if (!empty($_SESSION['user_id'])) {
        header('Location: ' . safeRedirectTarget(redirectParam(), 'index.php'));
        exit;
    }
}
