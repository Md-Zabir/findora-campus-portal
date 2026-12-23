<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$scriptDirectory = preg_replace('~/(student|admin)$~', '', $scriptDirectory) ?? '';
define('APP_URL', rtrim($scriptDirectory, '/'));
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
