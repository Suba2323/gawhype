<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../config/content_catalog.php';

[$pageTitle, , $categories] = catalogDefinition($catalogSection);
$activeNav = $catalogSection;
$adminUrl = $catalogSection . '.php';
$categoryFilter = catalogInput($_GET['category'] ?? '');
$categoryFilter = isset($categories[$categoryFilter]) ? $categoryFilter : '';
$filterParams = $categoryFilter === '' ? [] : ['category' => $categoryFilter];
$adminLink = static function (array $params = []) use ($adminUrl, $filterParams): string {
    $params += $filterParams;
    return $adminUrl . ($params === [] ? '' : '?' . http_build_query($params));
};
$listUrl = $adminLink();
if ($catalogSection === 'publications' && in_array($categoryFilter, ['articles', 'reports', 'surveys'], true)) {
    $activeNav = $categoryFilter;
}
if ($categoryFilter !== '') {
    $pageTitle = $categories[$categoryFilter][0] . ' Management';
}
$action = catalogInput((adminIsPost() ? $_POST : $_GET)['action'] ?? '');
$showForm = in_array($action, ['add', 'edit', 'save'], true);
$errors = [];
$dbError = '';
$rows = [];
$page = 1;
$totalPages = 1;
$form = [
    'id' => 0,
    'category' => $categoryFilter,
    'title' => '',
    'summary' => '',
    'body' => '',
    'source_url' => '',
    'status' => 'draft',
    'publication_date' => '',
];

if (adminIsPost()) {
    adminVerifyCsrf();
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($id === false || ($action === 'delete' && $id === 0) || !in_array($action, ['save', 'delete'], true)) {
        adminFlash('error', 'The requested entry or action was invalid.');
        adminRedirect($listUrl);
    }

    $form['id'] = $id;
    if ($action === 'save') {
        foreach (['category', 'title', 'summary', 'body', 'source_url', 'status', 'publication_date'] as $field) {
            $form[$field] = catalogInput($_POST[$field] ?? '');
        }
        if (!isset($categories[$form['category']])) {
            $errors[] = 'Choose a category for this section.';
        }
        if (!preg_match('/\A.{1,160}\z/su', $form['title'])) {
            $errors[] = 'Enter a title of 1 to 160 characters.';
        }
        if (!preg_match('/\A.{0,500}\z/su', $form['summary'])) {
            $errors[] = 'The summary must be 500 characters or fewer.';
        }
        if (!preg_match('/\A.{0,12000}\z/su', $form['body'])) {
            $errors[] = 'The content must be 12,000 characters or fewer.';
        }
        if ($form['source_url'] !== '' && (
            !adminUrlIsSafe($form['source_url']) || !filter_var($form['source_url'], FILTER_VALIDATE_URL)
        )) {
            $errors[] = 'Enter a valid source URL of up to 500 characters beginning with http:// or https://.';
        }
        if ($form['body'] === '' && $form['source_url'] === '') {
            $errors[] = 'Add content or a source URL.';
        }
        if (!in_array($form['status'], ['draft', 'published'], true)) {
            $errors[] = 'Choose a publishing status.';
        }
        $publicationDate = adminValidDate($form['publication_date']);
        if ($form['publication_date'] !== '' && ($publicationDate === null || $publicationDate < '1000-01-01')) {
            $errors[] = 'Enter a valid publication date.';
        }
    }

    if ($errors === []) {
        try {
            if ($action === 'delete') {
                $statement = db()->prepare('DELETE FROM catalog_entries WHERE section = ? AND id = ?');
                $statement->execute([$catalogSection, $id]);
                $removed = $statement->affected_rows > 0;
                $statement->close();
                adminFlash($removed ? 'success' : 'error', $removed ? 'The entry was deleted.' : 'That entry could not be found.');
            } else {
                $values = [$form['category'], $form['title'], $form['summary'], $form['body'], $form['source_url'], $form['status'], $publicationDate, $catalogSection];
                if ($id > 0) {
                    $statement = db()->prepare(
                        'UPDATE catalog_entries SET category = ?, title = ?, summary = ?, body = ?, source_url = ?, status = ?, publication_date = ?
                         WHERE section = ? AND id = ?'
                    );
                    $statement->execute([...$values, $id]);
                    $changed = $statement->affected_rows > 0;
                    $statement->close();
                    if (!$changed) {
                        $statement = db()->prepare('SELECT id FROM catalog_entries WHERE section = ? AND id = ?');
                        $statement->execute([$catalogSection, $id]);
                        $exists = (bool) $statement->get_result()->fetch_assoc();
                        $statement->close();
                        if (!$exists) {
                            adminFlash('error', 'That entry could not be found.');
                            adminRedirect($listUrl);
                        }
                    }
                } else {
                    $statement = db()->prepare(
                        'INSERT INTO catalog_entries (category, title, summary, body, source_url, status, publication_date, section)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $statement->execute($values);
                    $statement->close();
                }
                adminFlash('success', $id > 0 ? 'The entry was updated.' : 'The entry was added.');
            }
            adminRedirect($listUrl);
        } catch (Throwable $error) {
            $dbError = 'The change could not be saved. Check the database and try again.';
            error_log('Admin catalog change failed: ' . $error->getMessage());
        }
    }
} elseif ($action === 'edit') {
    try {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id) {
            $statement = db()->prepare(
                'SELECT id, category, title, summary, body, source_url, status, publication_date
                 FROM catalog_entries WHERE section = ? AND id = ?'
            );
            $statement->execute([$catalogSection, $id]);
            $entry = $statement->get_result()->fetch_assoc();
            $statement->close();
        }
        if (empty($entry)) {
            adminFlash('error', 'That entry could not be found.');
            adminRedirect($listUrl);
        }
        $form = $entry;
    } catch (Throwable $error) {
        $dbError = 'The entry could not be loaded. Check the database and try again.';
        $showForm = false;
        error_log('Admin catalog edit failed: ' . $error->getMessage());
    }
}

