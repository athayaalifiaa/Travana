<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('public/admin-login.php');
}
verifyCsrf();

// Hapus data session dan cookie-nya
$_SESSION = [];
$cookie = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires'  => time() - 3600,
    'path'     => $cookie['path'],
    'domain'   => $cookie['domain'],
    'secure'   => $cookie['secure'],
    'httponly' => $cookie['httponly'],
    'samesite' => $cookie['samesite'] ?: 'Lax',
]);
session_destroy();

// Session baru yang kosong, hanya untuk membawa notifikasi
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
session_regenerate_id(true);
flash('success', 'Kamu berhasil logout.');
redirect('public/admin-login.php');
