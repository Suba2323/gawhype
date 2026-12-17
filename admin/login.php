<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../config/firebase_auth.php';
require_once __DIR__ . '/../config/activity.php';
require_once __DIR__ . '/../config/user_profiles.php';

if (isAdminSession()) {
    adminRedirect('dashboard.php');
}

$redirect = adminSafeAdminRedirect(is_string($_GET['redirect'] ?? null) ? $_GET['redirect'] : null);
$resetMode = adminIsPost() ? ($_POST['action'] ?? null) === 'reset' : ($_GET['reset'] ?? null) === '1';
$email = '';
$error = '';
$notice = '';
$password = '';
$adminConfigured = adminEmails() !== [];

if (isset($_GET['expired'])) {
    $notice = 'Your administrator session expired. Please sign in again.';
}
if (isset($_GET['logged_out'])) {
    $notice = 'You have been signed out of the administrator console.';
}

$currentEmail = strtolower(trim((string) ($_SESSION['user_email'] ?? '')));
if ($currentEmail !== '' && !isAdminSession()) {
    $notice = 'You are currently signed in as ' . $currentEmail . '. Signing in as an administrator will replace that website session.';
}

if (adminIsPost()) {
    adminVerifyCsrf();

    $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $redirect = adminSafeAdminRedirect(is_string($_POST['redirect'] ?? null) ? $_POST['redirect'] : null);

    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid administrator email address.';
    } elseif ($resetMode) {
        $notice = 'If that address belongs to a configured administrator account, Firebase will send a password reset link.';
        if (in_array($email, adminEmails(), true) && time() >= (int) ($_SESSION['admin_reset_after'] ?? 0)) {
            $_SESSION['admin_reset_after'] = time() + 60;
            try {
                $reset = firebaseAuthRequest('accounts:sendOobCode', ['requestType' => 'PASSWORD_RESET', 'email' => $email]);
                if ($reset['status'] !== 200) {
                    error_log('Admin password reset rejected: ' . firebaseErrorCode($reset));
                }
            } catch (Throwable $resetError) {
                error_log('Admin password reset failed: ' . $resetError->getMessage());
            }
        }
    } elseif ($password === '' || strlen($password) > 4096) {
        $error = 'Enter your administrator password.';
    } elseif (!$adminConfigured) {
        $error = 'No administrator accounts are configured. Add ADMIN_EMAILS to the project .env file.';
    } else {
        try {
            require_once __DIR__ . '/../config/database.php';
            $conn = db();

            // Expired lockouts are cleared before the next attempt.
            $cleanup = $conn->prepare(
                'DELETE FROM login_attempts
                 WHERE email = ? AND locked_until IS NOT NULL AND locked_until <= UTC_TIMESTAMP()'
            );
            $cleanup->bind_param('s', $email);
            $cleanup->execute();
            $cleanup->close();

            $check = $conn->prepare(
                'SELECT failed_attempts,
                        GREATEST(TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), locked_until), 0) AS seconds_left
                 FROM login_attempts WHERE email = ?'
            );
            $check->bind_param('s', $email);
            $check->execute();
            $attempt = $check->get_result()->fetch_assoc();
            $check->close();

            if ($attempt && (int) $attempt['seconds_left'] > 0) {
                $error = 'Too many incorrect password attempts. Try again in ' . (int) $attempt['seconds_left'] . ' seconds.';
            } else {
                $signedIn = firebaseAuthRequest('accounts:signInWithPassword', [
                    'email' => $email,
                    'password' => $password,
                    'returnSecureToken' => true,
                ]);

                if ($signedIn['status'] !== 200 || empty($signedIn['data']['idToken'])) {
                    $code = firebaseErrorCode($signedIn);
                    error_log('Firebase admin sign-in rejected with code: ' . ($code !== '' ? $code : 'UNKNOWN'));

                    if (in_array($code, ['API_KEY_INVALID', 'PROJECT_NOT_FOUND', 'CONFIGURATION_NOT_FOUND', 'OPERATION_NOT_ALLOWED'], true)) {
                        $error = 'Firebase Authentication is not configured correctly. Check FIREBASE_API_KEY in .env.';
                    } elseif ($code === 'TOO_MANY_ATTEMPTS_TRY_LATER') {
                        $error = 'Firebase temporarily blocked sign-in attempts. Wait a few minutes and try again.';
                    } elseif ($code === 'USER_DISABLED') {
                        $error = 'This administrator account has been disabled in Firebase.';
                    } elseif (in_array($code, ['INVALID_PASSWORD', 'EMAIL_NOT_FOUND', 'INVALID_LOGIN_CREDENTIALS'], true)) {
                        $record = $conn->prepare(
                            'INSERT INTO login_attempts (email, failed_attempts, locked_until)
                             VALUES (?, 1, NULL)
                             ON DUPLICATE KEY UPDATE
                                locked_until = IF(failed_attempts >= 4,
                                    DATE_ADD(UTC_TIMESTAMP(), INTERVAL 5 MINUTE), locked_until),
                                failed_attempts = failed_attempts + 1'
                        );
                        $record->bind_param('s', $email);
                        $record->execute();
                        $record->close();

                        $check = $conn->prepare(
                            'SELECT failed_attempts,
                                    GREATEST(TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), locked_until), 0) AS seconds_left
                             FROM login_attempts WHERE email = ?'
                        );
                        $check->bind_param('s', $email);
                        $check->execute();
                        $attempt = $check->get_result()->fetch_assoc();
                        $check->close();

                        if ($attempt && (int) $attempt['seconds_left'] > 0) {
                            $error = 'Five incorrect password attempts. This administrator account is locked for 5 minutes.';
                        } else {
                            $remaining = max(0, 5 - (int) ($attempt['failed_attempts'] ?? 0));
                            $error = 'Invalid administrator email or password. ' . $remaining . ' attempt(s) remaining before a 5-minute lock.';
                        }
                    } else {
                        $error = 'The email or password is incorrect. Please check your details and try again.';
                    }
                } else {
                    $user = firebaseUserFromToken((string) $signedIn['data']['idToken']);
                    $userEmail = strtolower((string) ($user['email'] ?? ''));
                    $firebaseUid = (string) ($user['localId'] ?? '');

                    if (empty($user['emailVerified'])) {
                        $error = 'Confirm your administrator email address in Firebase before signing in.';
                    } elseif ($firebaseUid === '' || !in_array($userEmail, adminEmails(), true)) {
                        // Record the denied attempt for audit purposes, but never create a session.
                        try {
                            $sessionHash = hash('sha256', session_id());
                            $ipAddress = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
                            $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
                            $status = 'denied';

                            $denied = $conn->prepare(
                                'INSERT INTO login_history
                                    (firebase_uid, email, login_status, session_hash, ip_address, user_agent)
                                 VALUES (?, ?, ?, NULL, ?, ?)'
                            );
                            $denied->bind_param('ssss', $firebaseUid, $userEmail, $status, $ipAddress, $userAgent);
                            $denied->execute();
                            $denied->close();
                        } catch (Throwable $auditError) {
                            error_log('Denied admin login audit failed: ' . $auditError->getMessage());
                        }

                        $error = 'This account is not authorised for the GAWHYPE administrator console.';
                    } else {
                        $clear = $conn->prepare('DELETE FROM login_attempts WHERE email = ?');
                        $clear->bind_param('s', $email);
                        $clear->execute();
                        $clear->close();

                        startAdminSession($user);

                        try {
                            saveFirebaseProfile($conn, $user, true);

                            $sessionHash = hash('sha256', session_id());
                            $ipAddress = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
                            $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
                            $status = 'success';

                            $saveLogin = $conn->prepare(
                                'INSERT INTO login_history
                                    (firebase_uid, email, login_status, session_hash, ip_address, user_agent)
                                 VALUES (?, ?, ?, ?, ?, ?)'
                            );
                            $saveLogin->bind_param('ssssss', $firebaseUid, $userEmail, $status, $sessionHash, $ipAddress, $userAgent);
                            $saveLogin->execute();
                            $saveLogin->close();
                        } catch (Throwable $historyError) {
                            error_log('Admin login history error: ' . $historyError->getMessage());
                        }

                        logUserActivity('login', 'admin/login.php', 'Administrator sign-in');
                        adminFlash('success', 'Welcome back. You are signed in to the administrator console.');
                        adminRedirect($redirect);
                    }
                }
            }
        } catch (Throwable $loginError) {
            error_log('Admin login error (' . get_class($loginError) . ', ' . $loginError->getCode() . '): ' . $loginError->getMessage());
            if ($loginError instanceof mysqli_sql_exception || !extension_loaded('mysqli')) {
                $error = 'Administrator sign-in could not access the login database. Contact the site administrator.';
            } elseif (basename($loginError->getFile()) === 'firebase_auth.php') {
                $error = 'The server could not verify your account with Firebase. Please try again later.';
            } else {
                $error = 'Administrator sign-in is unavailable. Contact the site administrator to check the server log.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#481837">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $resetMode ? 'Reset administrator password' : 'Administrator sign in' ?> | GAWHYPE</title>
    <link rel="stylesheet" href="css/admin.css?v=5">
</head>
<body class="admin-auth-body">
<main class="admin-auth-shell">
    <section class="auth-brand-panel">
        <a class="auth-brand" href="../index.php">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20s-7-4-7-10a3.8 3.8 0 0 1 7-2.1A3.8 3.8 0 0 1 19 10c0 6-7 10-7 10Z"/>
                    <path d="M8.5 11.5h2l1-2 1.5 4 1-2h1.5"/>
                </svg>
            </span>
            <span>
                <strong>GAWHYPE</strong>
                <small>Administrator console</small>
            </span>
        </a>

        <div class="auth-brand-copy">
            <h1>Care for the community, <em>clearly</em>.</h1>
            <p>Manage members, review login history, follow in-site activity, and keep the GAWHYPE video and Instagram experiences up to date.</p>
            <ul class="auth-feature-list">
                <li>Server-side administrator authorisation</li>
                <li>Live member and activity reporting</li>
                <li>Video and Instagram content controls</li>
            </ul>
        </div>

        <div class="auth-brand-foot">Women's Health &amp; Wellbeing · Secure admin access</div>
    </section>

    <section class="auth-form-panel">
        <div class="auth-card-head">
            <span class="auth-badge">Secure area</span>
            <h2><?= $resetMode ? 'Reset administrator password' : 'Administrator sign in' ?></h2>
            <p><?= $resetMode ? 'Enter the email address for your administrator account.' : 'Use an authorised Firebase administrator account.' ?></p>
        </div>

        <?php if ($notice !== ''): ?>
            <div class="auth-alert is-info"><?= adminEscape($notice) ?></div>
        <?php endif; ?>

        <?php if (!$adminConfigured): ?>
            <div class="auth-alert is-warning">
                No administrator emails are configured. Add <code>ADMIN_EMAILS</code> to the project <code>.env</code> file before signing in.
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="auth-alert" role="alert"><?= adminEscape($error) ?></div>
        <?php endif; ?>

        <form class="auth-form" method="post" action="login.php" novalidate>
            <?= adminCsrfField() ?>
            <input type="hidden" name="action" value="<?= $resetMode ? 'reset' : 'login' ?>">
            <input type="hidden" name="redirect" value="<?= adminEscape($redirect) ?>">

            <div class="auth-field">
                <label for="adminEmail">Administrator email</label>
                <div class="auth-input-wrap">
                    <span class="auth-field-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
                    </span>
                    <input class="input" type="email" id="adminEmail" name="email" value="<?= adminEscape($email) ?>" placeholder="admin@example.com" autocomplete="username" required>
                </div>
            </div>

            <?php if (!$resetMode): ?>
            <div class="auth-field">
                <label for="adminPassword">Password</label>
                <div class="auth-input-wrap">
                    <span class="auth-field-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg>
                    </span>
                    <input class="input" type="password" id="adminPassword" name="password" placeholder="Your Firebase password" autocomplete="current-password" required>
                    <button class="password-toggle" type="button" data-password-toggle="adminPassword" aria-label="Show password" aria-pressed="false">
                        <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a14.5 14.5 0 0 1-3.2 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.3 0 2.5-.3 3.6-.8"/></svg>
                    </button>
                </div>
            </div>
            <?php endif; ?>

            <button class="auth-submit" type="submit" <?= $adminConfigured ? '' : 'disabled' ?>>
                <?= $resetMode ? 'Send reset link' : 'Sign in to console' ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>

            <a class="panel-link" href="login.php?<?= adminEscape(http_build_query($resetMode ? ['redirect' => $redirect] : ['reset' => '1', 'redirect' => $redirect])) ?>"><?= $resetMode ? 'Back to administrator sign in' : 'Forgot password?' ?></a>
            <div class="auth-form-foot">
                <span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 5 6v5c0 4.4 3 8.4 7 10 4-1.6 7-5.6 7-10V6z"/><path d="m9 12 2 2 4-4"/></svg>
                    Authorised accounts only
                </span>
                <span>Session expires after 2 hours of inactivity</span>
            </div>
        </form>

        <p class="auth-help">
            Looking for your member account? <a href="../login.php">Go to the website login</a>.
        </p>
    </section>
</main>
<script src="js/admin.js?v=1" defer></script>
</body>
</html>
