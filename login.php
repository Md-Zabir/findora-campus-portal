<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $query = $pdo->prepare('SELECT id, name, email, password, role, is_active FROM users WHERE email = ? LIMIT 1');
    $query->execute([$email]);
    $user = $query->fetch();
    if (!$user || !password_verify($password, $user['password'])) {
        flash('danger', 'Email or password is incorrect.');
    } elseif (!(int) $user['is_active']) {
        flash('danger', 'This account is currently disabled. Please contact an administrator.');
    } else {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
    }
}

page_header('Log in');
?>
<div class="auth-wrap">
    <div class="form-card">
        <div class="eyebrow">Welcome back</div>
        <h1 class="section-heading h2 mb-4">Log in to CampusFind</h1>
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control" id="email" name="email" type="email" maxlength="190" autocomplete="username" required></div>
            <div class="mb-4"><label class="form-label" for="password">Password</label><input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required></div>
            <button class="btn btn-primary w-100" type="submit">Log in</button>
        </form>
        <p class="text-secondary text-center mt-3 mb-0">New here? <a href="<?= e(url('register.php')) ?>">Create a student account</a></p>
    </div>
</div>
<?php page_footer(); ?>
