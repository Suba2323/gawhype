<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
require_once __DIR__ . '/config/site_settings.php';

$instagram = instagramSettings();
$instagramEnabled = $instagram['enabled'];
$instagramExplore = $instagram['explore_url'];

$posts = [
    [
        'id' => 'cycle-kindness',
        'title' => 'Be kind to yourself through every phase',
        'caption' => 'A gentle reminder that your cycle can change how you feel, and that rest is part of caring for yourself.',
        'image' => 'https://images.unsplash.com/photo-1499209974431-9dddcece7f88?auto=format&fit=crop&w=900&q=80',
    ],
    [
        'id' => 'nourish-daily',
        'title' => 'Small nourishment, every day',
        'caption' => 'Simple food choices can support your energy without turning wellbeing into another chore.',
        'image' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=900&q=80',
    ],
    [
        'id' => 'quiet-moments',
        'title' => 'Make room for quiet moments',
        'caption' => 'A few mindful minutes can help you reconnect with how you are feeling and what you need.',
        'image' => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?auto=format&fit=crop&w=900&q=80',
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instagram Explore | GAWHYPE</title>
    <meta name="description" content="Explore GAWHYPE's women's health and wellbeing content on Instagram.">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/media.css">
</head>
<body class="media-page">

<?php include 'header.php'; ?>

<main class="page-main">
    <section class="page-hero" aria-labelledby="instagram-title">
        <div class="page-hero-inner">
            <p class="page-eyebrow">Instagram Explore</p>
            <h1 id="instagram-title">A little more <em>connection</em></h1>
            <p>Browse a selection of our social content here, then open Instagram when you want to see more.</p>
        </div>
    </section>

    <section class="content-section" aria-label="Instagram content">
        <p class="media-disclaimer">
            <strong>About tracking:</strong> GAWHYPE records clicks made on this page only. We do not track your activity on Instagram or anywhere else outside this website.
        </p>

        <?php if (!$instagramEnabled): ?>
            <div class="empty-state">
                <strong>Instagram Explore is taking a short break</strong>
                <p>The GAWHYPE team has temporarily disabled this section. Please check back soon.</p>
            </div>
        <?php else: ?>
            <div class="instagram-grid">
                <?php foreach ($posts as $post): ?>
                    <?php
                    $postTitle = htmlspecialchars((string) $post['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $postCaption = htmlspecialchars((string) $post['caption'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $postImage = htmlspecialchars((string) $post['image'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    ?>
                    <article class="instagram-card">
                        <img class="instagram-image" src="<?= $postImage ?>" alt="" loading="lazy">
                        <div class="instagram-body">
                            <span class="media-kicker">@gawhype on Instagram</span>
                            <h2><?= $postTitle ?></h2>
                            <p><?= $postCaption ?></p>
                            <a
                                class="btn-primary instagram-open"
                                href="<?= htmlspecialchars($instagramExplore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                data-track-activity="instagram_click"
                                data-activity-detail="<?= $postTitle ?>"
                            >Explore on Instagram <span aria-hidden="true">&nearr;</span></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include 'footer.php'; ?>
<script src="js/media-tracking.js?v=1" defer></script>
</body>
</html>
