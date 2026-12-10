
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

    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'header.php'; ?>

<section class="about-hero">

    <h1>About GAWHYPE</h1>

    <p>Empowering Women Through Knowledge and Awareness.</p>

</section>

<section class="about-content">

    <div class="about-image">
        <img src="images/about.jpg" alt="About GAWHYPE">
    </div>

    <div class="about-info">

        <h2>Who We Are</h2>

        <p>
            GAWHYPE is a women's health awareness
            platform dedicated to sharing knowledge,
            resources and educational information.
        </p>

        <h2>Our Mission</h2>

        <p>
            Our mission is to make reliable women's
            health information easier to understand
            and accessible to everyone.
        </p>

        <h2>Our Vision</h2>

        <p>
            We believe every woman deserves access
            to knowledge, awareness and support.
        </p>

    </div>

</section>

<section class="about-values">

    <h2>What We Believe</h2>

    <div class="values-grid">

        <div class="value-card">
            <h3>♡ Knowledge</h3>
            <p>Making health education accessible.</p>
        </div>

        <div class="value-card">
            <h3>✿ Awareness</h3>
            <p>Encouraging informed conversations.</p>
        </div>

        <div class="value-card">
            <h3>♡ Support</h3>
            <p>Creating a supportive community.</p>
        </div>

    </div>

</section>
<?php include 'footer.php'; ?>
</body>
</html>
