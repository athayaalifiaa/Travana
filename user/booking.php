<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
expireBookings($pdo);
requireRole('user');

$stmt = $pdo->prepare("SELECT * FROM bookings WHERE user_id = ? AND status IN ('pending', 'confirmed') ORDER BY start_date");
$stmt->execute([$_SESSION['user_id']]);

$pageTitle = 'Booking Saya'; $activePage = 'booking'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
bookingTable($stmt->fetchAll());
echo '<a class="btn btn-travana mt-3" href="' . url('public/destinations.php') . '">Booking baru</a>';
include __DIR__ . '/../includes/footer.php';
