<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $categoryId = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);
    if ($action === 'save') {
        $name = trim((string) ($_POST['category_name'] ?? ''));
        if (strlen($name) < 2 || strlen($name) > 80) {
            flash('danger', 'Category names must contain between 2 and 80 characters.');
        } else {
            $exists = $pdo->prepare('SELECT id FROM categories WHERE category_name = ? AND id <> ?');
            $exists->execute([$name, $categoryId ?: 0]);
            if ($exists->fetch()) {
                flash('warning', 'That category already exists.');
            } elseif ($categoryId && $categoryId > 0) {
                $save = $pdo->prepare('UPDATE categories SET category_name = ? WHERE id = ?');
                $save->execute([$name, $categoryId]);
                flash('success', 'Category updated.');
            } else {
                $save = $pdo->prepare('INSERT INTO categories (category_name) VALUES (?)');
                $save->execute([$name]);
                flash('success', 'Category added.');
            }
        }
    } elseif ($action === 'delete' && $categoryId && $categoryId > 0) {
        $used = $pdo->prepare('SELECT COUNT(*) FROM items WHERE category_id = ?');
        $used->execute([$categoryId]);
        if ((int) $used->fetchColumn() > 0) {
            flash('warning', 'This category is used by existing reports and cannot be removed.');
        } else {
            $delete = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $delete->execute([$categoryId]);
            flash($delete->rowCount() ? 'success' : 'warning', $delete->rowCount() ? 'Category removed.' : 'Category not found.');
        }
    } else {
        flash('danger', 'The requested category action is invalid.');
    }
    redirect('admin/categories.php');
}

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editCategory = null;
if ($editId) {
    $find = $pdo->prepare('SELECT id, category_name FROM categories WHERE id = ?');
    $find->execute([$editId]);
    $editCategory = $find->fetch();
}
$categories = $pdo->query(
    'SELECT c.id, c.category_name, c.created_at, COUNT(i.id) AS report_count
     FROM categories c LEFT JOIN items i ON i.category_id = c.id GROUP BY c.id ORDER BY c.category_name'
)->fetchAll();
page_header('Manage categories');
?>
<div class="mb-4"><div class="eyebrow">Administration</div><h1 class="section-heading">Item categories</h1><p class="text-secondary mb-0">Add, rename or remove categories used in student reports.</p></div>
<div class="row g-4">
    <div class="col-12 col-lg-4">
        <form class="form-card" method="post">
            <h2 class="h5 fw-bold"><?= $editCategory ? 'Rename category' : 'Add a category' ?></h2>
            <?= csrf_field() ?><input type="hidden" name="action" value="save">
            <?php if ($editCategory): ?><input type="hidden" name="category_id" value="<?= (int) $editCategory['id'] ?>"><?php endif; ?>
            <label class="form-label" for="category_name">Category name</label>
            <input class="form-control mb-3" id="category_name" name="category_name" maxlength="80" value="<?= e($editCategory['category_name'] ?? '') ?>" required>
            <button class="btn btn-primary" type="submit"><?= $editCategory ? 'Save changes' : 'Add category' ?></button>
            <?php if ($editCategory): ?><a class="btn btn-outline-secondary" href="<?= e(url('admin/categories.php')) ?>">Cancel</a><?php endif; ?>
        </form>
    </div>
    <div class="col-12 col-lg-8">
        <?php if (!$categories): ?><div class="empty-state">No categories have been created.</div><?php else: ?>
        <div class="panel table-responsive"><table class="table table-hover mb-0">
            <thead><tr><th>Category</th><th>Reports</th><th>Created</th><th>Actions</th></tr></thead>
            <tbody><?php foreach ($categories as $category): ?><tr>
                <td><?= e($category['category_name']) ?></td><td><?= (int) $category['report_count'] ?></td><td><?= e($category['created_at']) ?></td>
                <td><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/categories.php?edit=' . (int) $category['id'])) ?>">Rename</a>
                    <form method="post" data-confirm="Remove this category? Categories used by reports cannot be deleted."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="category_id" value="<?= (int) $category['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Remove</button></form>
                </div></td>
            </tr><?php endforeach; ?></tbody>
        </table></div><?php endif; ?>
    </div>
</div>
<?php page_footer(); ?>
