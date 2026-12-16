<?php
require_once __DIR__ . '/config/access_control.php';
requireGuestUser();

$redirectTarget = safeRedirectTarget(redirectParam(), 'index.php');
$registerUrl = registerUrlWithRedirect($redirectTarget);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Women's Research Portal</title>
    <link rel="stylesheet" href="css/login.css">
    <link rel="stylesheet" href="css/auth-feedback.css">
    <link rel="stylesheet" href="css/auth-left.css">
    <link rel="stylesheet" href="css/motion.css?v=1">
</head>
<body>

<div class="login-container">
    <div class="left-section">
        <div class="auth-left-art" aria-hidden="true">
            <svg viewBox="0 0 360 360" fill="none" focusable="false">
                <circle cx="200" cy="150" r="120" stroke="#f3a8cf" stroke-width="2" stroke-dasharray="6 10"/>
                <circle cx="200" cy="150" r="88" stroke="#f7c3dd" stroke-width="2"/>
                <path d="M200 200c-30-22-48-38-48-56a23 23 0 0 1 48-12 23 23 0 0 1 48 12c0 18-18 34-48 56Z" fill="#f9cbe6" opacity=".8"/>
                <path d="M160 150h24l8-16 12 32 10-24 7 8h21" stroke="#d20b80" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M96 250c-18-6-26-22-18-38 16 2 28 14 32 30-4 4-8 6-14 8Z" fill="#f3a8cf"/>
                <path d="M304 250c18-6 26-22 18-38-16 2-28 14-32 30 4 4 8 6 14 8Z" fill="#f3a8cf"/>
                <circle cx="90" cy="90" r="6" fill="#ff9ed4"/>
                <circle cx="300" cy="80" r="4" fill="#ff9ed4"/>
                <circle cx="320" cy="180" r="6" fill="#f7c3dd"/>
                <path d="M70 150l4 9 9 4-9 4-4 9-4-9-9-4 9-4Z" fill="#ff9ed4"/>
            </svg>
        </div>
        <span class="left-eyebrow">Women's Health &amp; Wellbeing</span>
        <div class="brand">
            <div class="logo" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M7 9a5 5 0 0 1 5-5h29v36H12a5 5 0 0 0-5 5z"/><path d="M7 9v36M16 14h16M16 21h14"/></svg></div>
            <div>
                <h1>Women's<br>Research Portal</h1>
                <p>Explore • Learn • Grow</p>
            </div>
        </div>
        <div class="tagline">
            <h2>Empowering Women</h2>
            <h2>Through Knowledge &amp; Research</h2>
        </div>
        <div class="books">
            <div class="book"><span class="book-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H21v17H5.5A2.5 2.5 0 0 0 3 22.5z"/><path d="M3 5.5v17M7 7h10M7 11h9"/></svg></span><span>Research</span></div>
            <div class="book"><span class="book-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m2 9 10-5 10 5-10 5z"/><path d="M6 11v5c3.5 3 8.5 3 12 0v-5M22 9v6"/></svg></span><span>Education</span></div>
            <div class="book"><span class="book-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6M10 22h4M8.5 14.5A7 7 0 1 1 15.5 14c-.8.5-1.2 1.2-1.3 2h-4.4c-.1-.6-.5-1.1-1.3-1.5Z"/><path d="M12 2v2M4.9 5l1.4 1.4M19.1 5l-1.4 1.4"/></svg></span><span>Innovation</span></div>
            <div class="book"><span class="book-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 8.6c0 5.3-8.8 11-8.8 11S3.2 13.9 3.2 8.6A4.6 4.6 0 0 1 12 6.4a4.6 4.6 0 0 1 8.8 2.2Z"/><path d="M8 12h8M12 8v8"/></svg></span><span>Women Empowerment</span></div>
        </div>
    </div>

    <div class="right-section">
        <div class="login-card">
            <div class="lock-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg></div>
            <h2>Login</h2>
            <p class="subtitle"><?= $redirectTarget !== 'index.php' ? 'Log in to continue to your selected feature' : 'Access your account' ?></p>

            <form id="loginForm" method="post" action="auth_login.php" novalidate data-redirect="<?= htmlspecialchars($redirectTarget, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <div class="input-box">
                    <span class="field-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg></span>
                    <input type="email" id="loginEmail" name="email" placeholder="Email Address" autocomplete="email" required>
                </div>
                <div class="input-box">
                    <span class="field-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span>
                    <input type="password" id="loginPassword" name="password" placeholder="Password" autocomplete="current-password" required>
                    <button type="button" class="toggle-password" data-target="loginPassword" aria-label="Show password" aria-pressed="false">
                        <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a14.5 14.5 0 0 1-3.2 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.3 0 2.5-.3 3.6-.8"/></svg>
                    </button>
                </div>
                <div class="options">
                    <label><input type="checkbox" id="rememberMe" name="remember"> Remember Me</label>
                    <button type="button" class="forgot-password" id="forgotPasswordButton">Forgot Password?</button>
                </div>
                <button type="submit" class="login-btn" id="loginButton"><span data-button-label>Login</span><svg class="button-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
            </form>

            <div class="or"><span></span> OR <span></span></div>
            <p class="register">Don't have an account? <a href="<?= htmlspecialchars($registerUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Register here</a></p>
        </div>
    </div>
</div>

<div class="auth-dialog" id="authDialog" hidden>
    <div class="auth-dialog-card" role="alertdialog" aria-modal="true" aria-labelledby="dialogTitle" aria-describedby="dialogMessage">
        <div class="auth-dialog-icon" id="dialogIcon" aria-hidden="true">
            <svg id="dialogSuccessIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
        </div>
        <h2 id="dialogTitle">Notice</h2>
        <p id="dialogMessage"></p>
        <button type="button" class="auth-dialog-button" id="dialogClose">Continue</button>
    </div>
</div>
<div class="auth-dialog" id="resetDialog" hidden>
    <form class="auth-dialog-card reset-dialog-card" id="resetForm" method="post" action="auth_reset.php" role="dialog" aria-modal="true" aria-labelledby="resetTitle" aria-describedby="resetDescription" novalidate>
        <div class="auth-dialog-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg></div>
        <h2 id="resetTitle">Reset your password</h2>
        <p id="resetDescription">Enter the email address linked to your account. Firebase will send a password reset link.</p>
        <label class="reset-email-label" for="resetEmail">Email address</label>
        <div class="input-box reset-email-input">
            <span class="field-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg></span>
            <input type="email" id="resetEmail" name="email" placeholder="Email Address" autocomplete="email" required>
        </div>
        <div class="reset-dialog-actions">
            <button type="button" class="reset-cancel" id="cancelReset">Cancel</button>
            <button type="submit" class="auth-dialog-button" id="resetButton"><span data-button-label>Send reset link</span></button>
        </div>
    </form>
</div>
<script src="js/auth-forms.js?v=20261210-2" defer></script>
</body>
</html>
