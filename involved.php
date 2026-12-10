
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
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include include 'header.php'; ?>
<section class="involved-hero">

    <h1>Get Involved</h1>

    <p>Be a part of our women's health community</p>

    <div class="involved-cards">

        <div class="involved-card">
            <div class="involved-icon"></div>
            <h2>Join Our Community</h2>
            <p>Connect with women and share knowledge and support.</p>
            <a href="mailto:hello@gawhype.com">Join Us →</a>
        </div>

        <div class="involved-card">
            <div class="involved-icon">✉</div>
            <h2>Subscribe to Newsletter</h2>
            <p>Stay updated with women's health tips and resources.</p>

            <form action="#" method="post">
                <input type="email" placeholder="Enter your email" required>
                <button type="submit">Subscribe</button>
            </form>
        </div>

        <div class="involved-card">
            <div class="involved-icon">♡</div>
            <h2>Support Our Mission</h2>
            <p>Help us spread awareness and reliable health information.</p>
            <a href="mailto:hello@gawhype.com">Contact Us →</a>
        </div>

    </div>

    <a href="mailto:hello@gawhype.com" class="connect-btn">
        Let's Connect →
    </a>

</section>
<?php include 'footer.php'; ?>
</body>
</html>
