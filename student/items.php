<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $itemId = filter_var($_POST['item_id'] ?? '', FILTER_VALIDATE_INT);
    if (!$itemId || $itemId < 1) {
        flash('danger', 'The selected report could not be found.');
        redirect('student/items.php');
    }
    $owned = $pdo->prepare('SELECT image FROM items WHERE id = ? AND user_id = ?');
    $owned->execute([$itemId, $user['id']]);
    $item = $owned->fetch();
    if (!$item) {
        http_response_code(403);
        exit('You cannot modify this report.');
    }
    $delete = $pdo->prepare('DELETE FROM items WHERE id = ? AND user_id = ?');
    $delete->execute([$itemId, $user['id']]);
    remove_item_image($item['image']);
    flash('success', 'Your report was deleted.');
    redirect('student/items.php');
}

$query = $pdo->prepare(
    'SELECT i.*, c.category_name FROM items i JOIN categories c ON c.id = i.category_id
     WHERE i.user_id = ? ORDER BY i.created_at DESC'
);
$query->execute([$user['id']]);
$items = $query->fetchAll();

page_header('My reports');
?>
<div class="d-flex justify-content-between align-items-center gap-3 mb-4">
    <div><div class="eyebrow">Student portal</div><h1 class="section-heading mb-0">My reports</h1></div>
    <a class="btn btn-primary" href="<?= e(url('student/item-form.php')) ?>">＋ New report</a>
</div>
<?php if (!$items): ?>
    <div class="empty-state">You have not reported any items yet. <a href="<?= e(url('student/item-form.php')) ?>">Create your first report</a>.</div>
<?php else: ?>
    <div class="panel table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Item</th><th>Type</th><th>Category</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><strong><?= e($item['title']) ?></strong><div class="small text-secondary"><?= e($item['location']) ?></div></td>
                    <td class="text-capitalize"><?= e($item['item_type']) ?></td>
                    <td><?= e($item['category_name']) ?></td>
                    <td><?= e($item['item_date']) ?></td>
                    <td><span class="badge text-bg-<?= ['approved' => 'success', 'rejected' => 'danger', 'resolved' => 'secondary', 'pending' => 'warning'][$item['status']] ?> status-pill"><?= e($item['status']) ?></span></td>
                    <td>
                        <div class="d-flex gap-2">
                            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('student/item-form.php?id=' . (int) $item['id'])) ?>">Edit</a>
                            <form method="post" data-confirm="Delete this report permanently?">
                                <?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php page_footer(); ?>
