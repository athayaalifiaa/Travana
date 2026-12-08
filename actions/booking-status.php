<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('staff', 'admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('staff/transactions.php');
}
verifyCsrf();

$id = (int) post('id');
$status = post('status');
$from = ['confirmed' => 'pending', 'completed' => 'confirmed'][$status] ?? null;

// Booking yang pembayarannya sedang diverifikasi dikonfirmasi lewat Manage Payments (admin)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE booking_id = ? AND payment_type = 'payment' AND status IN ('waiting', 'rejected')");
$stmt->execute([$id]);
if ($status === 'confirmed' && $stmt->fetchColumn()) {
    flash('error', 'Pembayaran booking ini menunggu verifikasi admin di Manage Payments.');
    redirect('staff/transactions.php');
}

if ($from) {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ? AND status = ?');
    $stmt->execute([$status, $id, $from]);
    if ($stmt->rowCount()) {
        if ($status === 'confirmed') {
            $pdo->prepare("UPDATE payments SET status = 'paid', paid_at = ? WHERE booking_id = ? AND payment_type = 'payment'")
                ->execute([date('Y-m-d H:i:s'), $id]);
        }
        logAction($pdo, "booking_$status", "Booking ID $id menjadi $status");
        flash('success', 'Status booking diperbarui.');
    }
    $pdo->commit();
}
redirect('staff/transactions.php');
