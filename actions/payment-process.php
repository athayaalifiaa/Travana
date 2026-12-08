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

// Bukti pembayaran wajib diunggah
try {
    $proof = uploadPaymentProof('proof');
} catch (RuntimeException $e) {
    flash('error', $e->getMessage());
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
    deletePaymentProof($proof);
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

// Nominal yang dilaporkan customer (admin mencocokkannya dengan tagihan)
$raw = preg_replace('/\D/', '', post('transfer_amount'));
$reported = $raw !== '' ? (float) $raw : $total;
if ($reported <= 0 || $reported > 9999999999) {
    $pdo->rollBack();
    deletePaymentProof($proof);
    flash('error', 'Nominal pembayaran tidak valid.');
    redirect('user/payment.php?code=' . urlencode($code));
}

// Pembayaran yang ditolak boleh dikirim ulang
$stmt = $pdo->prepare(
    "SELECT id, proof_file FROM payments
     WHERE booking_id = ? AND payment_type = 'payment' AND status IN ('pending', 'rejected') FOR UPDATE"
);
$stmt->execute([$booking['id']]);
$payment = $stmt->fetch();

if (!$payment) {
    $pdo->rollBack();
    deletePaymentProof($proof);
    redirect('user/booking-detail.php?code=' . urlencode($code));
}

$pdo->prepare(
    "UPDATE payments SET amount = ?, paid_amount = ?, method = ?, status = 'waiting', paid_at = ?,
            proof_file = ?, reject_reason = NULL, verified_by = NULL, verified_at = NULL
     WHERE id = ?"
)->execute([$total, $reported, $method, date('Y-m-d H:i:s'), $proof, $payment['id']]);

// Booking tetap pending sampai admin memverifikasi pembayaran
$pdo->prepare('UPDATE bookings SET insurance_id = ?, insurance_fee = ?, total_price = ? WHERE id = ?')
    ->execute([$insurance, $fee, $total, $booking['id']]);

logPayment($pdo, (int) $payment['id'], 'submitted', 'Bukti pembayaran dikirim via ' . paymentMethodLabel($method), (int) $_SESSION['user_id']);
$pdo->commit();

deletePaymentProof($payment['proof_file']);
flash('success', 'Bukti pembayaran terkirim. Booking akan dikonfirmasi setelah admin memverifikasi pembayaran.');
redirect('user/booking-detail.php?code=' . urlencode($code));
