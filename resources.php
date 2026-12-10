
<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resources - GAWHYPE</title>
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
    <h1>Health Resources</h1>

    <div class="card-container">

        <div class="card">
            <h3>Health Education</h3>
            <p>Learn important women's health information.</p>
        </div>

        <div class="card">
            <h3>Nutrition Guide</h3>
            <p>Understand healthy eating habits.</p>
        </div>

        <div class="card">
            <h3>Wellbeing Guide</h3>
            <p>Explore emotional and mental wellbeing.</p>
        </div>

        <div class="card">
            <h3>Healthcare Awareness</h3>
            <p>Understand preventive healthcare.</p>
        </div>

    </div>
</main>
<?php include 'footer.php'; ?>


</body>
</html>
