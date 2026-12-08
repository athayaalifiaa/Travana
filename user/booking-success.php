<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('user');

// Hanya booking milik sendiri yang sudah dibayar dan dikonfirmasi
$stmt = $pdo->prepare(
    "SELECT b.*, p.method, p.paid_at, u.name AS user_name, u.email AS user_email, u.phone AS user_phone
     FROM bookings b
     JOIN payments p ON p.booking_id = b.id AND p.payment_type = 'payment' AND p.status = 'paid'
     JOIN users u ON u.id = b.user_id
     WHERE b.booking_code = ? AND b.user_id = ? AND b.status = 'confirmed'"
);
$stmt->execute([query('code'), $_SESSION['user_id']]);
$booking = $stmt->fetch();
if (!$booking) {
    redirect('user/booking.php');
}
// Sewa alat langsung ke detail booking (kartu pengambilan, QR, checklist)
if ($booking['booking_type'] === 'equipment') {
    flash('success', 'Pembayaran berhasil. Tunjukkan kode booking saat mengambil alat.');
    redirect('user/booking-detail.php?code=' . urlencode($booking['booking_code']));
}

$stmt = $pdo->prepare(
    "SELECT d.name AS destination, d.location, rt.name AS room, r.room_number
     FROM booking_details bd
     JOIN rooms r ON r.id = bd.item_id
     JOIN room_types rt ON rt.id = r.room_type_id
     JOIN destinations d ON d.id = rt.destination_id
     WHERE bd.booking_id = ? AND bd.item_type = 'room'"
);
$stmt->execute([$booking['id']]);
$items = $stmt->fetchAll();

$methods = ['bank_transfer' => 'Transfer Bank', 'ewallet' => 'E-Wallet', 'qris' => 'QRIS'];

$pageTitle = 'Booking Berhasil';
include __DIR__ . '/../includes/header.php';
?>
<div class="container py-5">
    <div class="card p-4 mx-auto success-card">
        <div class="text-center">
            <!-- 1-3. Ikon, judul, pesan -->
            <div class="success-icon" aria-hidden="true">&#10003;</div>
            <h1>Booking Berhasil!</h1>
            <p>Terima kasih, reservasi kamu sudah dikonfirmasi.</p>
            <!-- 4-5. Nomor booking dan status pembayaran -->
            <p class="small mb-1">Nomor booking</p>
            <p class="h4 text-break"><?= e($booking['booking_code']) ?></p>
            <p><span class="badge bg-success">Lunas</span> <?= e($methods[$booking['method']] ?? $booking['method']) ?> (simulasi)</p>
        </div>
        <hr>
        <!-- 6. Destinasi dan akomodasi -->
        <h5>Destinasi dan Akomodasi</h5>
        <?php if ($items): ?>
            <p class="mb-1"><strong><?= e($items[0]['destination']) ?></strong> &middot; <?= e($items[0]['location']) ?></p>
            <?php foreach ($items as $item): ?>
                <p class="mb-1"><?= e($item['room']) ?> (<?= e($item['room_number']) ?>)</p>
            <?php endforeach; ?>
        <?php endif; ?>
        <hr>
        <!-- 7. Tanggal -->
        <div class="row">
            <div class="col-6"><p class="small mb-0">Check-in</p><strong><?= tanggal($booking['start_date']) ?></strong></div>
            <div class="col-6"><p class="small mb-0">Check-out</p><strong><?= tanggal($booking['end_date']) ?></strong></div>
        </div>
        <p class="small mt-2 mb-0">Durasi <?= nights($booking['start_date'], $booking['end_date']) ?> malam</p>
        <hr>
        <!-- 8. Tamu -->
        <h5>Informasi Tamu</h5>
        <p class="mb-1"><?= e($booking['guest_name'] ?: $booking['user_name']) ?> &middot; <?= (int) $booking['guests'] ?> orang</p>
        <p class="mb-1 text-break"><?= e($booking['guest_email'] ?: $booking['user_email']) ?></p>
        <p class="mb-0"><?= e($booking['guest_phone'] ?: $booking['user_phone']) ?></p>
        <hr>
        <!-- 9. Total -->
        <div class="d-flex justify-content-between h5 mb-4"><span>Total pembayaran</span><span><?= rupiah($booking['total_price']) ?></span></div>
        <!-- 10. Tombol -->
        <a class="btn btn-travana mb-2" href="<?= url('user/booking.php') ?>">Lihat Booking Saya</a>
        <a class="btn btn-sand" href="<?= url('public/index.php') ?>">Kembali ke Beranda</a>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