if (!$showForm && $dbError === '') {
    try {
        $where = 'WHERE section = ?';
        $values = [$catalogSection];
        if ($categoryFilter !== '') {
            $where .= ' AND category = ?';
            $values[] = $categoryFilter;
        }
        $statement = db()->prepare("SELECT COUNT(*) FROM catalog_entries $where");
        $statement->execute($values);
        $count = (int) $statement->get_result()->fetch_row()[0];
        $statement->close();
        $totalPages = max(1, (int) ceil($count / ADMIN_PER_PAGE));
        $page = min(adminPageNumber(), $totalPages);
        $statement = db()->prepare(
            "SELECT id, title, category, status, publication_date, updated_at FROM catalog_entries
             $where ORDER BY id DESC LIMIT ? OFFSET ?"
        );
        $statement->execute([...$values, ADMIN_PER_PAGE, ($page - 1) * ADMIN_PER_PAGE]);
        $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        $statement->close();
    } catch (Throwable $error) {
        $dbError = 'Entries could not be loaded. Check that the catalog database migration has been applied.';
        error_log('Admin catalog list failed: ' . $error->getMessage());
    }
}

require __DIR__ . '/header.php';
?>
<div class="page-head">
    <div><h1><?= adminEscape($pageTitle) ?></h1></div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="../<?= adminEscape($listUrl) ?>">View public page</a>
        <?php if (!$showForm): ?>
            <a class="btn btn-primary" href="<?= adminEscape($adminLink(['action' => 'add'])) ?>">Add entry</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($dbError !== ''): ?>
    <div class="admin-flash admin-flash-error" role="alert"><?= adminEscape($dbError) ?></div>
<?php endif; ?>

