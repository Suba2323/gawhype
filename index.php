<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/site_settings.php';
startAppSession();

$hasSignedInUser = !empty($_SESSION['user_id']);
$instagramSection = instagramSettings();
$userName = htmlspecialchars((string) ($_SESSION['user_name'] ?? 'there'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#631c45">
    <title>GAWHYPE | Women's Health and Wellbeing</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/home.css">
</head>
<body class="home-page">
    <?php include __DIR__ . '/header.php'; ?>

    <main class="home-main">
        <section class="home-hero" aria-labelledby="home-title">
            <div class="home-hero-copy">
                <p class="home-eyebrow"><span aria-hidden="true"></span> A space for women's wellbeing</p>
                <p class="home-greeting"><?php if ($hasSignedInUser): ?>Welcome back, <?= $userName ?><?php else: ?>Welcome to GAWHYPE<?php endif; ?></p>
                <h1 id="home-title">Women's health,<br><em>explained with care.</em></h1>
                <p class="home-intro">Your health, your strength. Explore thoughtful information about women's health, education and wellbeing, all in one place.</p>
                <div class="home-actions">
                    <?php if ($hasSignedInUser): ?>
                        <a href="topics.php" class="home-button home-button-primary">
                            Explore topics
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                        </a>
                        <a href="articles.php" class="home-button home-button-secondary">Read the latest articles</a>
                    <?php else: ?>
                        <a href="topics.php" class="home-button home-button-primary">
                            Explore topics
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                        </a>
                        <a href="register.php" class="home-button home-button-secondary">Create your free account</a>
                    <?php endif; ?>
                </div>
                <p class="home-note">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-8-4.4-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6.6-8 11-8 11Z"/></svg>
                    <?php if ($hasSignedInUser): ?>
                        Learn at your own pace. Come back whenever you need.
                    <?php else: ?>
                        Browse this page freely. Sign in when you're ready to watch videos or explore Instagram content.
                    <?php endif; ?>
                </p>
            </div>

            <div class="home-visual" aria-label="Illustration celebrating women's health and wellbeing" role="img">
                <div class="home-visual-orbit home-visual-orbit-one"></div>
                <div class="home-visual-orbit home-visual-orbit-two"></div>
                <div class="home-visual-sun"></div>
                <div class="home-visual-card home-visual-card-top"><span class="home-visual-dot"></span> Your wellbeing matters</div>
                <div class="home-visual-center">
                    <svg viewBox="0 0 120 120" aria-hidden="true">
                        <path class="home-figure-hair" d="M38 49c-7-27 7-42 23-42 23 0 31 21 21 44l-7 15H45Z"/>
                        <path class="home-figure-face" d="M43 43c0-16 7-26 18-26s18 10 18 26-8 27-18 27-18-11-18-27Z"/>
                        <path class="home-figure-neck" d="M52 65v12h18V65"/>
                        <path class="home-figure-body" d="M29 111c2-24 13-36 32-36s30 12 32 36"/>
                        <path class="home-figure-detail" d="M45 96c6-5 11-7 16-7s10 2 16 7"/>
                        <path class="home-figure-flower" d="M84 27c5-8 14-7 14 0 0 5-5 8-11 8 3 5 3 10-2 12-7 2-11-6-7-13-7 1-13-2-12-8 2-6 10-5 16 1Z"/>
                    </svg>
                </div>
                <div class="home-visual-card home-visual-card-bottom">
                    <span class="home-visual-heart" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20.8 8.7c0 5.3-8.8 11-8.8 11s-8.8-5.7-8.8-11A4.6 4.6 0 0 1 12 6.5a4.6 4.6 0 0 1 8.8 2.2Z"/></svg></span>
                    Knowledge builds confidence
                </div>
                <span class="home-visual-spark home-visual-spark-one" aria-hidden="true">✦</span>
                <span class="home-visual-spark home-visual-spark-two" aria-hidden="true">✧</span>
            </div>
        </section>

        <section class="home-explore" aria-labelledby="explore-title">
            <div class="home-section-heading">
                <div>
                    <p class="home-eyebrow">Explore at your pace</p>
                    <h2 id="explore-title">A good place to begin</h2>
                </div>
                <p>Find clear, useful information for every step of your learning journey.</p>
            </div>

            <div class="home-card-grid">
                <a class="home-card" href="topics.php">
                    <span class="home-card-icon home-icon-rose" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 21s-8-4.4-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6.6-8 11-8 11Z"/><path d="M8 12h2l1.3-2.5L13 15l1.2-3H17"/></svg></span>
                    <span class="home-card-content"><span class="home-card-kicker">Learn</span><strong>Health awareness</strong><span>Explore approachable information about women's health.</span></span>
                    <span class="home-card-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="home-card" href="articles.php">
                    <span class="home-card-icon home-icon-lilac" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 3.5h10l4 4V21H5z"/><path d="M14 3v5h5M8 12h8M8 16h8"/></svg></span>
                    <span class="home-card-content"><span class="home-card-kicker">Discover</span><strong>Articles</strong><span>Read stories and insights on health and wellbeing.</span></span>
                    <span class="home-card-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="home-card" href="resources.php">
                    <span class="home-card-icon home-icon-gold" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22.5z"/><path d="M4 5.5v17M8 7h8M8 11h8M8 15h6"/></svg></span>
                    <span class="home-card-content"><span class="home-card-kicker">Find support</span><strong>Resources</strong><span>Browse useful resources to support your wellbeing.</span></span>
                    <span class="home-card-arrow" aria-hidden="true">↗</span>
                </a>
            </div>
        </section>

        <section class="home-explore" aria-labelledby="member-title">
            <div class="home-section-heading">
                <div>
                    <p class="home-eyebrow">Member experiences</p>
                    <h2 id="member-title">Watch and explore</h2>
                </div>
                <p>Choose a feature below. We'll ask you to sign in, then take you straight to it.</p>
            </div>

            <div class="home-card-grid home-card-grid-two<?= $instagramSection['enabled'] ? '' : ' home-card-grid-single' ?>">
                <a class="home-card home-card-feature" href="videos.php"
                   data-track-activity="video_click" data-activity-detail="Home: Watch our videos">
                    <span class="home-card-icon home-icon-sage" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m10 9 5 3-5 3z"/></svg></span>
                    <span class="home-card-content"><span class="home-card-kicker">Members · Videos</span><strong>Watch our videos</strong><span>Short, supportive lessons on women's health and everyday wellbeing.</span></span>
                    <span class="home-card-arrow" aria-hidden="true">↗</span>
                </a>
                <?php if ($instagramSection['enabled']): ?>
                    <a class="home-card home-card-feature" href="instagram.php"
                       data-track-activity="instagram_click" data-activity-detail="Home: Explore Instagram content">
                        <span class="home-card-icon home-icon-berry" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/></svg></span>
                        <span class="home-card-content"><span class="home-card-kicker">Members · Instagram</span><strong>Explore Instagram content</strong><span>Find our latest social posts and open them on Instagram when you're ready.</span></span>
                        <span class="home-card-arrow" aria-hidden="true">↗</span>
                    </a>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
    <script src="js/media-tracking.js?v=1" defer></script>
</body>
</html>
