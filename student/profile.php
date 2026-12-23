<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$user = require_login();

$query = $pdo->prepare('SELECT id, name, email, phone FROM users WHERE id = ?');
$query->execute([$user['id']]);
$profile = $query->fetch();
if (!$profile) {
    http_response_code(404);
    exit('Student account not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    if (strlen($name) < 2 || strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 190 || strlen($phone) > 30) {
        flash('danger', 'Enter a valid name, email address and phone number.');
    } else {
        $duplicate = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $duplicate->execute([$email, $user['id']]);
        if ($duplicate->fetch()) {
            flash('warning', 'That email address is already associated with another account.');
        } else {
            $update = $pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?');
            $update->execute([$name, $email, $phone !== '' ? $phone : null, $user['id']]);
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
            flash('success', 'Your profile has been updated.');
            redirect('student/profile.php');
        }
    }
}

page_header('Update profile');
?>
<div class="auth-wrap">
    <div class="form-card">
        <div class="eyebrow">Student portal</div><h1 class="section-heading h2 mb-4">Update profile</h1>
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="name">Full name</label><input class="form-control" id="name" name="name" maxlength="120" value="<?= e($_POST['name'] ?? $profile['name']) ?>" required></div>
            <div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control" id="email" name="email" type="email" maxlength="190" value="<?= e($_POST['email'] ?? $profile['email']) ?>" required></div>
            <div class="mb-4"><label class="form-label" for="phone">Phone (optional)</label><input class="form-control" id="phone" name="phone" maxlength="30" value="<?= e($_POST['phone'] ?? $profile['phone']) ?>"></div>
            <button class="btn btn-primary" type="submit">Save profile</button>
        </form>
    </div>
</div>
<?php page_footer(); ?>
