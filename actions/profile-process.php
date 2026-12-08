<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('user');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('user/profile.php');
}
verifyCsrf();

$name = post('name');
$phone = post('phone');
$password = (string) ($_POST['password'] ?? '');

if ($name === '' || strlen($name) > 100 || !preg_match('/^[0-9+\- ]{8,20}$/', $phone)
    || ($password !== '' && strlen($password) < 8)) {
    flash('error', 'Data tidak valid. Password minimal 8 karakter.');
} else {
    $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')->execute([$name, $phone, $_SESSION['user_id']]);
    if ($password !== '') {
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $_SESSION['user_id']]);
    }
    $_SESSION['name'] = $name;
    flash('success', 'Profil diperbarui.');
}
redirect('user/profile.php');
