<?php

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Videos';
$activeNav = 'videos';

$dbError = '';
$errors = [];
$formMode = null;
$formValues = [
    'id' => 0,
    'title' => '',
    'description' => '',
    'video_url' => '',
    'thumbnail_url' => '',
    'status' => 'draft',
    'sort_order' => 0,
];

$videos = [];
$videoSummary = ['total' => 0, 'published' => 0, 'draft' => 0, 'views' => 0];

if (adminIsPost()) {
    adminVerifyCsrf();

    $postAction = (string) ($_POST['action'] ?? '');

    try {
        $conn = db();

        if ($postAction === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                adminFlash('error', 'That video could not be found.');
            } else {
                $delete = $conn->prepare('DELETE FROM videos WHERE id = ?');
                $delete->bind_param('i', $id);
                $delete->execute();
                $delete->close();
                adminFlash('success', 'The video was deleted.');
            }

            adminRedirect('videos.php');
        }

        if ($postAction === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                adminFlash('error', 'That video could not be found.');
            } else {
                $toggle = $conn->prepare(
                    "UPDATE videos
                     SET status = IF(status = 'published', 'draft', 'published')
                     WHERE id = ?"
                );
                $toggle->bind_param('i', $id);
                $toggle->execute();
                $toggle->close();
                adminFlash('success', 'The video publishing status was updated.');
            }

            adminRedirect('videos.php');
        }

        if ($postAction === 'save') {
            $formMode = (int) ($_POST['id'] ?? 0) > 0 ? 'edit' : 'add';
            $formValues = [
                'id' => max(0, (int) ($_POST['id'] ?? 0)),
                'title' => trim((string) ($_POST['title'] ?? '')),
                'description' => trim((string) ($_POST['description'] ?? '')),
                'video_url' => trim((string) ($_POST['video_url'] ?? '')),
                'thumbnail_url' => trim((string) ($_POST['thumbnail_url'] ?? '')),
                'status' => (string) ($_POST['status'] ?? 'draft'),
                'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            ];

            if ($formValues['title'] === '') {
                $errors[] = 'A video title is required.';
            } elseif (mb_strlen($formValues['title']) > 160) {
                $errors[] = 'The video title must be 160 characters or fewer.';
            }

            if (mb_strlen($formValues['description']) > 5000) {
                $errors[] = 'The description must be 5000 characters or fewer.';
            }

            if (!adminUrlIsSafe($formValues['video_url'])) {
                $errors[] = 'Enter a full video URL beginning with http:// or https://.';
            }

            if ($formValues['thumbnail_url'] !== '' && !adminUrlIsSafe($formValues['thumbnail_url'])) {
                $errors[] = 'Enter a full thumbnail URL beginning with http:// or https://, or leave it empty.';
            }

            if (!in_array($formValues['status'], ['published', 'draft'], true)) {
                $errors[] = 'Choose whether the video is published or a draft.';
            }

            $formValues['sort_order'] = max(-9999, min(9999, (int) $formValues['sort_order']));

            if ($errors === []) {
                $thumbnail = $formValues['thumbnail_url'] !== '' ? $formValues['thumbnail_url'] : null;

                if ($formValues['id'] > 0) {
                    $update = $conn->prepare(
                        'UPDATE videos
                         SET title = ?, description = ?, video_url = ?, thumbnail_url = ?,
                             status = ?, sort_order = ?
                         WHERE id = ?'
                    );
                    $update->bind_param(
                        'sssssii',
                        $formValues['title'],
                        $formValues['description'],
                        $formValues['video_url'],
                        $thumbnail,
                        $formValues['status'],
                        $formValues['sort_order'],
                        $formValues['id']
                    );
                    $update->execute();
                    $update->close();
                    adminFlash('success', 'The video was updated.');
                } else {
                    $insert = $conn->prepare(
                        'INSERT INTO videos (title, description, video_url, thumbnail_url, status, sort_order)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $insert->bind_param(
                        'sssssi',
                        $formValues['title'],
                        $formValues['description'],
                        $formValues['video_url'],
                        $thumbnail,
                        $formValues['status'],
                        $formValues['sort_order']
                    );
                    $insert->execute();
                    $insert->close();
                    adminFlash('success', 'The video was added.');
                }

                adminRedirect('videos.php');
            }
        }
    } catch (Throwable $error) {
        $dbError = 'The video change could not be saved. Check the database connection and try again.';
        error_log('Admin video save error: ' . $error->getMessage());
    }
} else {
    $action = (string) ($_GET['action'] ?? 'list');

    if ($action === 'add') {
        $formMode = 'add';
    } elseif ($action === 'edit') {
        $editId = (int) ($_GET['id'] ?? 0);

        try {
            $conn = db();
            $find = $conn->prepare(
                'SELECT id, title, description, video_url, thumbnail_url, status, sort_order
                 FROM videos WHERE id = ? LIMIT 1'
            );
            $find->bind_param('i', $editId);
            $find->execute();
            $video = $find->get_result()->fetch_assoc();
            $find->close();

            if (is_array($video)) {
                $formValues = array_merge($formValues, array_map(
                    static fn ($value) => $value === null ? '' : $value,
                    $video
                ));
                $formMode = 'edit';
            } else {
                adminFlash('error', 'That video could not be found.');
                adminRedirect('videos.php');
            }
        } catch (Throwable $error) {
            $dbError = 'The video could not be loaded for editing.';
            error_log('Admin video edit load error: ' . $error->getMessage());
            adminRedirect('videos.php');
        }
    }
}

