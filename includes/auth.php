<?php
date_default_timezone_set('Asia/Jakarta');

// Admin/staff memakai cookie session sendiri, terpisah dari customer
function isAdminArea(): bool
{
    $path = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
    $folder = strtolower(basename(dirname($path)));
    $file = strtolower(basename($path));
    return in_array($folder, ['admin', 'staff'], true) || in_array($file, [
        'admin-login.php', 'admin-login-process.php', 'admin-logout.php',
        'user-process.php', 'booking-status.php', 'cancellation-decision.php', 'destination-process.php',
        'article-process.php', 'handover-process.php', 'room-process.php', 'payment-verification.php', 'booking-decision.php',
    ], true);
}

if (session_status() === PHP_SESSION_NONE) {
    if (isAdminArea()) {
        session_name('TRAVANA_ADMIN');
    }
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
}

// URL dasar proyek, otomatis mengikuti nama folder di htdocs
if (!defined('BASE_URL')) {
    $root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $doc  = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])), '/');
    define('BASE_URL', rtrim(substr($root, strlen($doc)), '/'));
}

// Sisa session admin/staff lama tidak berlaku di area customer
if (!isAdminArea() && isset($_SESSION['role']) && $_SESSION['role'] !== 'user') {
    $_SESSION = [];
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function dashboardUrl(): string
{
    $role = $_SESSION['role'] ?? 'user';
    $pages = ['user' => 'user/dashboard.php', 'staff' => 'staff/dashboard.php', 'admin' => 'admin/admin-dashboard.php'];
    return url($pages[$role]);
}

function loginUrl(): string
{
    return url(isAdminArea() ? 'public/admin-login.php' : 'public/login.php');
}

// Contoh: requireRole('staff', 'admin');
function requireRole(string ...$roles): void
{
    // Halaman akun tidak disimpan browser, jadi tombol Back tidak menampilkannya setelah logout
    header('Cache-Control: no-store, max-age=0');
    if (!isLoggedIn()) {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $_SESSION['redirect'] = $_SERVER['REQUEST_URI'];
        }
        header('Location: ' . loginUrl());
        exit;
    }
    // Akun yang dinonaktifkan atau diubah rolenya langsung mengikuti data terbaru
    global $pdo;
    if ($pdo) {
        $stmt = $pdo->prepare("SELECT name, role FROM users WHERE id = ? AND status = 'active'");
        $stmt->execute([$_SESSION['user_id']]);
        $current = $stmt->fetch();
        if (!$current) {
            $_SESSION = [];
            header('Location: ' . loginUrl());
            exit;
        }
        $_SESSION['name'] = $current['name'];
        $_SESSION['role'] = $current['role'];
    }
    if (!in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function verifyCsrf(): void
{
    if (!hash_equals(csrfToken(), (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(419);
        exit('Sesi formulir tidak valid. Muat ulang halaman.');
    }
}

// Pesan sekali tampil
function flash(string $key, $value = null)
{
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }
    $stored = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $stored;
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}
