<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Get Involved | GAWHYPE</title>
    <meta name="description" content="Join the GAWHYPE community, subscribe for updates, and support women's health awareness.">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'header.php'; ?>

<main class="page-main">
    <section class="page-hero" aria-labelledby="involved-title">
        <div class="page-hero-inner">
            <p class="page-eyebrow">Get involved</p>
            <h1 id="involved-title">Be part of something <em>meaningful</em></h1>
            <p>Join a caring community that shares knowledge, support, and encouragement for women's health and wellbeing.</p>
        </div>
    </section>

    <section class="content-section" aria-label="Ways to get involved">
        <div class="involve-grid">
            <article class="involve-card">
                <div class="involve-icon" aria-hidden="true">&#129309;</div>
                <h2>Join our community</h2>
                <p>Connect with others, share experiences, and grow together in a supportive, welcoming space.</p>
                <a class="btn-outline" href="mailto:hello@gawhype.com">Say hello <span aria-hidden="true">&rarr;</span></a>
            </article>

            <article class="involve-card">
                <div class="involve-icon" aria-hidden="true">&#128140;</div>
                <h2>Get helpful updates</h2>
                <p>Receive women's health tips, new resources, and gentle reminders delivered to your inbox.</p>
                <form class="newsletter-form" action="#" method="post">
                    <label class="sr-only" for="newsletter-email" style="position:absolute;left:-9999px;">Email address</label>
                    <input id="newsletter-email" type="email" name="email" placeholder="Enter your email address" autocomplete="email" required>
                    <button type="submit" class="btn-primary">Subscribe</button>
                </form>
            </article>

            <article class="involve-card">
                <div class="involve-icon" aria-hidden="true">&#128154;</div>
                <h2>Support our mission</h2>
                <p>Help us spread awareness and make reliable women's health information accessible to everyone.</p>
                <a class="btn-outline" href="mailto:hello@gawhype.com">Contact us <span aria-hidden="true">&rarr;</span></a>
            </article>
        </div>

        <div class="cta-banner">
            <div>
                <h2>Have a question or idea?</h2>
                <p>We'd love to hear from you. Every voice helps our community grow.</p>
            </div>
            <a class="btn-primary" href="mailto:hello@gawhype.com">Let's connect <span aria-hidden="true">&rarr;</span></a>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
