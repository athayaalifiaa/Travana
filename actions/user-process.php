<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/users.php');
}
verifyCsrf();

$id = (int) post('id');
$name = post('name');
$email = strtolower(post('email'));
$phone = post('phone');
$password = (string) ($_POST['password'] ?? '');
$role = post('role');
$status = post('status');

// Admin tidak bisa menurunkan atau menonaktifkan akunnya sendiri
if ($id === $_SESSION['user_id']) {
    $role = 'admin';
    $status = 'active';
}

if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($phone) > 20
    || !in_array($role, ['user', 'staff', 'admin'], true) || !in_array($status, ['active', 'inactive'], true)
    || (!$id && strlen($password) < 8) || ($password !== '' && strlen($password) < 8)) {
    flash('error', 'Data tidak valid. Password minimal 8 karakter.');
    redirect('admin/users.php' . ($id ? "?edit=$id" : ''));
}

try {
    if ($id) {
        $pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ?, role = ?, status = ? WHERE id = ?')
            ->execute([$name, $email, $phone, $role, $status, $id]);
        if ($password !== '') {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
        }
        logAction($pdo, 'update_account', "Mengubah akun $email ($role, $status)");
    } else {
        $pdo->prepare('INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $role, $status]);
        logAction($pdo, 'create_account', "Menambah akun $email ($role)");
    }
    flash('success', 'Akun disimpan.');
} catch (PDOException $ex) {
    flash('error', 'Gagal menyimpan. Email mungkin sudah dipakai.');
}
redirect('admin/users.php');
