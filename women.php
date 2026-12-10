
<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Women in Focus | GAWHYPE</title>

    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include include 'header.php'; ?>

<section class="women-hero">

    <h1>Women in Focus</h1>

    <p>Real Stories. Real Strength.</p>

    <div class="women-cards">

        <div class="women-card">

            <div class="women-icon">♡</div>

            <h2>Understanding My Body</h2>

            <p>
                Learning about my health helped me
                understand my body better.
            </p>

            <h4>— Community Story</h4>

        </div>

        <div class="women-card">

            <div class="women-icon">♡</div>

            <h2>Taking Care of Myself</h2>

            <p>
                Small steps towards self-care
                can make a positive difference.
            </p>

            <h4>— Community Story</h4>

        </div>

        <div class="women-card">

            <div class="women-icon">♡</div>

            <h2>A Safe Space</h2>

            <p>
                Every woman deserves support,
                knowledge and understanding.
            </p>

            <h4>— Community Story</h4>

        </div>

    </div>

</section>
<?php include 'footer.php'; ?>
</body>
</html>
