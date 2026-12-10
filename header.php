
<header class="header">

    <div class="logo">
        GAWHYPE ♡
    </div>

    <nav class="main-nav">
        <a href="index.php">Home</a>
        <a href="topics.php">Explore</a>
        <a href="articles.php">Articles</a>
        <a href="resources.php">Resources</a>
        <a href="research.php">Research</a>
        <a href="women.php">Women</a>
        <a href="learning.php">Learning</a>
        <a href="involved.php">Get Involved</a>
        <a href="about.php">About Us</a>
        <?php if (!empty($_SESSION['user_id'])): ?>
            <a href="logout.php">Log out</a>
        <?php endif; ?>
    </nav>

    <button class="follow-btn">Follow</button>

</header>
