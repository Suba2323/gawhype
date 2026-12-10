
<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Learning Resource | GAWHYPE</title>

    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include include 'header.php'; ?>

<section class="learning-hero">

    <h1>Learning Resource</h1>

    <p>Step-by-step learning for better health</p>

    <div class="learning-content">

        <div class="learning-video">

            <div class="play-icon">▶</div>

            <h3>Women's Health Learning</h3>

            <p>Educational videos coming soon</p>

        </div>

        <div class="learning-list">

            <div class="learning-item">
                <span>▶</span>
                <h3>Period Basics</h3>
            </div>

            <div class="learning-item">
                <span>▶</span>
                <h3>Hormone Explained</h3>
            </div>

            <div class="learning-item">
                <span>▶</span>
                <h3>Nutrition Tips</h3>
            </div>

            <div class="learning-item">
                <span>▶</span>
                <h3>Mental Wellness</h3>
            </div>

        </div>

    </div>

</section>
<?php include 'footer.php'; ?>
</body>
</html>
