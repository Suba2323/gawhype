
<?php $hasSignedInUser = !empty($_SESSION['user_id']); ?>
<header class="header">

    <div class="logo">
        GAWHYPE ♡
    </div>

    <nav class="main-nav">
        <a href="index.php">Home</a>
        <a href="topics.php">Explore</a>
        <a href="articles.php">Articles</a>
        <a href="resources.php">Resources</a>
        <a href="research.php">Research</a>
        <a href="women.php">Women</a>
        <a href="learning.php">Learning</a>
        <a href="involved.php">Get Involved</a>
        <a href="about.php">About Us</a>
    </nav>

    <?php if ($hasSignedInUser): ?>
        <div class="header-account">
            <button class="profile-toggle" id="profileMenuToggle" type="button" aria-label="Open account menu" aria-controls="profileMenu" aria-expanded="false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg>
                <span class="profile-toggle-caret" aria-hidden="true"></span>
            </button>
            <div class="profile-menu" id="profileMenu" aria-labelledby="profileMenuToggle" hidden>
                <p class="profile-menu-name"><?= htmlspecialchars((string) ($_SESSION['user_name'] ?? 'Your account'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <a class="profile-logout" href="logout.php">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                    <span>Log out</span>
                </a>
            </div>
        </div>
    <?php else: ?>
        <button class="follow-btn">Follow</button>
    <?php endif; ?>

</header>
<script src="js/header-account.js?v=1" defer></script>
