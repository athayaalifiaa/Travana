<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('user');
expireBookings($pdo);

$stmt = $pdo->prepare(
    'SELECT b.*, u.name AS user_name, u.email AS user_email, u.phone AS user_phone
     FROM bookings b JOIN users u ON u.id = b.user_id
     WHERE b.booking_code = ? AND b.user_id = ?'
);
$stmt->execute([query('code'), $_SESSION['user_id']]);
$booking = $stmt->fetch();
if (!$booking) {
    redirect('user/history.php');
}

$stmt = $pdo->prepare(
    "SELECT bd.item_type, bd.quantity, bd.price, bd.subtotal, r.room_number,
            rt.name AS room, d.name AS destination, d.location, d.address, e.name AS equipment
     FROM booking_details bd
     LEFT JOIN rooms r ON r.id = bd.item_id AND bd.item_type = 'room'
     LEFT JOIN room_types rt ON rt.id = r.room_type_id
     LEFT JOIN destinations d ON d.id = rt.destination_id
     LEFT JOIN equipment e ON e.id = bd.item_id AND bd.item_type = 'equipment'
     WHERE bd.booking_id = ? ORDER BY bd.id"
);
$stmt->execute([$booking['id']]);
$items = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT method, status, paid_at, reject_reason FROM payments WHERE booking_id = ? AND payment_type = 'payment' ORDER BY id LIMIT 1");
$stmt->execute([$booking['id']]);
$payment = $stmt->fetch() ?: ['method' => '', 'status' => 'pending', 'paid_at' => null, 'reject_reason' => null];

$stmt = $pdo->prepare('SELECT status, refund_amount, reason, staff_note FROM cancellations WHERE booking_id = ?');
$stmt->execute([$booking['id']]);
$cancel = $stmt->fetch();

$stmt = $pdo->prepare('SELECT checklist FROM handovers WHERE booking_id = ? ORDER BY id LIMIT 1');
$stmt->execute([$booking['id']]);
$glamping  = $booking['booking_type'] === 'glamping';
$default   = $glamping ? 'Kunci tenda, Kasur, Selimut, Lampu' : 'Jumlah unit sesuai, Kondisi alat baik, Kelengkapan alat';
$checklist = array_filter(array_map('trim', explode(',', $stmt->fetchColumn() ?: $default)));

// Barang dikembalikan rusak/hilang: pengguna wajib mengganti
$stmt = $pdo->prepare("SELECT item_condition, notes, compensation FROM handovers WHERE booking_id = ? AND item_condition <> 'good' ORDER BY id DESC LIMIT 1");
$stmt->execute([$booking['id']]);
$damage = $stmt->fetch();

$today = date('Y-m-d');
$view  = $booking['status'] === 'confirmed' && $booking['end_date'] < $today ? 'completed' : $booking['status'];
if ($view === 'pending' && $payment['status'] === 'waiting') {
    $view = 'verifying';
} elseif ($view === 'pending' && $payment['status'] === 'paid') {
    $view = 'awaiting';
}
$labels = [
    'pending'   => ['Menunggu pembayaran', 'warning text-dark'],
    'verifying' => ['Menunggu verifikasi', 'info text-dark'],
    'awaiting'  => ['Menunggu konfirmasi', 'info text-dark'],
    'confirmed' => ['Dikonfirmasi',        'success'],
    'completed' => ['Selesai',             'secondary'],
    'cancelled' => ['Dibatalkan',          'danger'],
];
$methods = ['bank_transfer' => 'Transfer Bank', 'ewallet' => 'E-Wallet', 'qris' => 'QRIS'];
$canCancel = !$cancel && in_array($booking['status'], ['pending', 'confirmed'], true) && $booking['start_date'] > $today;
$hash = hash('sha256', $booking['booking_code']);
$code = urlencode($booking['booking_code']);

$pageTitle = 'Detail Booking'; $activePage = 'history'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<nav class="no-print" aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= url('user/dashboard.php') ?>">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= url('user/history.php') ?>">Riwayat Booking</a></li>
        <li class="breadcrumb-item active" aria-current="page">Detail</li>
    </ol>
</nav>

<section class="card p-4 mb-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <span class="small">Kode booking</span>
            <h2 class="h4 text-break mb-1"><?= e($booking['booking_code']) ?></h2>
            <span class="small">Dipesan <?= tanggal($booking['created_at']) ?></span>
        </div>
        <span class="badge bg-<?= $labels[$view][1] ?>"><?= $labels[$view][0] ?></span>
    </div>
