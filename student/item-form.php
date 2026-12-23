<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$user = require_login();

$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$item = null;
if ($itemId) {
    $owned = $pdo->prepare('SELECT * FROM items WHERE id = ? AND user_id = ?');
    $owned->execute([$itemId, $user['id']]);
    $item = $owned->fetch();
    if (!$item) {
        http_response_code(403);
        exit('You can only edit your own reports.');
    }
}
$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $categoryId = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);
    $type = (string) ($_POST['item_type'] ?? '');
    $location = trim((string) ($_POST['location'] ?? ''));
    $itemDate = (string) ($_POST['item_date'] ?? '');
    $validCategory = $pdo->prepare('SELECT id FROM categories WHERE id = ?');
    $validCategory->execute([$categoryId]);
    $valid = strlen($title) >= 3 && strlen($title) <= 150
        && strlen($description) >= 10 && strlen($description) <= 5000
        && $categoryId && $validCategory->fetch()
        && in_array($type, ['lost', 'found'], true)
        && strlen($location) >= 2 && strlen($location) <= 160
        && valid_date($itemDate);
    if (!$valid) {
        flash('danger', 'Check the form: enter an item name, valid category, description, campus location and date not in the future.');
        redirect($item ? 'student/item-form.php?id=' . (int) $item['id'] : 'student/item-form.php');
    }

    try {
        $image = save_item_image($_FILES['image'] ?? null, $item['image'] ?? null);
    } catch (RuntimeException $exception) {
        flash('danger', $exception->getMessage());
        redirect($item ? 'student/item-form.php?id=' . (int) $item['id'] : 'student/item-form.php');
    }
    if ($item) {
        $save = $pdo->prepare(
            "UPDATE items SET category_id = ?, title = ?, description = ?, item_type = ?, location = ?, item_date = ?, image = ?, status = 'pending'
             WHERE id = ? AND user_id = ?"
        );
        $save->execute([$categoryId, $title, $description, $type, $location, $itemDate, $image, $item['id'], $user['id']]);
        if ($image !== $item['image']) {
            remove_item_image($item['image']);
        }
        flash('success', 'Your report was updated and sent for administrator review.');
    } else {
        $save = $pdo->prepare(
            'INSERT INTO items (user_id, category_id, title, description, item_type, location, item_date, image)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $save->execute([$user['id'], $categoryId, $title, $description, $type, $location, $itemDate, $image]);
        flash('success', 'Your report was submitted and is awaiting administrator review.');
    }
    redirect('student/items.php');
}

$selectedType = $item['item_type'] ?? (in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : '');
page_header($item ? 'Edit report' : 'Report an item');
?>
<div class="auth-wrap" style="max-width:760px">
    <div class="form-card">
        <div class="eyebrow">Student portal</div>
        <h1 class="section-heading h2"><?= $item ? 'Edit your report' : 'Report a lost or found item' ?></h1>
        <p class="text-secondary">New reports and edits are reviewed before appearing in public listings.</p>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12 col-md-7"><label class="form-label" for="title">Item name</label><input class="form-control" id="title" name="title" maxlength="150" value="<?= e($item['title'] ?? '') ?>" required></div>
                <div class="col-12 col-md-5"><label class="form-label" for="item_type">Report type</label><select class="form-select" id="item_type" name="item_type" required><option value="">Choose one</option><option value="lost" <?= $selectedType === 'lost' ? 'selected' : '' ?>>Lost</option><option value="found" <?= $selectedType === 'found' ? 'selected' : '' ?>>Found</option></select></div>
                <div class="col-12 col-md-6"><label class="form-label" for="category_id">Category</label><select class="form-select" id="category_id" name="category_id" required><option value="">Choose a category</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) ($item['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['category_name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-12 col-md-6"><label class="form-label" for="item_date">Date lost/found</label><input class="form-control" id="item_date" name="item_date" type="date" max="<?= e(date('Y-m-d')) ?>" value="<?= e($item['item_date'] ?? date('Y-m-d')) ?>" required></div>
                <div class="col-12"><label class="form-label" for="location">Campus location</label><input class="form-control" id="location" name="location" maxlength="160" value="<?= e($item['location'] ?? '') ?>" placeholder="Building, room or nearby landmark" required></div>
                <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4" minlength="10" maxlength="5000" required><?= e($item['description'] ?? '') ?></textarea></div>
                <div class="col-12"><label class="form-label" for="image">Item photo (optional)</label><input class="form-control" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><div class="form-text">JPG, PNG or WebP; maximum 5 MB. <?= $item && $item['image'] ? 'Uploading a new image replaces the current one.' : '' ?></div></div>
                <div class="col-12 d-flex gap-2"><button class="btn btn-primary" type="submit"><?= $item ? 'Save changes' : 'Submit report' ?></button><a class="btn btn-outline-secondary" href="<?= e(url('student/items.php')) ?>">Cancel</a></div>
            </div>
        </form>
    </div>
</div>
<?php page_footer(); ?>
