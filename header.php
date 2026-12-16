<?php
require_once __DIR__ . '/config/admin.php';

$hasSignedInUser = !empty($_SESSION['user_id']);
$isAdminUser = $hasSignedInUser && isAdminSession();
$currentScript = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
// Only return visitors to a feature that requires login. A direct login from a
// normal public page always lands on the home page.
$authRedirectSuffix = in_array($currentScript, ['videos.php', 'instagram.php'], true)
    ? '?redirect=' . rawurlencode($currentScript)
    : '';
$mainPages = [
    'index.php' => 'Home',
    'topics.php' => 'Explore',
    'articles.php' => 'Articles',
    'resources.php' => 'Resources',
    'research.php' => 'Research',
    'publications.php' => 'Publications',
    'knowledge-collection.php' => 'Knowledge Collection',
    'women.php' => 'Women',
    'learning.php' => 'Learning',
    'involved.php' => 'Get Involved',
    'about.php' => 'About Us',
];
?>
<header class="header site-header">

    <div class="logo">
        GAWHYPE ♡
    </div>

    <button class="site-menu-toggle" id="siteMenuToggle" type="button" aria-controls="siteNavigation" aria-expanded="false" hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        Menu
    </button>
    <nav class="main-nav" id="siteNavigation" aria-label="Main navigation">
        <div class="nav-links">
            <?php foreach ($mainPages as $path => $label): ?>
                <a href="<?= $path ?>"<?= $currentScript === $path ? ' aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
        </div>
    </nav>

    <?php if ($hasSignedInUser): ?>
        <div class="header-account">
            <button class="profile-toggle" id="profileMenuToggle" type="button" aria-label="Open account menu" aria-controls="profileMenu" aria-expanded="false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg>
                <span class="profile-toggle-caret" aria-hidden="true"></span>
            </button>
            <div class="profile-menu" id="profileMenu" aria-labelledby="profileMenuToggle" hidden>
                <p class="profile-menu-name"><?= htmlspecialchars((string) ($_SESSION['user_name'] ?? 'Your account'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php if ($isAdminUser): ?>
                    <a class="profile-logout" href="admin/dashboard.php">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M8 14h3"/></svg>
                        <span>Admin dashboard</span>
                    </a>
                <?php endif; ?>
                <a class="profile-logout" href="logout.php">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                    <span>Log out</span>
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="header-auth-links">
            <a class="follow-btn header-login-link" href="login.php<?= $authRedirectSuffix ?>">Log in</a>
            <a class="follow-btn header-register-link" href="register.php<?= $authRedirectSuffix ?>">Register</a>
        </div>
    <?php endif; ?>

</header>
<script src="js/header-account.js?v=2" defer></script>
<script src="js/site-motion.js?v=1" defer></script>
