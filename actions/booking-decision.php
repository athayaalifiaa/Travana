<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/bookings.php');
}
verifyCsrf();

$id       = (int) post('id');
$decision = post('decision');
$back     = 'admin/booking-detail.php?id=' . $id;
if (!in_array($decision, ['confirm', 'reject', 'complete'], true)) {
    redirect('admin/bookings.php');
}

$pdo->beginTransaction();
$stmt = $pdo->prepare("SELECT id, booking_code, status, end_date, total_price FROM bookings WHERE id = ? AND booking_type = 'glamping' FOR UPDATE");
$stmt->execute([$id]);
$booking = $stmt->fetch();
if (!$booking) {
    $pdo->rollBack();
    redirect('admin/bookings.php');
}

$stmt = $pdo->prepare("SELECT id, status FROM payments WHERE booking_id = ? AND payment_type = 'payment' ORDER BY id LIMIT 1 FOR UPDATE");
$stmt->execute([$id]);
$payment = $stmt->fetch();
$code = $booking['booking_code'];

if ($decision === 'confirm') {
    if ($booking['status'] !== 'pending') {
        $error = 'Booking sudah tidak berstatus pending.';
    } elseif (!$payment || $payment['status'] !== 'paid') {
        // Konfirmasi booking dipisah dari verifikasi pembayaran, tetapi mensyaratkannya
        $error = 'Booking hanya bisa dikonfirmasi setelah pembayaran diverifikasi di Manage Payments.';
    } else {
        $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?")->execute([$id]);
        logAction($pdo, 'booking_confirmed', "Booking $code dikonfirmasi");
        $success = "Booking $code dikonfirmasi.";
    }
} elseif ($decision === 'reject') {
    $reason = post('reason');
    $length = preg_match_all('/./us', $reason);
    if ($booking['status'] !== 'pending') {
        $error = 'Hanya booking pending yang bisa ditolak.';
    } elseif ($length < 5 || $length > 255) {
        $error = 'Alasan penolakan wajib diisi (5 sampai 255 karakter).';
    } else {
        // Booking cancelled otomatis melepas kamar
        $pdo->prepare("UPDATE bookings SET status = 'cancelled', reject_reason = ? WHERE id = ?")->execute([$reason, $id]);
        if ($payment && $payment['status'] === 'waiting') {
            $pdo->prepare("UPDATE payments SET status = 'rejected', reject_reason = ?, verified_by = ?, verified_at = ? WHERE id = ?")
                ->execute(['Booking ditolak: ' . $reason, $_SESSION['user_id'], date('Y-m-d H:i:s'), $payment['id']]);
            logPayment($pdo, (int) $payment['id'], 'rejected', 'Booking ditolak: ' . $reason, (int) $_SESSION['user_id']);
        } elseif ($payment && $payment['status'] === 'paid') {
            $pdo->prepare("INSERT INTO payments (booking_id, amount, payment_type, status, paid_at) VALUES (?, ?, 'refund', 'refunded', ?)")
                ->execute([$id, $booking['total_price'], date('Y-m-d H:i:s')]);
        }
        logAction($pdo, 'booking_rejected', "Booking $code ditolak: $reason");
        $success = "Booking $code ditolak.";
    }
} else {
    if ($booking['status'] !== 'confirmed' || $booking['end_date'] > date('Y-m-d')) {
        $error = 'Booking baru bisa diselesaikan setelah dikonfirmasi dan melewati tanggal check-out.';
    } else {
        $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE id = ?")->execute([$id]);
        logAction($pdo, 'booking_completed', "Booking $code selesai");
        $success = "Booking $code ditandai selesai.";
    }
}

if (isset($error)) {
    $pdo->rollBack();
    flash('error', $error);
} else {
    $pdo->commit();
    flash('success', $success);
}
redirect($back);
