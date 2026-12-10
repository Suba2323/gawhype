
<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Research & Evidence | GAWHYPE</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include include 'header.php'; ?>
<section class="research-hero">

    <h1>Research & Evidence</h1>

    <p>Backed by science, built for you.</p>

    <div class="research-content">

        <div class="research-image">
            <img src="images/research.jpg"
                 alt="Women's health research">
        </div>

        <div class="research-info">

            <h2>Reliable Health Information</h2>

            <p>Explore trusted information about women's health.</p>

            <ul>
                <li>✓ Latest Research</li>
                <li>✓ Trusted Sources</li>
                <li>✓ Evidence-Based Information</li>
            </ul>

            <a href="#research-list" class="research-btn">
                Explore Research →
            </a>

        </div>

    </div>

</section>

<section id="research-list" class="research-list">
    <h2>Explore Health Research</h2>

    <p>Learn more about women's health through reliable sources.</p>

</section>

<section id="research-list" class="research-list">

    <h2>Explore Health Research</h2>

    <p>Discover reliable women's health information.</p>

    <div class="research-cards">

        <div class="research-card">
            <h3>Menstrual Health</h3>
            <p>Learn about menstrual health and common concerns.</p>
            <a href="https://www.who.int/health-topics/menstrual-health" target="_blank">Read More →</a>
        </div>

        <div class="research-card">
            <h3>Hormonal Health</h3>
            <p>Understand hormones and women's health.</p>
            <a href="https://womenshealth.gov/" target="_blank">Read More →</a>
        </div>

        <div class="research-card">
            <h3>Reproductive Health</h3>
            <p>Explore reproductive health information.</p>
            <a href="https://www.who.int/health-topics/sexual-health" target="_blank">Read More →</a>
        </div>

    </div>

</section>
<?php include 'footer.php'; ?>
</body>
</html>
