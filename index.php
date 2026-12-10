<?php
require_once __DIR__ . '/config/session.php';
startAppSession();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GAWHYPE - Home</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

   <?php include 'header.php'; ?>

    <main>
        
<main>

    <section class="hero">
        <h1>
            Welcome to GAWHYPE,
            <?php echo htmlspecialchars($_SESSION['user_name']); ?>!
        </h1>

        <h2>Women's Health Matters</h2>

        <p>
            Your health, your strength!
            Learn about women's health awareness,
            education and wellbeing.
        </p>

        <a href="topics.php" class="btn">
            Explore Topics
        </a>
    </section>

    <section class="features">
        <h2>Explore Our Platform</h2>

        <div class="card-container">

            <div class="card">
                <h3>Health Awareness</h3>
                <p>Learn about women's health.</p>
                <a href="topics.php">Learn More</a>
            </div>

            <div class="card">
                <h3>Articles</h3>
                <p>Read health-related articles.</p>
                <a href="articles.php">Read More</a>
            </div>

            <div class="card">
                <h3>Resources</h3>
                <p>Explore useful health resources.</p>
                <a href="resources.php">Explore</a>
            </div>

        </div>
    </section>

</main>

    </main>

  <?php include 'footer.php'; ?>

</body>
</html>
