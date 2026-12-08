<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('user/booking.php');
}
verifyCsrf();
expireBookings($pdo);

$code   = post('code');
$method = post('method_pay');
if (!in_array($method, ['bank_transfer', 'ewallet', 'qris'], true)) {
    flash('error', 'Pilih metode pembayaran.');
    redirect('user/payment.php?code=' . urlencode($code));
}

$pdo->beginTransaction();
$stmt = $pdo->prepare(
    "SELECT id, total_price, insurance_fee FROM bookings
     WHERE booking_code = ? AND user_id = ? AND status = 'pending' FOR UPDATE"
);
$stmt->execute([$code, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    $pdo->rollBack();
    redirect('user/payment.php?code=' . urlencode($code));
}

// Total dihitung ulang di server sesuai pilihan asuransi
$insurance = null;
$fee = 0;
$stmt = $pdo->prepare("SELECT id, price FROM insurance WHERE id = ? AND status = 'active'");
$stmt->execute([(int) post('insurance')]);
if ($row = $stmt->fetch()) {
    $insurance = (int) $row['id'];
    $fee = (float) $row['price'];
}
$total = $booking['total_price'] - $booking['insurance_fee'] + $fee;

$stmt = $pdo->prepare(
    "UPDATE payments SET amount = ?, method = ?, status = 'paid', paid_at = ?
     WHERE booking_id = ? AND payment_type = 'payment' AND status = 'pending'"
);
$stmt->execute([$total, $method, date('Y-m-d H:i:s'), $booking['id']]);

if (!$stmt->rowCount()) {
    $pdo->rollBack();
    redirect('user/booking-detail.php?code=' . urlencode($code));
}

$pdo->prepare("UPDATE bookings SET insurance_id = ?, insurance_fee = ?, total_price = ?, status = 'confirmed' WHERE id = ?")
    ->execute([$insurance, $fee, $total, $booking['id']]);
$pdo->commit();

redirect('user/booking-success.php?code=' . urlencode($code));
