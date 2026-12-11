<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Women in Focus | GAWHYPE</title>
    <meta name="description" content="Real stories and voices celebrating women's strength, health, and wellbeing.">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'header.php'; ?>

<main class="page-main">
    <section class="page-hero" aria-labelledby="women-title">
        <div class="page-hero-inner">
            <p class="page-eyebrow">Women in focus</p>
            <h1 id="women-title">Real stories. <em>Real strength.</em></h1>
            <p>Honest voices from our community&mdash;reminders that you're not alone on your health and wellbeing journey.</p>
        </div>
    </section>

    <section class="content-section" aria-label="Community stories">
        <div class="story-grid">
            <article class="story-card">
                <span class="story-quote" aria-hidden="true">&ldquo;</span>
                <h2>Understanding my body</h2>
                <p>Learning about my health helped me understand my body better and feel more confident asking questions and making choices that are right for me.</p>
                <p class="story-meta">Community story</p>
            </article>

            <article class="story-card">
                <span class="story-quote" aria-hidden="true">&ldquo;</span>
                <h2>Taking care of myself</h2>
                <p>Small steps toward self-care made a real difference. I learned that rest, nourishment, and kindness to myself are part of staying healthy.</p>
                <p class="story-meta">Community story</p>
            </article>

            <article class="story-card">
                <span class="story-quote" aria-hidden="true">&ldquo;</span>
                <h2>A safe space to learn</h2>
                <p>Every woman deserves support, knowledge, and understanding. Finding a space that felt welcoming made it easier to learn without judgment.</p>
                <p class="story-meta">Community story</p>
            </article>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
