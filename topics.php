<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Topics | GAWHYPE</title>
    <meta name="description" content="Explore women's health topics including menstrual health, nutrition, mental wellbeing, and preventive care.">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'header.php'; ?>

<main class="page-main">
    <section class="page-hero" aria-labelledby="topics-title">
        <div class="page-hero-inner">
            <p class="page-eyebrow">Explore topics</p>
            <h1 id="topics-title">Women's health, <em>made simple</em></h1>
            <p>Find clear, caring information on the topics that matter most to your wellbeing. Learn at your own pace and come back whenever you need.</p>
        </div>
    </section>

    <section class="content-section" aria-label="Health topics">
        <div class="card-grid">
            <article class="card">
                <div class="card-icon rose" aria-hidden="true">&#127800;</div>
                <h2>Menstrual health</h2>
                <p>Understand your cycle, what's normal, and how to care for yourself with confidence through every phase.</p>
            </article>

            <article class="card">
                <div class="card-icon sage" aria-hidden="true">&#129382;</div>
                <h2>Nutrition &amp; wellness</h2>
                <p>Discover balanced eating habits and simple nourishment tips that support your energy and long-term health.</p>
            </article>

            <article class="card">
                <div class="card-icon lilac" aria-hidden="true">&#129504;</div>
                <h2>Mental wellbeing</h2>
                <p>Learn practical ways to manage stress, nurture emotional health, and feel more grounded day to day.</p>
            </article>

            <article class="card">
                <div class="card-icon gold" aria-hidden="true">&#129658;</div>
                <h2>Preventive care</h2>
                <p>Explore checkups, screenings, and everyday habits that help you stay healthy and informed.</p>
            </article>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
