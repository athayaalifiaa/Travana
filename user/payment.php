<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('user');
expireBookings($pdo);

$stmt = $pdo->prepare(
    "SELECT b.*, p.id AS payment_id, p.status AS payment_status, p.expires_at, p.reject_reason
     FROM bookings b
     JOIN payments p ON p.booking_id = b.id AND p.payment_type = 'payment'
     WHERE b.booking_code = ? AND b.user_id = ?"
);
$stmt->execute([query('code'), $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    redirect('user/history.php');
}
if ($booking['status'] !== 'pending' || !in_array($booking['payment_status'], ['pending', 'rejected'], true)) {
    flash('error', $booking['status'] === 'cancelled'
        ? 'Booking sudah dibatalkan atau melewati batas pembayaran.'
        : ($booking['payment_status'] === 'waiting'
            ? 'Bukti pembayaran sudah dikirim dan sedang diverifikasi admin.'
            : 'Booking ini tidak menunggu pembayaran.'));
    redirect('user/booking-detail.php?code=' . urlencode($booking['booking_code']));
}
if (!$booking['expires_at']) {
    $booking['expires_at'] = date('Y-m-d H:i:s', time() + PAYMENT_MINUTES * 60);
    $pdo->prepare('UPDATE payments SET expires_at = ? WHERE id = ?')
        ->execute([$booking['expires_at'], $booking['payment_id']]);
}

$glamping = $booking['booking_type'] === 'glamping';
if ($glamping) {
    $stmt = $pdo->prepare(
        "SELECT d.name AS destination, rt.name AS room, bd.price, bd.subtotal, bd.quantity
         FROM booking_details bd
         JOIN rooms r ON r.id = bd.item_id
         JOIN room_types rt ON rt.id = r.room_type_id
         JOIN destinations d ON d.id = rt.destination_id
         WHERE bd.booking_id = ? AND bd.item_type = 'room'"
    );
} else {
    $stmt = $pdo->prepare(
        "SELECT 'Sewa Alat Camping' AS destination, e.name AS room, bd.price, bd.subtotal, bd.quantity
         FROM booking_details bd JOIN equipment e ON e.id = bd.item_id
         WHERE bd.booking_id = ? AND bd.item_type = 'equipment'"
    );
}
$stmt->execute([$booking['id']]);
$items = $stmt->fetchAll();

$insurances = $pdo->query("SELECT id, name, price FROM insurance WHERE status = 'active'")->fetchAll();
$roomTotal  = $booking['total_price'] - $booking['insurance_fee'];
$night      = nights($booking['start_date'], $booking['end_date']);
$seconds    = max(0, strtotime($booking['expires_at']) - time());
$va         = '8808' . str_pad((string) $booking['id'], 10, '0', STR_PAD_LEFT);
$hash       = hash('sha256', $booking['booking_code']);

$pageTitle  = 'Pembayaran';
$activePage = 'destinations';
include __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
    <!-- 1. Header dan breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url('public/index.php') ?>">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= url('public/destinations.php') ?>">Destinasi</a></li>
            <li class="breadcrumb-item"><a href="<?= url('user/booking.php') ?>">Booking</a></li>
            <li class="breadcrumb-item active" aria-current="page">Pembayaran</li>
        </ol>
    </nav>
    <h1 class="mb-1">Pembayaran</h1>
    <p><?= e($booking['booking_code']) ?> &middot; simulasi, tidak ada uang yang ditransfer</p>
    <?php if ($booking['payment_status'] === 'rejected'): ?>
        <div class="alert alert-danger"><strong>Pembayaran sebelumnya ditolak admin.</strong>
            <?= $booking['reject_reason'] ? 'Alasan: ' . e($booking['reject_reason']) . '.' : '' ?> Silakan kirim ulang bukti pembayaran yang benar.</div>
    <?php endif; ?>
    <?php if ($message = flash('error')): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endif; ?>

    <!-- 2. Countdown -->
    <div class="alert alert-warning d-flex justify-content-between align-items-center">
        <span>Selesaikan pembayaran sebelum <?= date('H:i', strtotime($booking['expires_at'])) ?> WIB</span>
        <strong class="h4 mb-0" id="countdown" data-seconds="<?= $seconds ?>"></strong>
    </div>

    <form id="paymentForm" method="post" enctype="multipart/form-data" action="<?= url('actions/payment-process.php') ?>" data-room="<?= (float) $roomTotal ?>">
        <?= csrfField() ?>
        <input type="hidden" name="code" value="<?= e($booking['booking_code']) ?>">
        <div class="row g-4">
            <div class="col-lg-7">
                <!-- 3. Ringkasan pesanan -->
                <section class="card p-4 mb-3">
                    <h5>Ringkasan Pesanan</h5>
                    <p class="mb-1"><strong><?= e($items[0]['destination'] ?? '-') ?></strong> &middot; <?= e($items[0]['room'] ?? '') ?></p>
                    <p class="mb-1"><?= $glamping ? 'Check-in' : 'Mulai sewa' ?>: <?= tanggal($booking['start_date']) ?></p>
                    <p class="mb-1"><?= $glamping ? 'Check-out' : 'Selesai sewa' ?>: <?= tanggal($booking['end_date']) ?></p>
                    <?php if ($glamping): ?><p class="mb-1">Jumlah tamu: <?= (int) $booking['guests'] ?> orang</p><?php endif; ?>
                    <p class="mb-0">Total pembayaran: <strong data-total><?= rupiah($booking['total_price']) ?></strong></p>
                </section>

                <?php if ($glamping): ?>
                <section class="card p-4 mb-3">
                    <h5>Asuransi Pembatalan</h5>
                    <select class="form-select mb-2" name="insurance" aria-label="Asuransi">
                        <option value="" data-price="0">Tanpa asuransi</option>
                        <?php foreach ($insurances as $ins): ?>
                        <option value="<?= (int) $ins['id'] ?>" data-price="<?= (float) $ins['price'] ?>" <?= $booking['insurance_id'] == $ins['id'] ? 'selected' : '' ?>>
                            <?= e($ins['name']) ?> (+<?= rupiah($ins['price']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="small mb-0">Dengan asuransi: batal lebih dari 3 hari sebelum menginap mendapat refund penuh, 3 hari atau kurang mendapat refund 50%.</p>
                </section>
                <?php endif; ?>

                <!-- 4. Metode pembayaran -->
                <section class="card p-4">
                    <h5>Metode Pembayaran</h5>
                    <?php foreach (['bank_transfer' => 'Transfer Bank', 'ewallet' => 'E-Wallet', 'qris' => 'QRIS'] as $value => $label): ?>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="method_pay" id="<?= $value ?>" value="<?= $value ?>" <?= $value === 'bank_transfer' ? 'checked' : '' ?> required>
                        <label class="form-check-label" for="<?= $value ?>"><?= $label ?></label>
                    </div>
                    <?php endforeach; ?>
                    <div class="alert alert-light border mb-0" data-method="bank_transfer">Virtual account dummy: <strong><?= $va ?></strong></div>
                    <div class="alert alert-light border mb-0" data-method="ewallet" hidden>Nomor e-wallet dummy: <strong>0812-0000-0000</strong></div>
                    <div class="text-center" data-method="qris" hidden>
                        <div class="qr-dummy mx-auto" aria-hidden="true">
                            <?php for ($i = 0; $i < 144; $i++): ?>
                                <span class="<?= hexdec($hash[$i % 64]) + $i % 3 > 8 ? 'on' : '' ?>"></span>
                            <?php endfor; ?>
                        </div>
                        <p class="small mb-0">QRIS dummy</p>
                    </div>
                </section>

                <section class="card p-4 mt-3">
                    <h5>Bukti Pembayaran</h5>
                    <p class="small">Unggah screenshot atau foto bukti transfer. Pembayaran dikonfirmasi setelah diverifikasi admin.</p>
                    <label class="form-label" for="transferAmount">Nominal yang dibayarkan</label>
                    <div class="input-group mb-3">
                        <span class="input-group-text">Rp</span>
                        <input class="form-control" type="number" id="transferAmount" name="transfer_amount" min="1" step="1" value="<?= (int) $booking['total_price'] ?>" required>
                    </div>
                    <label class="form-label" for="proof">File bukti (JPG, PNG, WEBP, atau PDF, maks. 2 MB)</label>
                    <input class="form-control" type="file" id="proof" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                </section>
            </div>

            <div class="col-lg-5">
                <!-- 5. Rincian pembayaran -->
                <section class="card p-4">
                    <h5>Rincian Pembayaran</h5>
                    <div class="d-flex justify-content-between">
                        <?php if ($glamping): ?>
                        <span><?= rupiah($items[0]['price'] ?? 0) ?> &times; <?= $night ?> malam &times; <?= count($items) ?> kamar</span>
                        <?php else: ?>
                        <span><?= rupiah($items[0]['price'] ?? 0) ?> &times; <?= $night ?> hari &times; <?= (int) ($items[0]['quantity'] ?? 1) ?> unit</span>
                        <?php endif; ?>
                        <span><?= rupiah($roomTotal) ?></span>
                    </div>
                    <?php if ($glamping): ?>
                    <div class="d-flex justify-content-between"><span>Biaya asuransi</span><span id="insuranceFee"><?= rupiah($booking['insurance_fee']) ?></span></div>
                    <?php endif; ?>
                    <hr>
                    <div class="d-flex justify-content-between h5 mb-3"><span>Total</span><span data-total><?= rupiah($booking['total_price']) ?></span></div>
                    <!-- 6. Tombol bayar -->
                    <button class="btn btn-travana btn-lg" type="submit">Kirim Bukti Pembayaran</button>
                </section>
            </div>
        </div>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
