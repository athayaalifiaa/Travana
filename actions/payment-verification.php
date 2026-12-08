<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/payments.php');
}
verifyCsrf();

$id       = (int) post('id');
$decision = post('decision');
$back     = 'admin/payment-detail.php?id=' . $id;
if (!in_array($decision, ['verify', 'reject'], true)) {
    redirect('admin/payments.php');
}

$pdo->beginTransaction();
// FOR UPDATE + syarat status waiting mencegah transaksi diproses dua kali
$stmt = $pdo->prepare(
    "SELECT p.id, p.booking_id, p.status, COALESCE(p.paid_amount, p.amount) AS reported,
            b.status AS booking_status, b.total_price, b.booking_code
     FROM payments p JOIN bookings b ON b.id = p.booking_id
     WHERE p.id = ? AND p.payment_type = 'payment' FOR UPDATE"
);
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment || $payment['status'] !== 'waiting') {
    $pdo->rollBack();
    flash('error', 'Pembayaran sudah diproses atau tidak menunggu verifikasi.');
    redirect($payment ? $back : 'admin/payments.php');
}

$now   = date('Y-m-d H:i:s');
$admin = (int) $_SESSION['user_id'];
$code  = paymentCode($id);

if ($decision === 'verify') {
    if ($payment['booking_status'] !== 'pending') {
        $pdo->rollBack();
        flash('error', 'Booking sudah tidak berstatus pending, pembayaran tidak bisa diverifikasi.');
        redirect($back);
    }
    $mismatch = abs((float) $payment['reported'] - (float) $payment['total_price']) > 0.009;
    if ($mismatch && post('accept_mismatch') !== '1') {
        $pdo->rollBack();
        flash('error', 'Nominal tidak sesuai tagihan. Centang konfirmasi jika tetap ingin memverifikasi.');
        redirect($back);
    }
    $pdo->prepare("UPDATE payments SET status = 'paid', verified_by = ?, verified_at = ?, reject_reason = NULL WHERE id = ?")
        ->execute([$admin, $now, $id]);
    $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ? AND status = 'pending'")
        ->execute([$payment['booking_id']]);
    logPayment($pdo, $id, 'verified', $mismatch ? 'Diverifikasi walau nominal berbeda dari tagihan' : 'Nominal sesuai tagihan', $admin);
    logAction($pdo, 'payment_verified', "$code ({$payment['booking_code']}) diverifikasi");
    flash('success', "Pembayaran $code diverifikasi dan booking dikonfirmasi.");
} else {
    $reason = post('reason');
    $length = preg_match_all('/./us', $reason); // jumlah karakter (UTF-8) tanpa butuh mbstring
    if ($length < 5 || $length > 255) {
        $pdo->rollBack();
        flash('error', 'Alasan penolakan wajib diisi (5 sampai 255 karakter).');
        redirect($back);
    }
    // Customer diberi waktu lagi untuk mengirim ulang bukti
    $pdo->prepare("UPDATE payments SET status = 'rejected', reject_reason = ?, verified_by = ?, verified_at = ?, expires_at = ? WHERE id = ?")
        ->execute([$reason, $admin, $now, date('Y-m-d H:i:s', time() + 60 * 60), $id]);
    logPayment($pdo, $id, 'rejected', $reason, $admin);
    logAction($pdo, 'payment_rejected', "$code ({$payment['booking_code']}) ditolak: $reason");
    flash('success', "Pembayaran $code ditolak. Customer dapat mengirim ulang bukti.");
}
$pdo->commit();
redirect($back);
