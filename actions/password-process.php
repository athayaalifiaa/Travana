<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('user/change-password.php');
}
verifyCsrf();

$current = (string) ($_POST['current_password'] ?? '');
$new     = (string) ($_POST['password'] ?? '');
$confirm = (string) ($_POST['password_confirm'] ?? '');

$stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$hash = $stmt->fetchColumn();

$error = '';
if (!password_verify($current, $hash)) {
    $error = 'Password lama salah.';
} elseif (strlen($new) < 8) {
    $error = 'Password baru minimal 8 karakter.';
} elseif ($new !== $confirm) {
    $error = 'Konfirmasi password baru tidak sama.';
} elseif (password_verify($new, $hash)) {
    $error = 'Password baru harus berbeda dari password lama.';
}

if ($error) {
    flash('error', $error);
} else {
    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
    session_regenerate_id(true);
    flash('success', 'Password berhasil diubah.');
}
redirect('user/change-password.php');
