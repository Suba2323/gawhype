<?php

if (!isset($catalogSection)) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/content_catalog.php';
startAppSession();

[$sectionTitle, $sectionDescription, $categories] = catalogDefinition($catalogSection);
$sectionUrl = $catalogSection . '.php';
$url = static fn (array $params): string => catalogEscape($sectionUrl . '?' . http_build_query($params));
$category = catalogInput($_GET['category'] ?? '');
$search = catalogInput($_GET['q'] ?? '');
$search = preg_match('/\A.{0,160}/su', $search, $match) ? $match[0] : '';
$categoryInfo = $categories[$category] ?? null;
$itemRequested = array_key_exists('id', $_GET);
$itemId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) ?: 1;
$pageSize = 12;
$entries = [];
$entry = null;
$hasMore = false;
$loadError = false;
$notFound = ($category !== '' && $categoryInfo === null)
    || (isset($_GET['category']) && !is_string($_GET['category']))
    || ($itemRequested && !$itemId);

if (!$notFound) {
    try {
        require_once __DIR__ . '/database.php';
        $where = "section = ? AND status = 'published'";
        $params = [$catalogSection];
        if ($categoryInfo !== null) {
            $where .= ' AND category = ?';
            $params[] = $category;
        }

        if ($itemRequested) {
            $statement = db()->prepare("SELECT title, summary, body, source_url, category, publication_date
                FROM catalog_entries WHERE $where AND id = ?");
            $statement->execute([...$params, $itemId]);
            $entry = $statement->get_result()->fetch_assoc();
            $notFound = !$entry || !isset($categories[$entry['category']]);
            if (!$notFound) {
                $category = $entry['category'];
                $categoryInfo = $categories[$category];
            }
        } else {
            if ($search !== '') {
                $where .= ' AND (LOCATE(?, title) > 0 OR LOCATE(?, summary) > 0 OR LOCATE(?, body) > 0)';
                array_push($params, $search, $search, $search);
            }

            $statement = db()->prepare("SELECT id, title, summary, category, publication_date
                FROM catalog_entries WHERE $where ORDER BY id DESC LIMIT ? OFFSET ?");
            $statement->execute([...$params, $pageSize + 1, ($page - 1) * $pageSize]);
            $entries = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
            $hasMore = count($entries) > $pageSize;
            if ($hasMore) {
                array_pop($entries);
            }
        }
        $statement->close();
    } catch (Throwable $error) {
        error_log('Catalog page load failed: ' . $error->getMessage());
        $loadError = true;
        http_response_code(503);
    }
}

if ($notFound) {
    http_response_code(404);
    $entry = null;
}

$title = $notFound ? 'Page not found' : ($entry['title'] ?? $categoryInfo[0] ?? $sectionTitle);
$description = $notFound ? '' : ($entry['summary'] ?? $categoryInfo[3] ?? $sectionDescription);
$showCategories = !$notFound && !$itemRequested && $categoryInfo === null;
$showResults = !$notFound && !$itemRequested;
$pageParams = array_filter(['category' => $category, 'q' => $search], static fn (string $value): bool => $value !== '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= catalogEscape($title) ?> | GAWHYPE</title>
    <?php if ($description !== ''): ?>
        <meta name="description" content="<?= catalogEscape($description) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require __DIR__ . '/../header.php'; ?>

<main class="page-main catalog-main">
    <nav class="catalog-breadcrumb" aria-label="Breadcrumb">
        <ol>
            <li><a href="index.php">Home</a></li>
            <?php if ($categoryInfo || $itemRequested || $notFound): ?>
                <li><a href="<?= $sectionUrl ?>"><?= catalogEscape($sectionTitle) ?></a></li>
            <?php endif; ?>
            <?php if ($entry): ?>
                <li><a href="<?= $url(['category' => $category]) ?>"><?= catalogEscape($categoryInfo[0]) ?></a></li>
            <?php endif; ?>
            <li aria-current="page"><?= catalogEscape($title) ?></li>
        </ol>
    </nav>

    <section class="page-hero" aria-labelledby="catalog-title">
        <div class="page-hero-inner">
            <h1 id="catalog-title"><?= catalogEscape($title) ?></h1>
            <?php if (!empty($entry['publication_date'])): ?>
                <time class="catalog-date" datetime="<?= catalogEscape($entry['publication_date']) ?>"><?= catalogEscape(date('F j, Y', strtotime($entry['publication_date']))) ?></time>
            <?php endif; ?>
            <?php if ($description !== ''): ?>
                <p><?= catalogEscape($description) ?></p>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($notFound): ?>
        <p class="catalog-message">This page could not be found. <a href="<?= $sectionUrl ?>">Browse <?= catalogEscape($sectionTitle) ?></a>.</p>
    <?php elseif ($loadError && $itemRequested): ?>
        <p class="catalog-message">The entry is temporarily unavailable. Please try again later.</p>
    <?php elseif ($entry): ?>
        <?php
        require_once __DIR__ . '/site_settings.php';
        $sourceUrl = siteSafeUrl($entry['source_url']);
        ?>
        <article class="catalog-entry">
            <?php if ($entry['body'] !== ''): ?>
                <div class="catalog-entry-body"><?= catalogEscape($entry['body']) ?></div>
            <?php endif; ?>
            <?php if ($sourceUrl !== ''): ?>
                <a class="catalog-button" href="<?= catalogEscape($sourceUrl) ?>">Open source</a>
            <?php endif; ?>
        </article>
    <?php endif; ?>

    <?php if ($showCategories): ?>
        <section class="content-section" aria-labelledby="catalog-categories">
            <h2 id="catalog-categories">Browse by category</h2>
            <div class="card-grid catalog-grid">
                <?php foreach ($categories as $slug => [$label, $color, $icon, $summary]): ?>
                    <a class="card catalog-card" href="<?= $url(['category' => $slug]) ?>">
                        <span class="card-icon <?= catalogEscape($color) ?>" aria-hidden="true"><?= catalogEscape($icon) ?></span>
                        <h3><?= catalogEscape($label) ?></h3>
                        <p><?= catalogEscape($summary) ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($showResults): ?>
        <section class="content-section" aria-labelledby="catalog-results">
            <h2 id="catalog-results"><?= $categoryInfo ? 'Entries' : 'Find entries' ?></h2>
            <form class="catalog-filters" method="get" action="<?= $sectionUrl ?>" role="search" aria-label="Search <?= catalogEscape($sectionTitle) ?>">
                <label>
                    Search entries
                    <input type="search" name="q" value="<?= catalogEscape($search) ?>" maxlength="160">
                </label>
                <label>
                    Category
                    <select name="category">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $slug => [$label]): ?>
                            <option value="<?= catalogEscape($slug) ?>" <?= $slug === $category ? 'selected' : '' ?>><?= catalogEscape($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="catalog-button" type="submit">Search</button>
                <?php if ($pageParams !== []): ?>
                    <a class="catalog-reset" href="<?= $sectionUrl ?>">Clear filters</a>
                <?php endif; ?>
            </form>

            <?php if ($loadError): ?>
                <p class="catalog-message">Entries are temporarily unavailable. Please try again later.</p>
            <?php elseif ($entries === []): ?>
                <p class="catalog-message"><?= $search !== '' ? 'No entries match your search.' : ($page > 1 ? 'No entries on this page.' : 'No entries have been published here yet.') ?></p>
            <?php else: ?>
                <div class="card-grid catalog-grid">
                    <?php foreach ($entries as $result): ?>
                        <a class="card catalog-card" href="<?= $url(['category' => $result['category'], 'id' => $result['id']]) ?>">
                            <?php if ($categoryInfo === null): ?>
                                <span class="catalog-card-category"><?= catalogEscape($categories[$result['category']][0] ?? '') ?></span>
                            <?php endif; ?>
                            <h3><?= catalogEscape($result['title']) ?></h3>
                            <?php if ($result['publication_date'] !== null): ?>
                                <time class="catalog-date" datetime="<?= catalogEscape($result['publication_date']) ?>"><?= catalogEscape(date('F j, Y', strtotime($result['publication_date']))) ?></time>
                            <?php endif; ?>
                            <?php if ($result['summary'] !== ''): ?>
                                <p><?= catalogEscape($result['summary']) ?></p>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!$loadError && ($page > 1 || $hasMore)): ?>
                <nav class="catalog-pagination" aria-label="Entry pages">
                    <?php if ($page > 1): ?>
                        <a href="<?= $url($pageParams + ['page' => $page - 1]) ?>">Previous</a>
                    <?php endif; ?>
                    <span aria-current="page">Page <?= $page ?></span>
                    <?php if ($hasMore): ?>
                        <a href="<?= $url($pageParams + ['page' => $page + 1]) ?>">Next</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../footer.php'; ?>
</body>
</html>
