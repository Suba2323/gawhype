<?php
require_once __DIR__ . '/config/site_settings.php';
$footerInstagram = instagramSettings();
?>
<footer class="main-footer">

    <div class="footer-content">

        <div class="footer-about">
            <h2>GAWHYPE ♡</h2>
            <p>
                Empowering women through knowledge,
                health awareness and support.
            </p>
        </div>

        <div class="footer-links">
            <h3>Quick Links</h3>
            <a href="index.php">Home</a>
            <a href="topics.php">Explore Topics</a>
            <a href="articles.php">Articles</a>
            <a href="resources.php">Resources</a>
            <a href="publications.php">Publications</a>
            <a href="knowledge-collection.php">Knowledge Collection</a>
        </div>

        <div class="footer-links">
            <h3>More Pages</h3>
            <a href="research.php">Research</a>
            <a href="women.php">Women in Focus</a>
            <a href="learning.php">Learning</a>
            <a href="videos.php">Videos</a>
            <?php if ($footerInstagram['enabled']): ?>
                <a href="instagram.php">Instagram Explore</a>
            <?php endif; ?>
            <a href="about.php">About Us</a>
        </div>

        <div class="footer-contact">
            <h3>Get In Touch</h3>
            <p>Join our women's health community.</p>
            <a href="involved.php">Get Involved →</a>
        </div>

    </div>

    <div class="footer-bottom">
        <p>© 2026 GAWHYPE. All Rights Reserved.</p>
    </div>

</footer>
