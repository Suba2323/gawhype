<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | GAWHYPE</title>
    <meta name="description" content="Learn about GAWHYPE, a welcoming space for women's health awareness, education, and support.">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'header.php'; ?>

<main class="page-main">
    <section class="page-hero" aria-labelledby="about-title">
        <div class="page-hero-inner">
            <p class="page-eyebrow">About GAWHYPE</p>
            <h1 id="about-title">A kinder space for <em>women's health</em></h1>
            <p>GAWHYPE makes reliable women's health information feel clear, approachable, and supportive&mdash;so you can learn with confidence at your own pace.</p>
        </div>
    </section>

    <section class="content-section about-layout" aria-label="About GAWHYPE">
        <div class="about-image">
            <img src="https://images.unsplash.com/photo-1573497019940-1c28c88b4f3e?auto=format&fit=crop&w=1000&q=80" alt="Women connecting and supporting one another in a welcoming space">
        </div>

        <div class="about-copy">
            <div class="about-block">
                <h2><span class="dot" aria-hidden="true"></span>Who we are</h2>
                <p>GAWHYPE is a women's health awareness platform built to share trusted knowledge, practical resources, and thoughtful education. We believe learning about your health should feel safe and empowering, never confusing or overwhelming.</p>
            </div>

            <div class="about-block">
                <h2><span class="dot" aria-hidden="true"></span>Our mission</h2>
                <p>We make reliable women's health information easy to understand and accessible to everyone. From everyday wellbeing to important health topics, we help you find answers you can trust.</p>
            </div>

            <div class="about-block">
                <h2><span class="dot" aria-hidden="true"></span>Our vision</h2>
                <p>We imagine a world where every woman has access to the knowledge, awareness, and support she deserves&mdash;and feels confident taking care of her health.</p>
            </div>
        </div>
    </section>

    <section class="content-section" aria-labelledby="values-title">
        <div class="section-heading">
            <p class="page-eyebrow">What we believe</p>
            <h2 id="values-title">Care at the heart of everything</h2>
            <p>The values that guide how we create, share, and support.</p>
        </div>

        <div class="values-grid">
            <div class="value-card">
                <div class="value-icon" aria-hidden="true">&#128218;</div>
                <h3>Knowledge</h3>
                <p>Clear, trustworthy health education that helps you make informed choices.</p>
            </div>

            <div class="value-card">
                <div class="value-icon" aria-hidden="true">&#128172;</div>
                <h3>Awareness</h3>
                <p>Open, honest conversations that break stigma and build understanding.</p>
            </div>

            <div class="value-card">
                <div class="value-icon" aria-hidden="true">&#129293;</div>
                <h3>Support</h3>
                <p>A welcoming community where every woman feels seen, heard, and valued.</p>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
