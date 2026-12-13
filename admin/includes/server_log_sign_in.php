<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#481837">
    <meta name="robots" content="noindex, nofollow">
    <title>Server logs sign in | GAWHYPE</title>
    <link rel="stylesheet" href="<?= adminEscape($stylesheet) ?>">
</head>
<body class="admin-auth-body">
<main class="server-log-sign-in auth-form-panel">
    <div class="auth-card-head">
        <h1>GAWHYPE server logs</h1>
        <p>Sign in to view server requests and errors.</p>
    </div>
    <?php if ($signInError !== ''): ?>
        <div class="auth-alert" role="alert"><?= adminEscape($signInError) ?></div>
    <?php endif; ?>
    <?php if (http_response_code() !== 503): ?>
        <form class="auth-form" method="post" action="<?= adminEscape($logUrl) ?>">
            <?= adminCsrfField() ?>
            <div class="auth-field">
                <label for="logUsername">Username</label>
                <input class="input" id="logUsername" name="username" autocomplete="username" required>
            </div>
            <div class="auth-field">
                <label for="logPassword">Password</label>
                <input class="input" type="password" id="logPassword" name="password" autocomplete="current-password" required>
            </div>
            <button class="auth-submit" type="submit">Sign in</button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
