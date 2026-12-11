<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning | GAWHYPE</title>
    <meta name="description" content="Step-by-step women's health learning resources, from period basics to mental wellness.">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'header.php'; ?>

<main class="page-main">
    <section class="page-hero" aria-labelledby="learning-title">
        <div class="page-hero-inner">
            <p class="page-eyebrow">Learning</p>
            <h1 id="learning-title">Learn at your pace, <em>step by step</em></h1>
            <p>Friendly lessons that make women's health easier to understand&mdash;so you can feel informed and confident every day.</p>
        </div>
    </section>

    <section class="content-section" aria-label="Learning resources">
        <div class="learning-layout">
            <div class="learning-feature">
                <div class="learning-play" aria-hidden="true">&#9654;</div>
                <p class="feature-label">Coming soon</p>
                <h2>Women's health learning series</h2>
                <p>Short, supportive video lessons are on the way&mdash;designed to answer real questions with clarity and care.</p>
            </div>

            <div class="lesson-list" aria-label="Lesson topics">
                <div class="lesson-item">
                    <div class="lesson-num" aria-hidden="true">01</div>
                    <div>
                        <h3>Period basics</h3>
                        <p>Understand your cycle and what's normal for you.</p>
                    </div>
                </div>

                <div class="lesson-item">
                    <div class="lesson-num" aria-hidden="true">02</div>
                    <div>
                        <h3>Hormones explained</h3>
                        <p>How hormones affect your body, mood, and energy.</p>
                    </div>
                </div>

                <div class="lesson-item">
                    <div class="lesson-num" aria-hidden="true">03</div>
                    <div>
                        <h3>Nutrition tips</h3>
                        <p>Simple food habits that support everyday wellbeing.</p>
                    </div>
                </div>

                <div class="lesson-item">
                    <div class="lesson-num" aria-hidden="true">04</div>
                    <div>
                        <h3>Mental wellness</h3>
                        <p>Practical ways to care for your emotional health.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
