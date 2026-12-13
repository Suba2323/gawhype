<?php

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Instagram';
$activeNav = 'instagram';

$errors = [];
$dbError = '';
$settings = instagramSettings();
$formValues = [
    'profile_url' => $settings['profile_url'],
    'explore_url' => $settings['explore_url'],
    'enabled' => $settings['enabled'],
];
$stats = ['total' => 0, 'week' => 0, 'month' => 0, 'last_click' => null];

if (adminIsPost()) {
    adminVerifyCsrf();

    $formValues = [
        'profile_url' => trim((string) ($_POST['profile_url'] ?? '')),
        'explore_url' => trim((string) ($_POST['explore_url'] ?? '')),
        'enabled' => isset($_POST['instagram_enabled']),
    ];

    if (!adminUrlIsSafe($formValues['profile_url'])) {
        $errors[] = 'Enter the full Instagram profile URL beginning with http:// or https://.';
    }

    if (!adminUrlIsSafe($formValues['explore_url'])) {
        $errors[] = 'Enter the full Instagram Explore URL beginning with http:// or https://.';
    }

    if ($errors === []) {
        try {
            $conn = db();
            $save = $conn->prepare(
                'INSERT INTO site_settings (setting_key, setting_value)
                 VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );

            $values = [
                'instagram_profile_url' => $formValues['profile_url'],
                'instagram_explore_url' => $formValues['explore_url'],
                'instagram_enabled' => $formValues['enabled'] ? '1' : '0',
            ];

            foreach ($values as $key => $value) {
                $save->bind_param('ss', $key, $value);
                $save->execute();
            }
            $save->close();

            adminFlash('success', 'Instagram settings were saved. The public website now uses these values.');
            adminRedirect('instagram.php');
        } catch (Throwable $error) {
            $dbError = 'The Instagram settings could not be saved. Import database_schema.sql to create the site_settings table, then try again.';
            error_log('Admin Instagram save error: ' . $error->getMessage());
        }
    }
}

try {
    $conn = db();
    $statsRow = $conn->query(
        "SELECT
            COUNT(*) AS total,
            SUM(created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS week,
            SUM(created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS month,
            MAX(created_at) AS last_click
         FROM user_activity
         WHERE activity_type = 'instagram_click'"
    )->fetch_assoc();

    if (is_array($statsRow)) {
        $stats['total'] = (int) ($statsRow['total'] ?? 0);
        $stats['week'] = (int) ($statsRow['week'] ?? 0);
        $stats['month'] = (int) ($statsRow['month'] ?? 0);
        $stats['last_click'] = $statsRow['last_click'] ?? null;
    }
} catch (Throwable $error) {
    if ($dbError === '') {
        $dbError = 'Instagram analytics could not be loaded from the database.';
    }
    error_log('Admin Instagram stats error: ' . $error->getMessage());
}

require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Instagram</h1>
        <p>Control the Instagram profile and Explore links used across the public website, and enable or pause the Instagram Explore section.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="../instagram.php" target="_blank" rel="noopener">View public page</a>
        <a class="btn btn-secondary" href="activities.php?type=instagram_click">Instagram activity</a>
    </div>
</div>

<?php if ($dbError !== ''): ?>
    <div class="admin-flash admin-flash-error" role="alert"><span><?= adminEscape($dbError) ?></span></div>
<?php endif; ?>

<section class="settings-summary" aria-label="Instagram summary">
    <div class="summary-tile"><span>All Instagram clicks</span><strong><?= adminFormatNumber($stats['total']) ?></strong></div>
    <div class="summary-tile"><span>Last 7 days</span><strong><?= adminFormatNumber($stats['week']) ?></strong></div>
    <div class="summary-tile"><span>Last 30 days</span><strong><?= adminFormatNumber($stats['month']) ?></strong></div>
    <div class="summary-tile"><span>Most recent click</span><strong><?= adminEscape($stats['last_click'] ? adminDateTime($stats['last_click']) : 'No clicks yet') ?></strong></div>
</section>

<article class="panel form-panel">
    <div class="panel-head">
        <div>
            <h2>Instagram section settings</h2>
            <p>These values are stored in the <code>site_settings</code> table and read by the public website.</p>
        </div>
        <span class="badge <?= $formValues['enabled'] ? 'badge-success' : 'badge-neutral' ?>">
            <?= $formValues['enabled'] ? 'Section enabled' : 'Section disabled' ?>
        </span>
    </div>

    <?php if ($errors !== []): ?>
        <ul class="form-error-list">
            <?php foreach ($errors as $message): ?>
                <li><?= adminEscape($message) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="instagram.php">
        <?= adminCsrfField() ?>

        <div class="form-grid">
            <div class="form-field">
                <label for="instagramProfile">Instagram profile URL</label>
                <input class="input" type="url" id="instagramProfile" name="profile_url" value="<?= adminEscape($formValues['profile_url']) ?>" maxlength="500" placeholder="https://www.instagram.com/yourprofile" required>
                <span class="form-hint">Used as the default destination for Instagram links.</span>
            </div>

            <div class="form-field">
                <label for="instagramExplore">Explore link</label>
                <input class="input" type="url" id="instagramExplore" name="explore_url" value="<?= adminEscape($formValues['explore_url']) ?>" maxlength="500" placeholder="https://www.instagram.com/explore/" required>
                <span class="form-hint">Opened by the “Explore on Instagram” buttons on the public page.</span>
            </div>

            <div class="form-field is-full">
                <div class="checkbox-row">
                    <label class="switch">
                        <input type="checkbox" id="instagramEnabled" name="instagram_enabled" value="1" <?= $formValues['enabled'] ? 'checked' : '' ?>>
                        <span class="switch-track" aria-hidden="true"></span>
                    </label>
                    <label for="instagramEnabled">
                        Show the Instagram Explore section
                        <small>When disabled, the Instagram card, footer link, and public page content are hidden from members.</small>
                    </label>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Save settings</button>
            <a class="btn btn-secondary" href="instagram.php">Reset</a>
        </div>
    </form>
</article>

<article class="panel">
    <div class="panel-head">
        <div>
            <h2>Link preview</h2>
            <p>Check the destinations that visitors will open.</p>
        </div>
    </div>
    <div class="settings-summary" style="margin-bottom:0">
        <div class="summary-tile">
            <span>Profile</span>
            <strong><a href="<?= adminEscape($formValues['profile_url']) ?>" target="_blank" rel="noopener noreferrer"><?= adminEscape(adminTruncate($formValues['profile_url'], 52)) ?></a></strong>
        </div>
        <div class="summary-tile">
            <span>Explore</span>
            <strong><a href="<?= adminEscape($formValues['explore_url']) ?>" target="_blank" rel="noopener noreferrer"><?= adminEscape(adminTruncate($formValues['explore_url'], 52)) ?></a></strong>
        </div>
    </div>
</article>

<?php require __DIR__ . '/includes/footer.php'; ?>
