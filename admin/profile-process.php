<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/profile.php');
}
verifyCsrf();

$userId = (int) $_SESSION['user_id'];
$do = post('do');

if ($do === 'info') {
    $name  = post('name');
    $phone = post('phone');
    if ($name === '' || strlen($name) > 100 || strlen($phone) > 20 || ($phone !== '' && !preg_match('/^[0-9+\-\s()]+$/', $phone))) {
        flash('error', 'Nama wajib diisi dan No. HP hanya boleh berisi angka (maks. 20 karakter).');
        flash('old', ['name' => $name, 'phone' => $phone]);
    } else {
        $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')->execute([$name, $phone, $userId]);
        $_SESSION['name'] = $name;
        logAction($pdo, 'update_profile', 'Admin memperbarui data diri');
        flash('success', 'Data diri disimpan.');
    }

} elseif ($do === 'password') {
    $current = (string) ($_POST['current_password'] ?? '');
    $new     = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $hash = $stmt->fetchColumn();

    $error = '';
    if (!password_verify($current, (string) $hash)) {
        $error = 'Password lama salah.';
    } elseif (strlen($new) < 8) {
        $error = 'Password baru minimal 8 karakter.';
    } elseif ($new !== $confirm) {
        $error = 'Konfirmasi password baru tidak sama.';
    } elseif (password_verify($new, (string) $hash)) {
        $error = 'Password baru harus berbeda dari password lama.';
    }

    if ($error) {
        flash('error', $error);
    } else {
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
        logAction($pdo, 'change_password', 'Admin mengubah password');
        session_regenerate_id(true);
        flash('success', 'Password berhasil diubah.');
    }
}
redirect('admin/profile.php');
