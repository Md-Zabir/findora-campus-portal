<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if (strlen($name) < 2 || strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 190 || strlen($phone) > 30 || strlen($password) < 8) {
        flash('danger', 'Check your name, email and phone. Passwords must have at least 8 characters.');
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            flash('warning', 'An account already uses that email address.');
        } else {
            $create = $pdo->prepare('INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)');
            $create->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone !== '' ? $phone : null]);
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $pdo->lastInsertId(),
                'name' => $name,
                'email' => $email,
                'role' => 'student',
            ];
            flash('success', 'Your account is ready. Welcome to CampusFind!');
            redirect('student/dashboard.php');
        }
    }
}

page_header('Create your account');
?>
<div class="auth-wrap">
    <div class="form-card">
        <div class="eyebrow">Join your campus</div>
        <h1 class="section-heading h2 mb-4">Create a student account</h1>
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="name">Full name</label><input class="form-control" id="name" name="name" maxlength="120" autocomplete="name" required></div>
            <div class="mb-3"><label class="form-label" for="email">University email</label><input class="form-control" id="email" name="email" type="email" maxlength="190" autocomplete="email" required></div>
            <div class="mb-3"><label class="form-label" for="phone">Phone (optional)</label><input class="form-control" id="phone" name="phone" maxlength="30" autocomplete="tel"></div>
            <div class="mb-4"><label class="form-label" for="password">Password</label><input class="form-control" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required><div class="form-text">At least 8 characters.</div></div>
            <button class="btn btn-primary w-100" type="submit">Create account</button>
        </form>
        <p class="text-secondary text-center mt-3 mb-0">Already registered? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
    </div>
</div>
<?php page_footer(); ?>
