<?php

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/redirect.php';

/**
 * Administrator access is controlled by ADMIN_EMAILS in .env.
 *
 * Access requires BOTH:
 *   1. the signed-in email is listed in ADMIN_EMAILS, and
 *   2. the session was created by admin/login.php.
 *
 * A normal website login can never grant admin access.
 */
if (!defined('ADMIN_IDLE_TIMEOUT')) {
    define('ADMIN_IDLE_TIMEOUT', 60 * 60 * 2); // 2 hours without a request
}
if (!defined('ADMIN_SESSION_LIFETIME')) {
    define('ADMIN_SESSION_LIFETIME', 60 * 60 * 12); // 12 hours absolute
}

function adminEmails(): array
{
    $raw = strtolower(envValue('ADMIN_EMAILS', ''));
    $emails = preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];

    return array_values(array_unique(array_filter(
        $emails,
        static fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL)
    )));
}

function adminFingerprint(): string
{
    return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|' . (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
}

function adminSessionExpired(): bool
{
    if (empty($_SESSION['admin_authenticated'])) {
        return true;
    }

    $now = time();
    $lastSeen = (int) ($_SESSION['admin_last_seen'] ?? 0);
    $authenticatedAt = (int) ($_SESSION['admin_auth_time'] ?? 0);

    if ($lastSeen <= 0 || $authenticatedAt <= 0) {
        return true;
    }

    if ($now - $lastSeen > ADMIN_IDLE_TIMEOUT) {
        return true;
    }

    if ($now - $authenticatedAt > ADMIN_SESSION_LIFETIME) {
        return true;
    }

    return !hash_equals((string) ($_SESSION['admin_fingerprint'] ?? ''), adminFingerprint());
}

function isAdminSession(): bool
{
    startAppSession();

    $email = strtolower(trim((string) ($_SESSION['user_email'] ?? '')));
    if ($email === '' || !in_array($email, adminEmails(), true)) {
        return false;
    }

    return !adminSessionExpired();
}

/**
 * Called only after Firebase has verified the email/password.
 * It replaces any existing website session so admin and member identities
 * can never be mixed in one session.
 */
function startAdminSession(array $user): void
{
    startAppSession();
    session_regenerate_id(true);

    $_SESSION = [];
    $_SESSION['user_id'] = (string) ($user['localId'] ?? '');
    $_SESSION['user_name'] = trim((string) ($user['displayName'] ?? ''))
        ?: (string) ($user['email'] ?? 'Administrator');
    $_SESSION['user_email'] = strtolower((string) ($user['email'] ?? ''));
    $_SESSION['admin_authenticated'] = true;
    $_SESSION['admin_auth_time'] = time();
    $_SESSION['admin_last_seen'] = time();
    $_SESSION['admin_fingerprint'] = adminFingerprint();
}

function clearAdminSession(): void
{
    startAppSession();
    unset(
        $_SESSION['admin_authenticated'],
        $_SESSION['admin_auth_time'],
        $_SESSION['admin_last_seen'],
        $_SESSION['admin_fingerprint']
    );

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

function adminPageWhitelist(): array
{
    return [
        'dashboard.php',
        'users.php',
        'user.php',
        'login_history.php',
        'activities.php',
        'videos.php',
        'instagram.php',
        'publications.php',
        'knowledge-collection.php',
        'migrations.php',
        'server_log.php',
    ];
}

function adminCurrentPage(): string
{
    $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    return in_array($script, adminPageWhitelist(), true) ? $script : 'dashboard.php';
}

function adminLoginRedirectUrl(): string
{
    return appBasePath() . '/admin/login.php?redirect=' . rawurlencode(adminCurrentPage());
}

function requireAdminAuth(bool $recordActivity = true): void
{
    startAppSession();

    $email = strtolower(trim((string) ($_SESSION['user_email'] ?? '')));

    if ($email === '') {
        header('Location: ' . adminLoginRedirectUrl());
        exit;
    }

    if (!in_array($email, adminEmails(), true)) {
        adminRenderDenied();
    }

    if (empty($_SESSION['admin_authenticated']) || adminSessionExpired()) {
        clearAdminSession();
        header('Location: ' . adminLoginRedirectUrl() . '&expired=1');
        exit;
    }

    if ($recordActivity) {
        $_SESSION['admin_last_seen'] = time();
    }
}

/**
 * Backwards-compatible alias used by older admin code.
 */
function requireAdminUser(): void
{
    requireAdminAuth();
}

function adminRenderDenied(): never
{
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Access denied | GAWHYPE Admin</title>
        <style>
            * { box-sizing: border-box; }
            body {
                display: grid;
                min-height: 100vh;
                margin: 0;
                padding: 24px;
                place-items: center;
                background: radial-gradient(circle at 20% 10%, #fbe7f1 0, #fff9f6 42%, #f5ecef 100%);
                color: #342733;
                font-family: 'Segoe UI', Arial, sans-serif;
            }
            .denied {
                width: min(480px, 100%);
                padding: 42px 36px;
                border: 1px solid #f0dce4;
                border-radius: 24px;
                background: #fff;
                box-shadow: 0 24px 60px rgba(72, 24, 55, .12);
                text-align: center;
            }
            .denied-icon {
                display: grid;
                width: 64px;
                height: 64px;
                margin: 0 auto 18px;
                place-items: center;
                border-radius: 20px;
                background: #fdf0f5;
                color: #a53a6c;
            }
            .denied-icon svg { width: 30px; height: 30px; }
            h1 { margin: 0 0 10px; color: #481837; font-size: 26px; }
            p { margin: 0 0 24px; color: #756974; line-height: 1.7; font-size: 15px; }
            .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
            a {
                display: inline-flex;
                min-height: 44px;
                align-items: center;
                padding: 0 20px;
                border-radius: 999px;
                background: #741f4e;
                color: #fff;
                font-weight: 700;
                text-decoration: none;
            }
            a.secondary { border: 1px solid #eadde4; background: #fff; color: #741f4e; }
        </style>
    </head>
    <body>
        <main class="denied">
            <div class="denied-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="10" width="16" height="11" rx="2"/>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/>
                </svg>
            </div>
            <h1>Access denied</h1>
            <p>This area is only available to authorised GAWHYPE administrators. Your account does not have administrator access.</p>
            <div class="actions">
                <a href="<?= htmlspecialchars(adminLoginRedirectUrl(), ENT_QUOTES, 'UTF-8') ?>">Administrator sign in</a>
                <a class="secondary" href="<?= htmlspecialchars(appBasePath(), ENT_QUOTES, 'UTF-8') ?>/index.php">Return to website</a>
            </div>
        </main>
    </body>
    </html>
    <?php
    exit;
}