try {
    $conn = db();

    $summaryRow = $conn->query(
        "SELECT
            COUNT(*) AS total,
            SUM(status = 'published') AS published,
            SUM(status = 'draft') AS draft,
            (SELECT COUNT(*) FROM user_activity WHERE activity_type = 'video_view') AS views
         FROM videos"
    )->fetch_assoc();

    if (is_array($summaryRow)) {
        foreach ($videoSummary as $key => $value) {
            $videoSummary[$key] = (int) ($summaryRow[$key] ?? 0);
        }
    }

    $videos = $conn->query(
        'SELECT id, title, description, video_url, thumbnail_url, status, sort_order, updated_at
         FROM videos
         ORDER BY sort_order ASC, id ASC'
    )->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $error) {
    if ($dbError === '') {
        $dbError = 'The video library could not be loaded. Import database_schema.sql to create the videos table.';
    }
    error_log('Admin video list error: ' . $error->getMessage());
}

require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Videos</h1>
        <p>Add, edit, publish, or remove the video lessons shown on the public Videos page.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="../videos.php" target="_blank" rel="noopener">View public page</a>
        <?php if ($formMode === null): ?>
            <a class="btn btn-primary" href="videos.php?action=add">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Add video
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($dbError !== ''): ?>
    <div class="admin-flash admin-flash-error" role="alert"><span><?= adminEscape($dbError) ?></span></div>
<?php endif; ?>