<?php if ($showForm): ?>
    <article class="panel form-panel">
        <div class="panel-head">
            <div><h2><?= $form['id'] ? 'Edit entry' : 'Add entry' ?></h2></div>
            <a class="panel-link" href="<?= adminEscape($listUrl) ?>">Back to entries</a>
        </div>

        <?php if ($errors !== []): ?>
            <div class="admin-flash admin-flash-error" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= adminEscape($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= adminEscape($listUrl) ?>">
            <?= adminCsrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <div class="form-grid">
                <div class="form-field is-full">
                    <label for="entry-title">Title</label>
                    <input class="input" id="entry-title" name="title" value="<?= adminEscape($form['title']) ?>" maxlength="160" required>
                </div>
                <div class="form-field">
                    <label for="entry-category">Category</label>
                    <select class="select" id="entry-category" name="category" required>
                        <option value="">Choose a category</option>
                        <?php foreach ($categories as $slug => [$label]): ?>
                            <option value="<?= adminEscape($slug) ?>" <?= $form['category'] === $slug ? 'selected' : '' ?>><?= adminEscape($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="entry-status">Publishing status</label>
                    <select class="select" id="entry-status" name="status">
                        <option value="draft" <?= $form['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="published" <?= $form['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                    </select>
                </div>
                <div class="form-field is-full">
                    <label for="entry-summary">Description <span class="form-hint">(optional)</span></label>
                    <textarea class="textarea" id="entry-summary" name="summary" maxlength="500" rows="3"><?= adminEscape($form['summary']) ?></textarea>
                </div>
                <div class="form-field">
                    <label for="entry-date">Publication date <span class="form-hint">(optional)</span></label>
                    <input class="input" type="date" id="entry-date" name="publication_date" value="<?= adminEscape($form['publication_date']) ?>" min="1000-01-01" max="9999-12-31">
                </div>
                <div class="form-field is-full">
                    <label for="entry-body">Content</label>
                    <textarea class="textarea" id="entry-body" name="body" maxlength="12000" rows="8" aria-describedby="entry-content-hint"><?= adminEscape($form['body']) ?></textarea>
                    <span class="form-hint" id="entry-content-hint">Add plain text, a source URL, or both.</span>
                </div>
                <div class="form-field is-full">
                    <label for="entry-source">Source URL</label>
                    <input class="input" type="url" id="entry-source" name="source_url" value="<?= adminEscape($form['source_url']) ?>" maxlength="500" aria-describedby="entry-content-hint">
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit"><?= $form['id'] ? 'Save changes' : 'Add entry' ?></button>
                <a class="btn btn-secondary" href="<?= adminEscape($listUrl) ?>">Cancel</a>
            </div>
        </form>
    </article>
<?php elseif ($dbError === ''): ?>
    <form class="filter-panel filter-bar user-search" method="get" action="<?= $adminUrl ?>">
        <div class="filter-field">
            <label for="admin-catalog-category">Category</label>
            <select class="select" id="admin-catalog-category" name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $slug => [$label]): ?>
                    <option value="<?= adminEscape($slug) ?>" <?= $categoryFilter === $slug ? 'selected' : '' ?>><?= adminEscape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions"><button class="btn btn-primary" type="submit">Filter</button></div>
    </form>
    <article class="panel">
        <div class="panel-head">
            <div><h2>Entries</h2></div>
        </div>
        <?php if ($rows === []): ?>
            <div class="empty-state"><strong>No entries yet</strong></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Title</th>
                            <th scope="col">Category</th>
                            <th scope="col">Status</th>
                            <th scope="col">Publication date</th>
                            <th scope="col">Last updated</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><?= adminEscape($row['title']) ?></td>
                                <td><?= adminEscape($categories[$row['category']][0] ?? $row['category']) ?></td>
                                <td><span class="badge <?= $row['status'] === 'published' ? 'badge-success' : 'badge-neutral' ?>"><?= adminEscape(ucfirst($row['status'])) ?></span></td>
                                <td class="cell-nowrap"><?= adminEscape(adminDate($row['publication_date'])) ?></td>
                                <td class="cell-nowrap"><?= adminEscape(adminDate($row['updated_at'])) ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a class="btn btn-secondary btn-sm" href="<?= adminEscape($adminLink(['action' => 'edit', 'id' => $row['id']])) ?>">Edit</a>
                                        <form method="post" action="<?= adminEscape($listUrl) ?>" data-confirm="Delete this entry permanently?">
                                            <?= adminCsrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= adminPagination($page, $totalPages, $filterParams) ?>
        <?php endif; ?>
    </article>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
