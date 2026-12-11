<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resources | GAWHYPE</title>
    <meta name="description" content="Helpful women's health resources, guides, and support for your wellbeing journey.">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'header.php'; ?>

<main class="page-main">
    <section class="page-hero" aria-labelledby="resources-title">
        <div class="page-hero-inner">
            <p class="page-eyebrow">Resources</p>
            <h1 id="resources-title">Support you can <em>count on</em></h1>
            <p>Helpful guides and trusted resources to support your health and wellbeing&mdash;whenever you need a little clarity.</p>
        </div>
    </section>

    <section class="content-section" aria-label="Resources">
        <div class="card-grid">
            <article class="card">
                <div class="card-icon rose" aria-hidden="true">&#128105;&#8205;&#9877;&#65039;</div>
                <h2>Health education</h2>
                <p>Easy-to-understand guides on key women's health topics, so you can feel informed and prepared.</p>
            </article>

            <article class="card">
                <div class="card-icon sage" aria-hidden="true">&#129361;</div>
                <h2>Nutrition guide</h2>
                <p>Practical tips for healthy eating that fit real life and support your body through every stage.</p>
            </article>

            <article class="card">
                <div class="card-icon lilac" aria-hidden="true">&#127793;</div>
                <h2>Wellbeing guide</h2>
                <p>Tools and ideas for nurturing your emotional and mental wellbeing, one small step at a time.</p>
            </article>

            <article class="card">
                <div class="card-icon gold" aria-hidden="true">&#127973;</div>
                <h2>Healthcare awareness</h2>
                <p>Know what to ask, what to expect, and how preventive care can help you stay healthy.</p>
            </article>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
