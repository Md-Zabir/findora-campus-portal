<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$itemId || $itemId < 1) {
    http_response_code(404);
    exit('Listing not found.');
}

$query = $pdo->prepare(
    "SELECT i.*, c.category_name, u.name AS reporter
     FROM items i JOIN categories c ON c.id = i.category_id JOIN users u ON u.id = i.user_id
     WHERE i.id = ? AND i.status = 'approved'"
);
$query->execute([$itemId]);
$item = $query->fetch();
if (!$item) {
    http_response_code(404);
    exit('This listing is unavailable.');
}

$user = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $user = require_login();
    $message = trim((string) ($_POST['message'] ?? ''));
    if ($user['id'] === (int) $item['user_id']) {
        flash('warning', 'You cannot submit a recovery request on your own listing.');
    } elseif (strlen($message) < 10 || strlen($message) > 2000) {
        flash('danger', 'Please write a recovery message between 10 and 2,000 characters.');
    } else {
        $existing = $pdo->prepare('SELECT id FROM recovery_requests WHERE item_id = ? AND requester_id = ? LIMIT 1');
        $existing->execute([$itemId, $user['id']]);
        if ($existing->fetch()) {
            flash('warning', 'You have already submitted a request for this listing.');
        } else {
            $create = $pdo->prepare('INSERT INTO recovery_requests (item_id, requester_id, message) VALUES (?, ?, ?)');
            $create->execute([$itemId, $user['id'], $message]);
            notify($pdo, (int) $item['user_id'], 'A student submitted a recovery request for "' . $item['title'] . '".');
            flash('success', 'Your recovery request has been sent to the reporter.');
            redirect('student/requests.php');
        }
    }
}

page_header($item['title']);
$imageUrl = item_image_url($item['image']);
?>
<a class="text-decoration-none" href="<?= e(url()) ?>">&larr; Back to listings</a>
<div class="row g-4 mt-2">
    <div class="col-12 col-lg-7">
        <?php if ($imageUrl): ?>
            <img class="item-detail-image" src="<?= e($imageUrl) ?>" alt="<?= e($item['title']) ?>">
        <?php else: ?>
            <div class="image-placeholder rounded-3" style="height:320px" aria-hidden="true">⌕</div>
        <?php endif; ?>
    </div>
    <div class="col-12 col-lg-5">
        <span class="badge text-bg-<?= $item['item_type'] === 'lost' ? 'warning' : 'success' ?> status-pill mb-2"><?= e($item['item_type']) ?></span>
        <h1 class="section-heading"><?= e($item['title']) ?></h1>
        <p class="text-secondary"><?= e($item['description']) ?></p>
        <div class="panel mb-3">
            <p class="mb-2"><strong>Category:</strong> <?= e($item['category_name']) ?></p>
            <p class="mb-2"><strong>Location:</strong> <?= e($item['location']) ?></p>
            <p class="mb-2"><strong>Date:</strong> <?= e($item['item_date']) ?></p>
            <p class="mb-0"><strong>Reported by:</strong> <?= e($item['reporter']) ?></p>
        </div>
        <?php if (!$user): ?>
            <div class="alert alert-info">Log in to submit a recovery request.</div>
            <a class="btn btn-primary" href="<?= e(url('login.php')) ?>">Log in</a>
        <?php elseif ($user['role'] === 'student' && $user['id'] !== (int) $item['user_id']): ?>
            <form method="post" class="form-card">
                <h2 class="h5 fw-bold">Is this yours?</h2>
                <p class="text-secondary small">Tell the reporter how you can identify this item. Do not include passwords or sensitive information.</p>
                <?= csrf_field() ?>
                <label class="form-label" for="message">Recovery message</label>
                <textarea class="form-control mb-3" id="message" name="message" rows="4" minlength="10" maxlength="2000" required></textarea>
                <button class="btn btn-primary" type="submit">Send recovery request</button>
            </form>
        <?php elseif ($user['id'] === (int) $item['user_id']): ?>
            <div class="alert alert-secondary">This is your listing. Manage it from <a href="<?= e(url('student/items.php')) ?>">My reports</a>.</div>
        <?php endif; ?>
    </div>
</div>
<?php page_footer(); ?>
