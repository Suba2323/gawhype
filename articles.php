<?php
require_once __DIR__ . '/config/session.php';
startAppSession();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Articles | GAWHYPE</title>
    <meta name="description" content="Read thoughtful articles on women's health, nutrition, mental wellbeing, and preventive care.">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'header.php'; ?>

<main class="page-main">
    <section class="page-hero" aria-labelledby="articles-title">
        <div class="page-hero-inner">
            <p class="page-eyebrow">Articles</p>
            <h1 id="articles-title">Stories and insights for <em>your wellbeing</em></h1>
            <p>Thoughtful reads on women's health, written to inform, comfort, and empower you with knowledge you can use.</p>
            <a class="btn-outline article-library-link" href="publications.php?category=articles">Browse published articles</a>
        </div>
    </section>

    <section class="content-section" aria-label="Articles">
        <div class="card-grid">
            <article class="card">
                <div class="card-icon rose" aria-hidden="true">&#128214;</div>
                <h2>Understanding menstrual health</h2>
                <p>Learn what's typical in a menstrual cycle, common concerns to watch for, and when to reach out for support.</p>
            </article>

            <article class="card">
                <div class="card-icon sage" aria-hidden="true">&#129367;</div>
                <h2>The importance of nutrition</h2>
                <p>See how balanced meals and small daily choices can support your energy, mood, and overall health.</p>
            </article>

            <article class="card">
                <div class="card-icon lilac" aria-hidden="true">&#127769;</div>
                <h2>Caring for mental wellbeing</h2>
                <p>Explore gentle, practical ways to manage stress and build habits that protect your emotional health.</p>
            </article>

            <article class="card">
                <div class="card-icon teal" aria-hidden="true">&#128203;</div>
                <h2>Preventive healthcare, made clear</h2>
                <p>Understand the value of regular checkups and simple preventive steps that help you stay well.</p>
            </article>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
