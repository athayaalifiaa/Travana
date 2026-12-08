<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('staff', 'admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('staff/cancellations.php');
}
verifyCsrf();

$id = (int) post('id');
$decision = post('decision');
if (!in_array($decision, ['approved', 'rejected'], true)) {
    redirect('staff/cancellations.php');
}

$pdo->beginTransaction();
// Syarat status = pending mencegah pengajuan diproses dua kali
$stmt = $pdo->prepare("UPDATE cancellations SET status = ?, staff_note = ?, processed_by = ? WHERE id = ? AND status = 'pending'");
$stmt->execute([$decision, post('note'), $_SESSION['user_id'], $id]);

if ($stmt->rowCount()) {
    $stmt = $pdo->prepare('SELECT booking_id, refund_amount FROM cancellations WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($decision === 'approved') {
        $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$row['booking_id']]);
        if ($row['refund_amount'] > 0) {
            $pdo->prepare("INSERT INTO payments (booking_id, amount, payment_type, status, paid_at) VALUES (?, ?, 'refund', 'refunded', ?)")
                ->execute([$row['booking_id'], $row['refund_amount'], date('Y-m-d H:i:s')]);
        }
    } else {
        $pdo->prepare('UPDATE cancellations SET refund_amount = 0 WHERE id = ?')->execute([$id]);
    }
    logAction($pdo, "cancellation_$decision", "Pembatalan ID $id: $decision");
    flash('success', 'Pengajuan diproses.');
} else {
    flash('error', 'Pengajuan sudah diproses.');
}
$pdo->commit();
redirect('staff/cancellations.php');
