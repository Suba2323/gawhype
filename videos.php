<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
require_once __DIR__ . '/config/database.php';

$videos = [];
$videoError = '';

try {
    $conn = db();
    $result = $conn->query(
        "SELECT id, title, description, video_url, thumbnail_url
         FROM videos
         WHERE status = 'published'
         ORDER BY sort_order ASC, id ASC"
    );

    while ($row = $result->fetch_assoc()) {
        $videos[] = $row;
    }
} catch (Throwable $error) {
    $videoError = 'The video library is temporarily unavailable. Please try again soon.';
    error_log('Public video library error: ' . $error->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Videos | GAWHYPE</title>
    <meta name="description" content="Watch short, supportive GAWHYPE video lessons on women's health and everyday wellbeing.">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/media.css">
</head>
<body class="media-page">

<?php include 'header.php'; ?>

<main class="page-main">
    <section class="page-hero" aria-labelledby="videos-title">
        <div class="page-hero-inner">
            <p class="page-eyebrow">Videos</p>
            <h1 id="videos-title">Watch, learn, <em>feel supported</em></h1>
            <p>Short video lessons designed to make women's health information feel clearer and easier to use in everyday life.</p>
        </div>
    </section>

    <section class="content-section" aria-label="Video library">
        <?php if ($videoError !== ''): ?>
            <p class="media-disclaimer"><?= htmlspecialchars($videoError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <?php elseif ($videos === []): ?>
            <div class="empty-state">
                <strong>No videos are published yet</strong>
                <p>New video lessons will appear here as soon as the GAWHYPE team publishes them.</p>
            </div>
        <?php else: ?>
            <div class="media-grid">
                <?php foreach ($videos as $video): ?>
                    <?php
                    $videoNumber = (int) $video['id'];
                    $videoTitle = htmlspecialchars((string) $video['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $videoDescription = htmlspecialchars((string) $video['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $videoPoster = htmlspecialchars((string) ($video['thumbnail_url'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $videoSource = htmlspecialchars((string) $video['video_url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $videoPosterAttr = $videoPoster !== '' ? ' poster="' . $videoPoster . '"' : '';
                    ?>
                    <article class="video-card">
                        <div class="video-frame">
                            <video
                                id="video-<?= $videoNumber ?>"
                                controls
                                preload="none"
                                playsinline<?= $videoPosterAttr ?>

                                data-video-id="<?= $videoNumber ?>"
                                data-activity-detail="<?= $videoTitle ?>"
                            >
                                <source src="<?= $videoSource ?>">
                                Your browser does not support embedded videos.
                            </video>
                        </div>
                        <div class="video-body">
                            <span class="media-kicker">Video lesson</span>
                            <h2><?= $videoTitle ?></h2>
                            <p><?= nl2br($videoDescription) ?></p>
                            <button
                                type="button"
                                class="btn-primary video-launch"
                                data-video-target="video-<?= $videoNumber ?>"
                                data-activity-detail="<?= $videoTitle ?>"
                            >Watch video <span aria-hidden="true">&rarr;</span></button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include 'footer.php'; ?>
<script src="js/media-tracking.js?v=1" defer></script>
</body>
</html>