<?php if ($formMode !== null): ?>
    <article class="panel form-panel">
        <div class="panel-head">
            <div>
                <h2><?= $formMode === 'edit' ? 'Edit video' : 'Add a video' ?></h2>
                <p>Published videos appear on the member Videos page in the order set below.</p>
            </div>
            <a class="panel-link" href="videos.php">Back to video list</a>
        </div>

        <?php if ($errors !== []): ?>
            <ul class="form-error-list">
                <?php foreach ($errors as $message): ?>
                    <li><?= adminEscape($message) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="post" action="videos.php">
            <?= adminCsrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $formValues['id'] ?>">

            <div class="form-grid">
                <div class="form-field is-full">
                    <label for="videoTitle">Title</label>
                    <input class="input" type="text" id="videoTitle" name="title" value="<?= adminEscape($formValues['title']) ?>" maxlength="160" required>
                </div>

                <div class="form-field is-full">
                    <label for="videoDescription">Description</label>
                    <textarea class="textarea" id="videoDescription" name="description" maxlength="5000" placeholder="A short, supportive description of what this video covers."><?= adminEscape($formValues['description']) ?></textarea>
                    <span class="form-hint">Shown under the video title on the public Videos page.</span>
                </div>

                <div class="form-field">
                    <label for="videoUrl">Video URL</label>
                    <input class="input" type="url" id="videoUrl" name="video_url" value="<?= adminEscape($formValues['video_url']) ?>" maxlength="500" placeholder="https://example.com/video.mp4" required>
                    <span class="form-hint">Use a direct http:// or https:// video file URL.</span>
                </div>

                <div class="form-field">
                    <label for="videoThumbnail">Thumbnail URL <span class="form-hint">(optional)</span></label>
                    <input class="input" type="url" id="videoThumbnail" name="thumbnail_url" value="<?= adminEscape($formValues['thumbnail_url']) ?>" maxlength="500" placeholder="https://example.com/poster.jpg">
                </div>

                <div class="form-field">
                    <label for="videoStatus">Publishing status</label>
                    <select class="select" id="videoStatus" name="status">
                        <option value="published" <?= $formValues['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                        <option value="draft" <?= $formValues['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="videoOrder">Display order</label>
                    <input class="input" type="number" id="videoOrder" name="sort_order" value="<?= (int) $formValues['sort_order'] ?>" min="-9999" max="9999" step="1">
                    <span class="form-hint">Lower numbers appear first.</span>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit"><?= $formMode === 'edit' ? 'Save changes' : 'Add video' ?></button>
                <a class="btn btn-secondary" href="videos.php">Cancel</a>
            </div>
        </form>
    </article>
<?php endif; ?>

<section class="settings-summary" aria-label="Video summary">
    <div class="summary-tile"><span>Total videos</span><strong><?= adminFormatNumber($videoSummary['total']) ?></strong></div>
    <div class="summary-tile"><span>Published</span><strong><?= adminFormatNumber($videoSummary['published']) ?></strong></div>
    <div class="summary-tile"><span>Drafts</span><strong><?= adminFormatNumber($videoSummary['draft']) ?></strong></div>
    <div class="summary-tile"><span>Recorded video views</span><strong><?= adminFormatNumber($videoSummary['views']) ?></strong></div>
</section>

<article class="panel">
    <div class="panel-head">
        <div>
            <h2>Video library</h2>
            <p>Only published videos are visible to signed-in members.</p>
        </div>
        <span class="count-note"><?= adminFormatNumber(count($videos)) ?> in library</span>
    </div>

    <?php if ($videos === []): ?>
        <div class="empty-state">
            <strong>No videos yet</strong>
            <p>Add your first video lesson to start building the public library.</p>
            <a class="btn btn-primary" href="videos.php?action=add">Add video</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Video</th>
                        <th>Status</th>
                        <th>Order</th>
                        <th>Last updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($videos as $video): ?>
                        <tr>
                            <td>
                                <div class="video-cell">
                                    <span class="video-thumb" aria-hidden="true">
                                        <?php if (!empty($video['thumbnail_url'])): ?>
                                            <img src="<?= adminEscape($video['thumbnail_url']) ?>" alt="" loading="lazy">
                                        <?php else: ?>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m10 9 5 3-5 3z"/></svg>
                                        <?php endif; ?>
                                    </span>
                                    <span class="video-cell-title">
                                        <strong><?= adminEscape($video['title']) ?></strong>
                                        <small><?= adminEscape(adminTruncate($video['description'] ?: $video['video_url'], 60)) ?></small>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?= $video['status'] === 'published' ? 'badge-success' : 'badge-neutral' ?>">
                                    <?= adminEscape(ucfirst((string) $video['status'])) ?>
                                </span>
                            </td>
                            <td class="cell-nowrap"><?= (int) $video['sort_order'] ?></td>
                            <td class="cell-nowrap"><?= adminEscape(adminDate($video['updated_at'])) ?></td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-secondary btn-sm" href="videos.php?action=edit&amp;id=<?= (int) $video['id'] ?>">Edit</a>
                                    <form method="post" action="videos.php" style="margin:0">
                                        <?= adminCsrfField() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $video['id'] ?>">
                                        <button class="btn btn-secondary btn-sm" type="submit"><?= $video['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button>
                                    </form>
                                    <form method="post" action="videos.php" data-confirm="Delete “<?= adminEscape($video['title']) ?>”? This cannot be undone." style="margin:0">
                                        <?= adminCsrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $video['id'] ?>">
                                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</article>

<?php require __DIR__ . '/includes/footer.php'; ?>