</section>
<?php if ($booking['status'] === 'cancelled' && $booking['reject_reason']): ?>
<div class="alert alert-danger">Reservasi ditolak admin. Alasan: <?= e($booking['reject_reason']) ?></div>
<?php endif; ?>
<?php if ($damage): ?>
<div class="alert alert-danger">
    Staff mencatat barang <strong><?= $damage['item_condition'] === 'lost' ? 'hilang' : 'rusak' ?></strong>.
    Kamu wajib melakukan penggantian sebesar <strong><?= rupiah($damage['compensation']) ?></strong>.
    <?php if ($damage['notes']): ?><br><span class="small">Catatan: <?= e($damage['notes']) ?></span><?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <section class="card p-4 mb-3">
            <h5><?= $glamping ? 'Destinasi dan Akomodasi' : 'Alat yang Disewa' ?></h5>
            <?php if ($glamping && $items): ?>
                <p class="mb-1"><strong><?= e($items[0]['destination']) ?></strong> &middot; <?= e($items[0]['location']) ?></p>
                <p class="small"><?= e($items[0]['address']) ?></p>
            <?php endif; ?>
            <?php foreach ($items as $item): ?>
                <p class="mb-1">
                    <?= $item['item_type'] === 'room'
                        ? e($item['room']) . ' (' . e($item['room_number']) . ')'
                        : e($item['equipment']) . ' x' . (int) $item['quantity'] ?>
                </p>
            <?php endforeach; ?>
            <hr>
            <div class="row g-2">
                <div class="col-6 col-md-3"><span class="small d-block"><?= $glamping ? 'Check-in' : 'Mulai sewa' ?></span><?= tanggal($booking['start_date']) ?></div>
                <div class="col-6 col-md-3"><span class="small d-block"><?= $glamping ? 'Check-out' : 'Selesai sewa' ?></span><?= tanggal($booking['end_date']) ?></div>
                <div class="col-6 col-md-3"><span class="small d-block">Durasi</span><?= nights($booking['start_date'], $booking['end_date']) ?> <?= $glamping ? 'malam' : 'hari' ?></div>
                <?php if ($glamping): ?>
                    <div class="col-6 col-md-3"><span class="small d-block">Jumlah tamu</span><?= (int) $booking['guests'] ?> orang</div>
                <?php endif; ?>
            </div>
        </section>

        <section class="card p-4 mb-3">
            <h5>Data Pemesan</h5>
            <p class="mb-1"><?= e($booking['guest_name'] ?: $booking['user_name']) ?></p>
            <p class="mb-1 text-break"><?= e($booking['guest_email'] ?: $booking['user_email']) ?></p>
            <p class="mb-0"><?= e($booking['guest_phone'] ?: $booking['user_phone']) ?></p>
        </section>

        <section class="card p-4 mb-3">
            <h5>Rincian Pembayaran</h5>
            <?php foreach ($items as $item): ?>
                <div class="d-flex justify-content-between gap-3">
                    <span><?= e($item['item_type'] === 'room' ? $item['room'] : $item['equipment']) ?> (<?= rupiah($item['price']) ?>)</span>
                    <span><?= rupiah($item['subtotal']) ?></span>
                </div>
            <?php endforeach; ?>
            <div class="d-flex justify-content-between"><span>Asuransi</span><span><?= rupiah($booking['insurance_fee']) ?></span></div>
            <hr>
            <div class="d-flex justify-content-between h5"><span>Total</span><span><?= rupiah($booking['total_price']) ?></span></div>
            <p class="mb-0">
                Status: <strong><?= ['paid' => 'Lunas', 'waiting' => 'Menunggu verifikasi admin', 'rejected' => 'Ditolak'][$payment['status']] ?? 'Belum dibayar' ?></strong>
                <?php if (in_array($payment['status'], ['paid', 'waiting'], true)): ?>
                    &middot; <?= e($methods[$payment['method']] ?? $payment['method']) ?> &middot; <?= tanggal($payment['paid_at']) ?>
                <?php endif; ?>
            </p>
            <?php if ($payment['status'] === 'rejected'): ?>
                <p class="text-danger small mt-2 mb-0">Alasan penolakan: <?= e($payment['reject_reason'] ?: '-') ?>. Kirim ulang bukti pembayaran sebelum batas waktu.</p>
            <?php endif; ?>
        </section>

        <?php if ($cancel): ?>
        <section class="card p-4 mb-3">
            <h5>Pembatalan <?= statusBadge($cancel['status']) ?></h5>
            <p class="mb-1">Alasan: <?= e($cancel['reason']) ?></p>
            <p class="mb-1">Refund: <?= rupiah($cancel['refund_amount']) ?></p>
            <?php if ($cancel['staff_note']): ?><p class="mb-0">Catatan staff: <?= e($cancel['staff_note']) ?></p><?php endif; ?>
        </section>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <?php if ($view !== 'cancelled'): ?>
        <section class="card p-4 mb-3 text-center">
            <div class="qr-dummy mx-auto" aria-hidden="true">
                <?php for ($i = 0; $i < 144; $i++): ?>
                    <span class="<?= hexdec($hash[$i % 64]) + $i % 3 > 8 ? 'on' : '' ?>"></span>
                <?php endfor; ?>
            </div>
            <p class="small mt-2 mb-0">QR dummy</p>
        </section>
        <section class="card p-4 mb-3">
            <h5>Checklist Serah Terima</h5>
            <?php foreach ($checklist as $item): ?>
                <p class="mb-1">&#9744; <?= e($item) ?></p>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>

        <div class="d-grid gap-2 no-print">
            <?php if ($view === 'pending' && in_array($payment['status'], ['pending', 'rejected'], true)): ?>
                <a class="btn btn-travana" href="<?= url('user/payment.php?code=' . $code) ?>">Bayar Sekarang</a>
            <?php endif; ?>
            <button class="btn btn-sand" type="button" onclick="window.print()">Cetak</button>
            <?php if ($canCancel): ?>
                <a class="btn btn-outline-danger" href="<?= url('user/cancellation.php?booking=' . (int) $booking['id']) ?>">Ajukan Pembatalan</a>
            <?php endif; ?>
            <a class="btn btn-outline-travana" href="<?= url('user/history.php') ?>">Kembali ke Riwayat</a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
