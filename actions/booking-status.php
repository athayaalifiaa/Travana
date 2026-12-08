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
