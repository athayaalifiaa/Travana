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

// Booking hanya bisa dikonfirmasi setelah pembayarannya diverifikasi admin (Manage Payments)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE booking_id = ? AND payment_type = 'payment' AND status = 'paid'");
$stmt->execute([$id]);
if ($status === 'confirmed' && !$stmt->fetchColumn()) {
    flash('error', 'Pembayaran booking ini belum diverifikasi admin di Manage Payments.');
    redirect('staff/transactions.php');
}

if ($from) {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ? AND status = ?');
    $stmt->execute([$status, $id, $from]);
    if ($stmt->rowCount()) {
        logAction($pdo, "booking_$status", "Booking ID $id menjadi $status");
        flash('success', 'Status booking diperbarui.');
    }
    $pdo->commit();
}
redirect('staff/transactions.php');
