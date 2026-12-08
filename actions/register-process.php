<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('public/register.php');
}
verifyCsrf();

$name     = post('name');
$email    = strtolower(post('email'));
$phone    = post('phone');
$password = (string) ($_POST['password'] ?? '');

$error = '';
if ($name === '' || strlen($name) > 100) {
    $error = 'Nama wajib diisi.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    $error = 'Email tidak valid.';
} elseif (!preg_match('/^[0-9+\- ]{8,20}$/', $phone)) {
    $error = 'No. HP tidak valid.';
} elseif (strlen($password) < 8) {
    $error = 'Password minimal 8 karakter.';
} elseif ($password !== (string) ($_POST['password_confirm'] ?? '')) {
    $error = 'Konfirmasi password tidak sama.';
} else {
    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $error = 'Email sudah terdaftar.';
    }
}

if ($error) {
    flash('error', $error);
    flash('old', compact('name', 'email', 'phone'));
    redirect('public/register.php');
}

$pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'user')")
    ->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);

flash('success', 'Akun berhasil dibuat. Silakan login.');
redirect('public/login.php');
