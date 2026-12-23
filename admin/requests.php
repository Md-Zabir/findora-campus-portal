<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $requestId = filter_var($_POST['request_id'] ?? '', FILTER_VALIDATE_INT);
    $status = (string) ($_POST['status'] ?? '');
    if (!$requestId || $requestId < 1 || !in_array($status, ['approved', 'rejected'], true)) {
        flash('danger', 'The requested recovery action is invalid.');
        redirect('admin/requests.php');
    }
    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare(
            'SELECT r.id, r.item_id, r.requester_id, r.status, i.user_id AS owner_id, i.title
             FROM recovery_requests r JOIN items i ON i.id = r.item_id WHERE r.id = ? FOR UPDATE'
        );
        $find->execute([$requestId]);
        $request = $find->fetch();
        if (!$request || $request['status'] !== 'pending') {
            $pdo->rollBack();
            flash('warning', 'This request has already been reviewed or is no longer available.');
            redirect('admin/requests.php');
        }
        $update = $pdo->prepare('UPDATE recovery_requests SET status = ? WHERE id = ?');
        $update->execute([$status, $requestId]);
        if ($status === 'approved') {
            $pdo->prepare("UPDATE items SET status = 'resolved' WHERE id = ?")->execute([$request['item_id']]);
            $others = $pdo->prepare(
                "SELECT id, requester_id FROM recovery_requests WHERE item_id = ? AND id <> ? AND status = 'pending'"
            );
            $others->execute([$request['item_id'], $requestId]);
            foreach ($others->fetchAll() as $other) {
                $pdo->prepare("UPDATE recovery_requests SET status = 'rejected' WHERE id = ?")->execute([$other['id']]);
                notify($pdo, (int) $other['requester_id'], 'Another recovery request was approved for "' . $request['title'] . '".');
            }
        }
        notify($pdo, (int) $request['requester_id'], 'Your recovery request for "' . $request['title'] . '" was ' . $status . '.');
        notify($pdo, (int) $request['owner_id'], 'A recovery request for "' . $request['title'] . '" was ' . $status . '.');
        $pdo->commit();
        flash('success', 'Recovery request ' . $status . '.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
    redirect('admin/requests.php');
}

$statusFilter = (string) ($_GET['status'] ?? '');
$where = '';
$params = [];
if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
    $where = 'WHERE r.status = ?';
    $params[] = $statusFilter;
}
$query = $pdo->prepare(
    'SELECT r.*, i.title, i.item_type, owner.name AS owner_name, requester.name AS requester_name
     FROM recovery_requests r JOIN items i ON i.id = r.item_id
     JOIN users owner ON owner.id = i.user_id JOIN users requester ON requester.id = r.requester_id '
     . $where . ' ORDER BY r.created_at DESC'
);
$query->execute($params);
$requests = $query->fetchAll();
page_header('Review recovery requests');
?>
<div class="d-flex flex-column flex-sm-row justify-content-between gap-3 mb-4">
    <div><div class="eyebrow">Administration</div><h1 class="section-heading mb-0">Recovery requests</h1></div>
    <form method="get" class="d-flex gap-2 align-items-center"><label class="visually-hidden" for="status">Filter status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach (['pending', 'approved', 'rejected'] as $status): ?><option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option><?php endforeach; ?></select><button class="btn btn-outline-primary" type="submit">Filter</button></form>
</div>
<?php if (!$requests): ?>
    <div class="empty-state">No recovery requests match this filter.</div>
<?php else: ?>
<div class="panel table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Item / reporter</th><th>Requester</th><th>Message</th><th>Submitted</th><th>Status</th><th>Decision</th></tr></thead>
    <tbody><?php foreach ($requests as $request): ?><tr>
        <td><strong><?= e($request['title']) ?></strong><div class="small text-secondary"><?= e($request['owner_name']) ?> &middot; <?= e($request['item_type']) ?></div></td>
        <td><?= e($request['requester_name']) ?></td><td><?= e($request['message']) ?></td>
        <td><?= e($request['created_at']) ?></td>
        <td><span class="badge text-bg-<?= ['approved' => 'success', 'rejected' => 'danger', 'pending' => 'warning'][$request['status']] ?> status-pill"><?= e($request['status']) ?></span></td>
        <td><?php if ($request['status'] === 'pending'): ?><div class="d-flex gap-1">
            <?php foreach (['approved' => 'Approve', 'rejected' => 'Reject'] as $decision => $label): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>"><input type="hidden" name="status" value="<?= e($decision) ?>"><button class="btn btn-sm btn-outline-<?= $decision === 'approved' ? 'success' : 'danger' ?>" type="submit"><?= e($label) ?></button></form><?php endforeach; ?>
        </div><?php else: ?>—<?php endif; ?></td>
    </tr><?php endforeach; ?></tbody>
</table></div>
<?php endif; ?>
<?php page_footer(); ?>
