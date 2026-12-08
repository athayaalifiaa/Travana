<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('public/login.php');
}
verifyCsrf();

$stmt = $pdo->prepare("SELECT id, name, password, role FROM users WHERE email = ? AND status = 'active' AND role = 'user'");
$stmt->execute([strtolower(post('email'))]);
$user = $stmt->fetch();

if (!$user || !password_verify((string) ($_POST['password'] ?? ''), $user['password'])) {
    flash('error', 'Email atau password salah.');
    flash('email', post('email'));
    redirect('public/login.php');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['name']    = $user['name'];
$_SESSION['role']    = $user['role'];

$target = $_SESSION['redirect'] ?? '';
unset($_SESSION['redirect']);
if (strpos($target, BASE_URL . '/') === 0 && strpos($target, '//') !== 0) {
    header('Location: ' . $target);
    exit;
}
header('Location: ' . dashboardUrl());
exit;
