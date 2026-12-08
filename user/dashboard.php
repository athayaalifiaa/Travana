<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
expireBookings($pdo);
requireRole('user');

$stmt = $pdo->prepare('SELECT * FROM bookings WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();
$status = array_count_values(array_column($bookings, 'status'));

$pageTitle = 'Dashboard'; $activePage = 'dashboard'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
statCards([
    'Total booking' => count($bookings),
    'Menunggu'      => $status['pending'] ?? 0,
    'Dikonfirmasi'  => $status['confirmed'] ?? 0,
    'Dibatalkan'    => $status['cancelled'] ?? 0,
]);
echo '<h4>Booking terbaru</h4>';
bookingTable(array_slice($bookings, 0, 5));
include __DIR__ . '/../includes/footer.php';
