<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function excerpt(string $text, int $limit): string
{
    if (preg_match('/^.{0,' . $limit . '}/us', $text, $matches) !== 1) {
        return '';
    }
    return strlen($matches[0]) < strlen($text) ? $matches[0] . '…' : $matches[0];
}

function url(string $path = ''): string
{
    return APP_URL . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function item_image_url(?string $filename): ?string
{
    if (!$filename || basename($filename) !== $filename) {
        return null;
    }

    $sampleImages = [
        'demo-earbuds.svg',
        'demo-bottle.svg',
        'demo-notebook.svg',
        'demo-backpack.svg',
        'demo-keys.svg',
    ];
    $directory = in_array($filename, $sampleImages, true) ? 'assets/images' : 'uploads';
    return url($directory . '/' . rawurlencode($filename));
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function csrf_field(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('This form expired or could not be verified. Go back, refresh the page, and try again.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    global $pdo;
    $user = current_user();
    if (!$user) {
        flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
    $query = $pdo->prepare('SELECT id, name, email, role, is_active FROM users WHERE id = ?');
    $query->execute([$user['id']]);
    $freshUser = $query->fetch();
    if (!$freshUser || !(int) $freshUser['is_active']) {
        unset($_SESSION['user']);
        flash('danger', 'Your account is unavailable. Please contact an administrator.');
        redirect('login.php');
    }
    $_SESSION['user'] = [
        'id' => (int) $freshUser['id'],
        'name' => $freshUser['name'],
        'email' => $freshUser['email'],
        'role' => $freshUser['role'],
    ];
    if ($freshUser['role'] === 'admin') {
        redirect('admin/dashboard.php');
    }
    return $_SESSION['user'];
}

function require_admin(): array
{
    global $pdo;
    $user = current_user();
    if (!$user) {
        flash('danger', 'Administrator access is required.');
        redirect('login.php');
    }
    $query = $pdo->prepare('SELECT id, name, email, role, is_active FROM users WHERE id = ?');
    $query->execute([$user['id']]);
    $freshUser = $query->fetch();
    if (!$freshUser || $freshUser['role'] !== 'admin' || !(int) $freshUser['is_active']) {
        unset($_SESSION['user']);
        flash('danger', 'Administrator access is required.');
        redirect('login.php');
    }
    $_SESSION['user'] = [
        'id' => (int) $freshUser['id'],
        'name' => $freshUser['name'],
        'email' => $freshUser['email'],
        'role' => $freshUser['role'],
    ];
    return $_SESSION['user'];
}

function page_header(string $title): void
{
    $user = current_user();
    $notice = take_flash();
    $brandUrl = $user && $user['role'] === 'admin' ? url('admin/dashboard.php') : url();
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="University lost and found reporting and recovery portal">
        <title><?= e($title) ?> | Findora Campus Portal</title>
        <link href="<?= e(url('assets/vendor/bootstrap.min.css')) ?>" rel="stylesheet">
        <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
    </head>
    <body>
    <nav class="navbar navbar-expand-lg navbar-dark site-nav">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?= e($brandUrl) ?>">Find<span class="brand-accent">ora</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <div class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                    <a class="nav-link" href="<?= e(url()) ?>">Browse items</a>
                    <?php if ($user && $user['role'] === 'admin'): ?>
                        <a class="nav-link" href="<?= e(url('admin/dashboard.php')) ?>">Dashboard</a>
                        <a class="nav-link" href="<?= e(url('admin/items.php')) ?>">Reports</a>
                        <a class="nav-link" href="<?= e(url('admin/requests.php')) ?>">Requests</a>
                        <a class="nav-link" href="<?= e(url('admin/students.php')) ?>">Students</a>
                        <a class="nav-link" href="<?= e(url('admin/categories.php')) ?>">Categories</a>
                    <?php elseif ($user): ?>
                        <a class="nav-link" href="<?= e(url('student/dashboard.php')) ?>">Dashboard</a>
                        <a class="nav-link" href="<?= e(url('student/items.php')) ?>">My reports</a>
                        <a class="nav-link" href="<?= e(url('student/requests.php')) ?>">My requests</a>
                    <?php endif; ?>
                    <?php if ($user): ?>
                        <span class="nav-welcome">Hi, <?= e($user['name']) ?></span>
                        <form method="post" action="<?= e(url('logout.php')) ?>" class="d-inline">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-outline-light" type="submit">Log out</button>
                        </form>
                    <?php else: ?>
                        <a class="nav-link" href="<?= e(url('login.php')) ?>">Log in</a>
                        <a class="btn btn-sm btn-light text-primary fw-semibold" href="<?= e(url('register.php')) ?>">Create account</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    <main class="container py-4 py-lg-5">
        <?php if ($notice): ?>
            <div class="alert alert-<?= e($notice['type']) ?> alert-dismissible fade show" role="alert">
                <?= e($notice['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    <?php
}

function page_footer(): void
{
    ?>
    </main>
    <footer class="site-footer">
        <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2">
            <span>Findora &mdash; Campus Lost &amp; Found</span>
            <span>Helping campus belongings find their way home.</span>
        </div>
    </footer>
    <script src="<?= e(url('assets/vendor/bootstrap.bundle.min.js')) ?>"></script>
    <script src="<?= e(url('assets/js/app.js')) ?>"></script>
    </body>
    </html>
    <?php
}

function notify(PDO $pdo, int $userId, string $message): void
{
    $statement = $pdo->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)');
    $statement->execute([$userId, $message]);
}

function save_item_image(?array $upload, ?string $currentImage = null): ?string
{
    if (!$upload || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $currentImage;
    }
    if (($upload['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image upload did not complete. Please try again.');
    }
    if (($upload['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Images must be 5 MB or smaller.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($upload['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Choose a JPG, PNG, or WebP image.');
    }
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('The upload folder is not available. Please contact the administrator.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($upload['tmp_name'], UPLOAD_DIR . '/' . $filename)) {
        throw new RuntimeException('The image could not be saved. Please try again.');
    }
    return $filename;
}

function remove_item_image(?string $filename): void
{
    if ($filename && basename($filename) === $filename) {
        $path = UPLOAD_DIR . '/' . $filename;
        if (is_file($path)) {
            unlink($path);
        }
    }
}

function valid_date(string $date): bool
{
    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    return $parsed !== false && $parsed->format('Y-m-d') === $date && $date <= date('Y-m-d');
}
