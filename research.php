<?php
require_once __DIR__ . '/config/session.php';
startAppSession();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Research &amp; Evidence | GAWHYPE</title>
    <meta name="description" content="Explore trusted, evidence-based women's health research and reliable sources.">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'header.php'; ?>

<main class="page-main">
    <section class="page-hero" aria-labelledby="research-title">
        <div class="page-hero-inner">
            <p class="page-eyebrow">Research &amp; evidence</p>
            <h1 id="research-title">Backed by science, <em>built for you</em></h1>
            <p>Explore trusted, evidence-based information about women's health&mdash;carefully chosen to help you feel informed and confident.</p>
        </div>
    </section>

    <section class="content-section" aria-label="Reliable health information">
        <div class="research-feature">
            <div class="research-feature-image">
                <img src="https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?auto=format&fit=crop&w=1000&q=80" alt="Health professional reviewing research and notes">
            </div>

            <div class="research-feature-body">
                <h2>Reliable health information</h2>
                <p>We point you to reputable sources and clear summaries so you can understand the evidence behind women's health topics.</p>

                <ul class="check-list">
                    <li><span class="check" aria-hidden="true">&#10003;</span><span>Latest research from trusted organizations</span></li>
                    <li><span class="check" aria-hidden="true">&#10003;</span><span>Sources you can rely on and verify</span></li>
                    <li><span class="check" aria-hidden="true">&#10003;</span><span>Evidence-based, easy-to-read information</span></li>
                </ul>

                <a href="#research-list" class="btn-primary">Explore research <span aria-hidden="true">&rarr;</span></a>
            </div>
        </div>
    </section>

    <section id="research-list" class="content-section" aria-labelledby="research-list-title">
        <div class="section-heading">
            <p class="page-eyebrow">Trusted sources</p>
            <h2 id="research-list-title">Explore health research</h2>
            <p>Learn more from respected health organizations around the world.</p>
        </div>

        <div class="research-cards">
            <article class="research-card">
                <span class="card-tag">WHO</span>
                <h3>Menstrual health</h3>
                <p>Understand menstrual health, hygiene, and common concerns with guidance from the World Health Organization.</p>
                <a href="https://www.who.int/news-room/fact-sheets/detail/menstrual-health" target="_blank" rel="noopener noreferrer">Read more <span aria-hidden="true">&rarr;</span></a>
            </article>

            <article class="research-card">
                <span class="card-tag">WomensHealth.gov</span>
                <h3>Hormonal health</h3>
                <p>Learn how hormones affect your body and wellbeing across different stages of life.</p>
                <a href="https://womenshealth.gov/" target="_blank" rel="noopener noreferrer">Read more <span aria-hidden="true">&rarr;</span></a>
            </article>

            <article class="research-card">
                <span class="card-tag">WHO</span>
                <h3>Reproductive health</h3>
                <p>Explore reliable information on reproductive and sexual health, care, and rights.</p>
                <a href="https://www.who.int/health-topics/sexual-health" target="_blank" rel="noopener noreferrer">Read more <span aria-hidden="true">&rarr;</span></a>
            </article>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
