<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$user = require_login();

$statsQuery = $pdo->prepare(
    "SELECT COUNT(*) AS total,
        SUM(item_type = 'lost') AS lost,
        SUM(item_type = 'found') AS found,
        SUM(status = 'pending') AS pending
     FROM items WHERE user_id = ?"
);
$statsQuery->execute([$user['id']]);
$stats = $statsQuery->fetch();
$requestCount = $pdo->prepare('SELECT COUNT(*) FROM recovery_requests WHERE requester_id = ?');
$requestCount->execute([$user['id']]);
$notificationsQuery = $pdo->prepare('SELECT id, message, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$notificationsQuery->execute([$user['id']]);
$notifications = $notificationsQuery->fetchAll();
$markRead = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
$markRead->execute([$user['id']]);

page_header('Student dashboard');
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div><div class="eyebrow">Student portal</div><h1 class="section-heading mb-0">Welcome, <?= e($user['name']) ?></h1></div>
    <a class="btn btn-primary" href="<?= e(url('student/item-form.php')) ?>">＋ Report an item</a>
</div>
<div class="row g-3 mb-4">
    <?php foreach ([
        ['Your reports', (int) $stats['total']],
        ['Lost reports', (int) $stats['lost']],
        ['Found reports', (int) $stats['found']],
        ['Recovery requests', (int) $requestCount->fetchColumn()],
    ] as [$label, $value]): ?>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-value"><?= $value ?></div><div class="stat-label"><?= e($label) ?></div></div></div>
    <?php endforeach; ?>
</div>
<div class="row g-4">
    <div class="col-12 col-lg-7">
        <section class="panel h-100">
            <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0">Get started</h2><a href="<?= e(url('student/items.php')) ?>">My reports</a></div>
            <p class="text-secondary">Report belongings you have lost or found. Updates from administrators and recovery requests will appear here.</p>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="<?= e(url('student/item-form.php?type=lost')) ?>">Report lost item</a>
                <a class="btn btn-outline-primary" href="<?= e(url('student/item-form.php?type=found')) ?>">Report found item</a>
                <a class="btn btn-outline-secondary" href="<?= e(url('student/requests.php')) ?>">View request status</a>
                <a class="btn btn-outline-secondary" href="<?= e(url('student/profile.php')) ?>">Update profile</a>
            </div>
            <?php if ((int) $stats['pending']): ?><p class="small text-secondary mt-3 mb-0"><?= (int) $stats['pending'] ?> report(s) are awaiting administrator review.</p><?php endif; ?>
        </section>
    </div>
    <div class="col-12 col-lg-5">
        <section class="panel h-100">
            <h2 class="h5 fw-bold mb-3">Recent notifications</h2>
            <?php if (!$notifications): ?>
                <p class="text-secondary mb-0">No notifications yet.</p>
            <?php else: ?>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($notifications as $notification): ?>
                        <li class="border-bottom py-2"><div><?= e($notification['message']) ?></div><small class="text-secondary"><?= e($notification['created_at']) ?></small></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php page_footer(); ?>
