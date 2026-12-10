
<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Articles - GAWHYPE</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include include 'header.php'; ?>

<nav>
    <a href="index.php">Home</a>
    <a href="topics.php">Topics</a>
    <a href="articles.php">Articles</a>
    <a href="resources.php">Resources</a>
</nav>

<main>
    <h1>Women's Health Articles</h1>

    <div class="card-container">

        <div class="card">
            <h3>Understanding Menstrual Health</h3>
            <p>Learn about menstrual cycles and common health concerns.</p>
        </div>

        <div class="card">
            <h3>Importance of Nutrition</h3>
            <p>Discover the importance of balanced nutrition.</p>
        </div>

        <div class="card">
            <h3>Mental Wellbeing</h3>
            <p>Understand emotional wellbeing and stress management.</p>
        </div>

        <div class="card">
            <h3>Preventive Healthcare</h3>
            <p>Learn about regular health checkups and prevention.</p>
        </div>

    </div>
</main>

<footer>
    <p>&copy; 2026 GAWHYPE. All Rights Reserved.</p>
</footer>
<?php include 'footer.php'; ?>
</body>
</html>
