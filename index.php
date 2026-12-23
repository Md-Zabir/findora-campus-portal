<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$search = trim((string) ($_GET['q'] ?? ''));
$categoryId = filter_var($_GET['category'] ?? '', FILTER_VALIDATE_INT);
$type = (string) ($_GET['type'] ?? '');
$conditions = ["i.status = 'approved'"];
$params = [];
if ($search !== '') {
    $conditions[] = '(i.title LIKE ? OR i.description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($categoryId && $categoryId > 0) {
    $conditions[] = 'i.category_id = ?';
    $params[] = $categoryId;
}
if (in_array($type, ['lost', 'found'], true)) {
    $conditions[] = 'i.item_type = ?';
    $params[] = $type;
}
$itemsQuery = $pdo->prepare(
    'SELECT i.*, c.category_name, u.name AS reporter
     FROM items i JOIN categories c ON c.id = i.category_id JOIN users u ON u.id = i.user_id
     WHERE ' . implode(' AND ', $conditions) . ' ORDER BY i.created_at DESC'
);
$itemsQuery->execute($params);
$items = $itemsQuery->fetchAll();
$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name')->fetchAll();

page_header('Find campus belongings');
?>
<section class="hero mb-5">
    <div class="hero-copy">
        <div class="hero-kicker mb-3"><span class="hero-sparkle">✦</span> The campus lost &amp; found hub</div>
        <h1 class="display-5 fw-bold mb-3">Lost something?<br>Find your way back to it.</h1>
        <p class="fs-5 mb-4">Findora brings your campus community together to report, discover and reunite with the things that matter.</p>
        <?php if (!current_user()): ?>
            <a class="btn btn-light btn-lg text-primary fw-semibold me-2 mb-2" href="<?= e(url('register.php')) ?>">Join the community</a>
            <a class="btn btn-outline-light btn-lg mb-2" href="<?= e(url('login.php')) ?>">Student sign in <span aria-hidden="true">&rarr;</span></a>
        <?php elseif (current_user()['role'] === 'student'): ?>
            <a class="btn btn-light btn-lg text-primary fw-semibold" href="<?= e(url('student/item-form.php')) ?>">Report an item</a>
        <?php endif; ?>
        <div class="hero-points mt-4">
            <span><i>01</i> Report it</span><span><i>02</i> Find a match</span><span><i>03</i> Reunite</span>
        </div>
    </div>
    <img class="hero-art" src="<?= e(url('assets/images/campus-hero.svg')) ?>" alt="A student and campus belongings illustration">
</section>

<section aria-labelledby="browse-title">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-3">
        <div><div class="eyebrow">Campus listings</div><h2 class="section-heading mb-0" id="browse-title">Browse lost &amp; found</h2></div>
        <span class="text-secondary"><?= count($items) ?> approved <?= count($items) === 1 ? 'listing' : 'listings' ?></span>
    </div>
    <form class="panel mb-4" method="get" action="<?= e(url()) ?>">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label" for="q">Search items</label>
                <input class="form-control" id="q" name="q" value="<?= e($search) ?>" placeholder="Try “blue bottle”">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="category">Category</label>
                <select class="form-select" id="category" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $categoryId == $category['id'] ? 'selected' : '' ?>><?= e($category['category_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="type">Listing type</label>
                <select class="form-select" id="type" name="type">
                    <option value="">Lost &amp; found</option>
                    <option value="lost" <?= $type === 'lost' ? 'selected' : '' ?>>Lost</option>
                    <option value="found" <?= $type === 'found' ? 'selected' : '' ?>>Found</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-grid"><button class="btn btn-primary" type="submit">Search</button></div>
        </div>
    </form>

    <?php if (!$items): ?>
        <div class="empty-state">No approved listings match your search. Try another filter or check back later.</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($items as $item): ?>
                <div class="col-12 col-sm-6 col-lg-4">
                    <article class="item-card">
                        <?php $imageUrl = item_image_url($item['image']); ?>
                        <?php if ($imageUrl): ?>
                            <img src="<?= e($imageUrl) ?>" alt="<?= e($item['title']) ?>">
                        <?php else: ?>
                            <div class="image-placeholder" aria-hidden="true"><?= $item['item_type'] === 'lost' ? '⌕' : '✓' ?></div>
                        <?php endif; ?>
                        <div class="item-card-body">
                            <div class="d-flex justify-content-between gap-2 mb-2">
                                <span class="badge text-bg-<?= $item['item_type'] === 'lost' ? 'warning' : 'success' ?> status-pill"><?= e($item['item_type']) ?></span>
                                <span class="item-meta"><?= e($item['category_name']) ?></span>
                            </div>
                            <h3 class="h5 fw-bold"><?= e($item['title']) ?></h3>
                            <p class="item-meta mb-2"><?= e(excerpt($item['description'], 115)) ?></p>
                            <p class="item-meta mb-3"><?= e($item['location']) ?> &middot; <?= e($item['item_date']) ?></p>
                            <a class="btn btn-outline-primary btn-sm" href="<?= e(url('item.php?id=' . (int) $item['id'])) ?>">View details</a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php page_footer(); ?>
