<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
expireBookings($pdo);
requireRole('user');

$stmt = $pdo->prepare('SELECT * FROM bookings WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([$_SESSION['user_id']]);

$pageTitle = 'Riwayat Sewa'; $activePage = 'history'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
bookingTable($stmt->fetchAll());
include __DIR__ . '/../includes/footer.php';
