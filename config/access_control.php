<?php
require_once __DIR__ . '/session.php';

function requireSignedInUser(): void
{
    startAppSession();

    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function requireGuestUser(): void
{
    startAppSession();

    if (!empty($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
}
