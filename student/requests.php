<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$user = require_login();

$query = $pdo->prepare(
    'SELECT r.*, i.title, i.item_type, i.location, i.status AS item_status, owner.name AS owner_name
     FROM recovery_requests r JOIN items i ON i.id = r.item_id JOIN users owner ON owner.id = i.user_id
     WHERE r.requester_id = ? ORDER BY r.created_at DESC'
);
$query->execute([$user['id']]);
$requests = $query->fetchAll();
page_header('My recovery requests');
?>
<div class="mb-4"><div class="eyebrow">Student portal</div><h1 class="section-heading">My recovery requests</h1><p class="text-secondary mb-0">Track the status of requests you have sent to item reporters.</p></div>
<?php if (!$requests): ?>
    <div class="empty-state">You have not requested an item yet. Browse <a href="<?= e(url()) ?>">approved campus listings</a> to get started.</div>
<?php else: ?>
    <div class="panel table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Item</th><th>Reporter</th><th>Your message</th><th>Submitted</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($requests as $request): ?><tr>
                <td><?php if ($request['item_status'] === 'approved'): ?><a href="<?= e(url('item.php?id=' . (int) $request['item_id'])) ?>"><?= e($request['title']) ?></a><?php else: ?><strong><?= e($request['title']) ?></strong><?php endif; ?><div class="small text-secondary text-capitalize"><?= e($request['item_type']) ?> &middot; <?= e($request['location']) ?></div></td>
                <td><?= e($request['owner_name']) ?></td><td><?= e(excerpt($request['message'], 100)) ?></td>
                <td><?= e($request['created_at']) ?></td>
                <td><span class="badge text-bg-<?= ['approved' => 'success', 'rejected' => 'danger', 'pending' => 'warning'][$request['status']] ?> status-pill"><?= e($request['status']) ?></span></td>
            </tr><?php endforeach; ?></tbody>
        </table>
    </div>
<?php endif; ?>
<?php page_footer(); ?>
