<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$stats = [
    'students' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
    'items' => (int) $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn(),
    'pending_items' => (int) $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'pending'")->fetchColumn(),
    'pending_requests' => (int) $pdo->query("SELECT COUNT(*) FROM recovery_requests WHERE status = 'pending'")->fetchColumn(),
];
$typeStats = $pdo->query("SELECT item_type, COUNT(*) AS total FROM items GROUP BY item_type")->fetchAll(PDO::FETCH_KEY_PAIR);
$latestItems = $pdo->query(
    'SELECT i.id, i.title, i.item_type, i.status, i.created_at, u.name AS reporter
     FROM items i JOIN users u ON u.id = i.user_id ORDER BY i.created_at DESC LIMIT 6'
)->fetchAll();

page_header('Administrator dashboard');
?>
<div class="mb-4"><div class="eyebrow">Administration</div><h1 class="section-heading">Dashboard</h1><p class="text-secondary mb-0">Review campus activity and keep listings helpful and up to date.</p></div>
<div class="row g-3 mb-4">
    <?php foreach ([
        ['Registered students', $stats['students']],
        ['All reports', $stats['items']],
        ['Reports awaiting review', $stats['pending_items']],
        ['Recovery requests to review', $stats['pending_requests']],
    ] as [$label, $value]): ?>
        <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-value"><?= $value ?></div><div class="stat-label"><?= e($label) ?></div></div></div>
    <?php endforeach; ?>
</div>
<div class="row g-4">
    <div class="col-12 col-lg-7">
        <section class="panel">
            <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0">Latest reports</h2><a href="<?= e(url('admin/items.php')) ?>">Manage reports</a></div>
            <div class="table-responsive"><table class="table table-hover mb-0">
                <thead><tr><th>Report</th><th>Student</th><th>Type</th><th>Status</th></tr></thead>
                <tbody><?php foreach ($latestItems as $item): ?><tr>
                    <td><a href="<?= e(url('admin/items.php')) ?>"><?= e($item['title']) ?></a><div class="small text-secondary"><?= e($item['created_at']) ?></div></td>
                    <td><?= e($item['reporter']) ?></td><td class="text-capitalize"><?= e($item['item_type']) ?></td>
                    <td><span class="badge text-bg-<?= ['approved' => 'success', 'rejected' => 'danger', 'resolved' => 'secondary', 'pending' => 'warning'][$item['status']] ?> status-pill"><?= e($item['status']) ?></span></td>
                </tr><?php endforeach; ?></tbody>
            </table></div>
        </section>
    </div>
    <div class="col-12 col-lg-5">
        <section class="panel h-100">
            <h2 class="h5 fw-bold mb-3">Activity at a glance</h2>
            <div class="d-flex justify-content-between border-bottom py-2"><span>Lost reports</span><strong><?= (int) ($typeStats['lost'] ?? 0) ?></strong></div>
            <div class="d-flex justify-content-between border-bottom py-2"><span>Found reports</span><strong><?= (int) ($typeStats['found'] ?? 0) ?></strong></div>
            <div class="d-flex justify-content-between border-bottom py-2"><span>Active categories</span><strong><?= (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn() ?></strong></div>
            <a class="btn btn-primary mt-3" href="<?= e(url('admin/requests.php')) ?>">Review recovery requests</a>
        </section>
    </div>
</div>
<?php page_footer(); ?>
