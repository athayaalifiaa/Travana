<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('user');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('user/cancellation.php');
}
verifyCsrf();

$reason = post('reason');
$stmt = $pdo->prepare(
    "SELECT * FROM bookings WHERE id = ? AND user_id = ? AND status IN ('pending', 'confirmed') AND start_date > ?"
);
$stmt->execute([(int) post('booking_id'), $_SESSION['user_id'], date('Y-m-d')]);
$booking = $stmt->fetch();

if (!$booking || $reason === '' || strlen($reason) > 500) {
    flash('error', 'Pengajuan tidak valid.');
    redirect('user/cancellation.php');
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE booking_id = ? AND payment_type = 'payment' AND status = 'paid'");
$stmt->execute([$booking['id']]);
$refund = refundAmount($booking, $stmt->fetchColumn() > 0, date('Y-m-d'));

try {
    $pdo->prepare('INSERT INTO cancellations (booking_id, user_id, reason, refund_amount) VALUES (?, ?, ?, ?)')
        ->execute([$booking['id'], $_SESSION['user_id'], $reason, $refund]);
    flash('success', 'Pengajuan pembatalan terkirim.');
} catch (PDOException $ex) {
    flash('error', 'Booking ini sudah pernah diajukan.');
}
redirect('user/cancellation.php');
