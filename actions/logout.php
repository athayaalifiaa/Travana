<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('public/index.php'));
    exit;
}
verifyCsrf();
$_SESSION = [];
session_destroy();
header('Location: ' . url('public/index.php'));
exit;
