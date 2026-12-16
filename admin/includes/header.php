<?php

if (!defined('GAWHYPE_ADMIN_BOOTSTRAPPED')) {
    require_once __DIR__ . '/bootstrap.php';
    define('GAWHYPE_ADMIN_BOOTSTRAPPED', true);
}

$pageTitle = $pageTitle ?? 'Dashboard';
$activeNav = $activeNav ?? 'dashboard';
$adminEmail = (string) ($_SESSION['user_email'] ?? '');
$adminName = (string) ($_SESSION['user_name'] ?? 'Administrator');
$adminInitial = strtoupper(substr($adminName !== '' ? $adminName : $adminEmail, 0, 1));
$flashes = adminTakeFlashes();

$navigation = [
    'dashboard' => ['dashboard.php', 'Dashboard', '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>'],
    'users' => ['users.php', 'Registered Users', '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 20a5.5 5.5 0 0 1 11 0"/><path d="M16 5.5a3 3 0 0 1 0 5.8M17 14.5a5 5 0 0 1 3.5 4.8"/>'],
    'publications' => ['publications.php', 'Publications', '<path d="M6 3h8l4 4v14H6zM14 3v4h4M9 11h6m-6 4h6"/>'],
    'articles' => ['publications.php?category=articles', 'Articles', '<path d="M5 4h14v16H5zm3 4h8m-8 4h8m-8 4h5"/>'],
    'reports' => ['publications.php?category=reports', 'Reports', '<path d="M4 20h16M7 16v-5m5 5V6m5 10V9"/>'],
    'surveys' => ['publications.php?category=surveys', 'Surveys', '<path d="M6 4h12v16H6zm3 5 1 1 3-3m-4 8 1 1 3-3"/>'],
    'knowledge-collection' => ['knowledge-collection.php', 'Knowledge Collection', '<path d="M12 6v14M12 6c-3-2-6-2-9-1v14c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1z"/>'],
    'login_history' => ['login_history.php', 'Login history', '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>'],
    'activities' => ['activities.php', 'Activity', '<path d="M3 12h3l2.2-6 3.6 12 2.4-8 1.8 4H21"/>'],
    'videos' => ['videos.php', 'Videos', '<rect x="3" y="4" width="18" height="16" rx="3"/><path d="m10 9 5 3-5 3z"/>'],
    'instagram' => ['instagram.php', 'Instagram', '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>'],
    'server_log' => ['server_log.php', 'Server logs', '<rect x="3" y="4" width="18" height="16" rx="3"/><path d="m7 9 3 3-3 3m6 0h4"/>'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#481837">
    <meta name="robots" content="noindex, nofollow">
    <title><?= adminEscape($pageTitle) ?> | GAWHYPE Admin</title>
    <link rel="stylesheet" href="css/admin.css?v=5">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar" id="adminSidebar" aria-label="Admin navigation">
        <a class="sidebar-brand" href="dashboard.php">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20s-7-4-7-10a3.8 3.8 0 0 1 7-2.1A3.8 3.8 0 0 1 19 10c0 6-7 10-7 10Z"/>
                    <path d="M8.5 11.5h2l1-2 1.5 4 1-2h1.5"/>
                </svg>
            </span>
            <span class="brand-copy">
                <strong>GAWHYPE</strong>
                <small>Admin console</small>
            </span>
        </a>

        <div class="sidebar-label">Workspace</div>
        <nav class="sidebar-nav">
            <?php foreach ($navigation as $key => [$href, $label, $icon]): ?>
                <a class="sidebar-link <?= $activeNav === $key ? 'is-active' : '' ?>"
                   href="<?= adminEscape($href) ?>"
                   <?= $activeNav === $key ? 'aria-current="page"' : '' ?>>
                    <span class="sidebar-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= $icon ?></svg>
                    </span>
                    <span><?= adminEscape($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-bottom">
            <a class="sidebar-site-link" href="../index.php" target="_blank" rel="noopener">
                <span class="sidebar-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.4 2.4 3.6 5.3 3.6 8.5S14.4 18.1 12 20.5C9.6 18.1 8.4 15.2 8.4 12S9.6 5.9 12 3.5Z"/>
                    </svg>
                </span>
                <span>View website</span>
                <span class="external-arrow" aria-hidden="true">↗</span>
            </a>
            <div class="sidebar-account">
                <span class="avatar" aria-hidden="true"><?= adminEscape($adminInitial) ?></span>
                <div>
                    <strong><?= adminEscape($adminName) ?></strong>
                    <small title="<?= adminEscape($adminEmail) ?>"><?= adminEscape($adminEmail) ?></small>
                </div>
            </div>
        </div>
    </aside>

    <button class="sidebar-overlay" id="adminSidebarOverlay" type="button" aria-label="Close navigation" tabindex="-1"></button>

    <div class="admin-workspace">
        <header class="admin-topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="adminMenuToggle" type="button" aria-label="Open navigation" aria-controls="adminSidebar" aria-expanded="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16"/>
                    </svg>
                </button>
                <div class="topbar-title">
                    <span>GAWHYPE Admin</span>
                    <strong><?= adminEscape($pageTitle) ?></strong>
                </div>
            </div>
            <div class="topbar-right">
                <a class="topbar-link" href="../index.php" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4 10 14M20 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h5"/></svg>
                    <span>View site</span>
                </a>
                <form class="admin-logout-form" method="post" action="logout.php">
                    <?= adminCsrfField() ?>
                    <button class="topbar-logout" type="submit">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                        <span>Log out</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="admin-main">
            <?php foreach ($flashes as $flash): ?>
                <div class="admin-flash admin-flash-<?= adminEscape($flash['type'] ?? 'info') ?>" role="status">
                    <span><?= adminEscape($flash['message'] ?? '') ?></span>
                    <button type="button" class="flash-close" aria-label="Dismiss message">×</button>
                </div>
            <?php endforeach; ?>
