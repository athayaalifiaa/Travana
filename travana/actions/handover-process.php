<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('staff', 'admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('staff/handovers.php');
}
verifyCsrf();

$bookingId = (int) post('booking_id');
$type      = post('handover_type');
$condition = post('item_condition');
$notes     = post('notes');
$comp      = post('compensation') === '' ? '0' : post('compensation');

if (!in_array($type, ['check_out', 'return'], true) || !in_array($condition, ['good', 'damaged', 'lost'], true)
    || !is_numeric($comp) || $comp < 0 || strlen($notes) > 500) {
    flash('error', 'Data serah terima tidak valid.');
    redirect('staff/handovers.php');
}
if ($condition === 'good') {
    $comp = 0;
} elseif ($comp <= 0) {
    flash('error', 'Isi nilai ganti rugi untuk barang rusak atau hilang.');
    redirect('staff/handovers.php');
}

$pdo->beginTransaction();
$stmt = $pdo->prepare("SELECT id, status FROM bookings WHERE id = ? AND status IN ('confirmed', 'completed') FOR UPDATE");
$stmt->execute([$bookingId]);
if (!$stmt->fetch()) {
    $pdo->rollBack();
    flash('error', 'Booking tidak ditemukan atau belum dikonfirmasi.');
    redirect('staff/handovers.php');
}

// Tiap jenis serah terima hanya boleh dicatat sekali per booking
$stmt = $pdo->prepare('SELECT COUNT(*) FROM handovers WHERE booking_id = ? AND handover_type = ? AND handover_date IS NOT NULL');
$stmt->execute([$bookingId, $type]);
if ($stmt->fetchColumn()) {
    $pdo->rollBack();
    flash('error', 'Serah terima jenis ini sudah dicatat.');
    redirect('staff/handovers.php');
}

$pdo->prepare(
    'INSERT INTO handovers (booking_id, handover_type, item_condition, notes, compensation, staff_id, handover_date)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
)->execute([$bookingId, $type, $condition, $notes, $comp, $_SESSION['user_id'], date('Y-m-d H:i:s')]);

if ($type === 'return') {
    $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE id = ? AND status = 'confirmed'")->execute([$bookingId]);
}
logAction($pdo, "handover_$type", "Booking ID $bookingId: kondisi $condition, ganti rugi Rp" . number_format((float) $comp, 0, ',', '.'));
$pdo->commit();

flash('success', 'Serah terima dicatat.');
redirect('staff/handovers.php');
