<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $itemId = filter_var($_POST['item_id'] ?? '', FILTER_VALIDATE_INT);
    $action = (string) ($_POST['action'] ?? '');
    if (!$itemId || $itemId < 1 || !in_array($action, ['approve', 'reject', 'resolve', 'delete'], true)) {
        flash('danger', 'The requested report action is invalid.');
        redirect('admin/items.php');
    }
    $find = $pdo->prepare('SELECT id, user_id, title, image FROM items WHERE id = ?');
    $find->execute([$itemId]);
    $item = $find->fetch();
    if (!$item) {
        flash('warning', 'That report no longer exists.');
        redirect('admin/items.php');
    }
    if ($action === 'delete') {
        $delete = $pdo->prepare('DELETE FROM items WHERE id = ?');
        $delete->execute([$itemId]);
        remove_item_image($item['image']);
        notify($pdo, (int) $item['user_id'], 'Your report "' . $item['title'] . '" was removed by an administrator.');
        flash('success', 'The report was removed.');
    } else {
        $status = ['approve' => 'approved', 'reject' => 'rejected', 'resolve' => 'resolved'][$action];
        $update = $pdo->prepare('UPDATE items SET status = ? WHERE id = ?');
        $update->execute([$status, $itemId]);
        notify($pdo, (int) $item['user_id'], 'Your report "' . $item['title'] . '" was ' . $status . '.');
        flash('success', 'Report status changed to ' . $status . '.');
    }
    redirect('admin/items.php');
}

$statusFilter = (string) ($_GET['status'] ?? '');
$allowedStatuses = ['pending', 'approved', 'rejected', 'resolved'];
$where = '';
$params = [];
if (in_array($statusFilter, $allowedStatuses, true)) {
    $where = 'WHERE i.status = ?';
    $params[] = $statusFilter;
}
$query = $pdo->prepare(
    'SELECT i.*, u.name AS reporter, c.category_name
     FROM items i JOIN users u ON u.id = i.user_id JOIN categories c ON c.id = i.category_id '
     . $where . ' ORDER BY i.created_at DESC'
);
$query->execute($params);
$items = $query->fetchAll();
page_header('Manage reports');
?>
<div class="d-flex flex-column flex-sm-row justify-content-between gap-3 mb-4">
    <div><div class="eyebrow">Administration</div><h1 class="section-heading mb-0">Lost &amp; found reports</h1></div>
    <form method="get" class="d-flex gap-2 align-items-center"><label class="visually-hidden" for="status">Filter by status</label><select class="form-select" name="status" id="status"><option value="">All statuses</option><?php foreach ($allowedStatuses as $status): ?><option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option><?php endforeach; ?></select><button class="btn btn-outline-primary" type="submit">Filter</button></form>
</div>
<?php if (!$items): ?>
    <div class="empty-state">No reports match this filter.</div>
<?php else: ?>
<div class="panel table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Report</th><th>Reporter</th><th>Type / category</th><th>Submitted</th><th>Status</th><th>Review actions</th></tr></thead>
    <tbody><?php foreach ($items as $item): ?><tr>
        <td><strong><?= e($item['title']) ?></strong><div class="small text-secondary"><?= e($item['location']) ?></div><div class="small"><?= e(excerpt($item['description'], 100)) ?></div></td>
        <td><?= e($item['reporter']) ?></td><td class="text-capitalize"><?= e($item['item_type']) ?><div class="small text-secondary"><?= e($item['category_name']) ?></div></td>
        <td><?= e($item['created_at']) ?></td>
        <td><span class="badge text-bg-<?= ['approved' => 'success', 'rejected' => 'danger', 'resolved' => 'secondary', 'pending' => 'warning'][$item['status']] ?> status-pill"><?= e($item['status']) ?></span></td>
        <td><div class="d-flex flex-wrap gap-1">
            <?php foreach (['approve' => 'Approve', 'reject' => 'Reject', 'resolve' => 'Resolve'] as $action => $label): ?>
                <?php if ($item['status'] !== ['approve' => 'approved', 'reject' => 'rejected', 'resolve' => 'resolved'][$action]): ?>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>"><input type="hidden" name="action" value="<?= e($action) ?>"><button class="btn btn-sm btn-outline-primary" type="submit"><?= e($label) ?></button></form>
                <?php endif; ?>
            <?php endforeach; ?>
            <form method="post" data-confirm="Remove this report and its recovery requests?"><?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger" type="submit">Remove</button></form>
        </div></td>
    </tr><?php endforeach; ?></tbody>
</table></div>
<?php endif; ?>
<?php page_footer(); ?>
