<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('admin');
expireBookings($pdo);

$stmt = $pdo->prepare(
    "SELECT b.*, u.name AS account_name, u.email AS account_email, u.phone AS account_phone
     FROM bookings b JOIN users u ON u.id = b.user_id
     WHERE b.id = ? AND b.booking_type = 'glamping'"
);
$stmt->execute([(int) query('id')]);
$b = $stmt->fetch();
if (!$b) {
    flash('error', 'Booking tidak ditemukan.');
    redirect('admin/bookings.php');
}

$stmt = $pdo->prepare(
    "SELECT bd.price, bd.subtotal, r.room_number, rt.name AS room, d.name AS destination, d.location
     FROM booking_details bd
     JOIN rooms r ON r.id = bd.item_id
     JOIN room_types rt ON rt.id = r.room_type_id
     JOIN destinations d ON d.id = rt.destination_id
     WHERE bd.booking_id = ? AND bd.item_type = 'room' ORDER BY bd.id"
);
$stmt->execute([$b['id']]);
$items = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, method, status, paid_at, reject_reason, COALESCE(paid_amount, amount) AS reported FROM payments WHERE booking_id = ? AND payment_type = 'payment' ORDER BY id LIMIT 1");
$stmt->execute([$b['id']]);
$pay = $stmt->fetch() ?: ['id' => 0, 'method' => '', 'status' => 'pending', 'paid_at' => null, 'reject_reason' => null, 'reported' => 0];

// Aturan Travana: konfirmasi booking hanya setelah pembayaran terverifikasi (Manage Payments)
$payOk      = $pay['status'] === 'paid';
$canConfirm = $b['status'] === 'pending' && $payOk;
$canReject  = $b['status'] === 'pending';
$canFinish  = $b['status'] === 'confirmed' && $b['end_date'] <= date('Y-m-d');
$payHint = [
    'pending'  => 'Customer belum membayar.',
    'waiting'  => 'Pembayaran menunggu verifikasi di Manage Payments.',
    'rejected' => 'Pembayaran ditolak, menunggu customer mengirim ulang bukti.',
][$pay['status']] ?? '';

$pageTitle = 'Booking Detail'; $activePage = 'bookings'; $layout = 'dashboard'; $customTopbar = true;
include __DIR__ . '/../includes/header.php';
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= url('admin/admin-dashboard.php') ?>">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= url('admin/bookings.php') ?>">Bookings</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($b['booking_code']) ?></li>
    </ol>
</nav>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1 text-break"><?= e($b['booking_code']) ?></h1>
        <p class="mb-0">Dipesan <?= e(date('d/m/Y H:i', strtotime($b['created_at']))) ?></p>
    </div>
    <span class="fs-6"><?= statusBadge($b['status']) ?></span>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="card p-4 mb-3">
            <h5>Customer</h5>
            <p class="mb-1"><strong><?= e($b['guest_name'] ?: $b['account_name']) ?></strong></p>
            <p class="mb-1 text-break"><?= e($b['guest_email'] ?: $b['account_email']) ?></p>
            <p class="mb-1"><?= e($b['guest_phone'] ?: $b['account_phone'] ?: '-') ?></p>
            <?php if ($b['guest_name'] && $b['guest_name'] !== $b['account_name']): ?>
                <p class="small mb-0">Akun pemesan: <?= e($b['account_name']) ?> (<?= e($b['account_email']) ?>)</p>
            <?php endif; ?>
        </section>

        <section class="card p-4 mb-3">
            <h5>Reservasi</h5>
            <?php if ($items): ?><p class="mb-1"><strong><?= e($items[0]['destination']) ?></strong> &middot; <?= e($items[0]['location']) ?></p><?php endif; ?>
            <?php foreach ($items as $i): ?>
                <p class="mb-1 small"><?= e($i['room']) ?> (<?= e($i['room_number']) ?>) &middot; <?= rupiah($i['price']) ?> / malam</p>
            <?php endforeach; ?>
            <hr>
            <div class="row g-2">
                <div class="col-6 col-md-3"><span class="small d-block">Check-in</span><?= tanggal($b['start_date']) ?></div>
                <div class="col-6 col-md-3"><span class="small d-block">Check-out</span><?= tanggal($b['end_date']) ?></div>
                <div class="col-6 col-md-3"><span class="small d-block">Durasi</span><?= nights($b['start_date'], $b['end_date']) ?> malam</div>
                <div class="col-6 col-md-3"><span class="small d-block">Guests</span><?= (int) $b['guests'] ?> orang</div>
            </div>
            <?php if ($b['status'] === 'cancelled' && $b['reject_reason']): ?>
                <div class="alert alert-danger mt-3 mb-0">Reservasi ditolak. Alasan: <?= e($b['reject_reason']) ?></div>
            <?php endif; ?>
        </section>

        <section class="card p-4 mb-3">
            <h5>Status Pembayaran</h5>
            <p class="mb-2"><?= paymentBadge($pay['status']) ?>
                <?php if ($pay['method'] && $pay['status'] !== 'pending'): ?> &middot; <?= e(paymentMethodLabel($pay['method'])) ?><?php endif; ?>
                <?php if ($pay['paid_at'] && $pay['status'] !== 'pending'): ?> &middot; <?= e(date('d/m/Y H:i', strtotime($pay['paid_at']))) ?><?php endif; ?></p>
            <?php foreach ($items as $i): ?>
                <div class="d-flex justify-content-between"><span><?= e($i['room']) ?></span><span><?= rupiah($i['subtotal']) ?></span></div>
            <?php endforeach; ?>
            <div class="d-flex justify-content-between"><span>Asuransi</span><span><?= rupiah($b['insurance_fee']) ?></span></div>
            <hr>
            <div class="d-flex justify-content-between h5 mb-2"><span>Total</span><span><?= rupiah($b['total_price']) ?></span></div>
            <?php if ($pay['status'] === 'rejected' && $pay['reject_reason']): ?><p class="small mb-2">Alasan penolakan pembayaran: <?= e($pay['reject_reason']) ?></p><?php endif; ?>
            <?php if ($pay['id'] && $pay['status'] !== 'pending'): ?>
                <a class="btn btn-sand btn-sm" href="<?= url('admin/payment-detail.php?id=' . (int) $pay['id']) ?>">Lihat di Manage Payments (<?= e(paymentCode((int) $pay['id'])) ?>)</a>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-lg-5">
        <?php if ($canReject || $canFinish): ?>
        <?php if ($canReject): ?>
        <section class="card p-4 mb-3">
            <h5>Confirm Booking</h5>
            <?php if (!$canConfirm): ?>
                <div class="alert alert-warning small">Booking belum bisa dikonfirmasi. <?= e($payHint) ?> Konfirmasi hanya bisa dilakukan setelah pembayaran berstatus Verified.</div>
            <?php else: ?>
                <p class="small">Pembayaran sudah terverifikasi. Konfirmasi untuk mengesahkan reservasi.</p>
            <?php endif; ?>
            <form method="post" action="<?= url('actions/booking-decision.php') ?>">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                <input type="hidden" name="decision" value="confirm">
                <button class="btn btn-travana w-100" type="submit" <?= $canConfirm ? '' : 'disabled' ?>
                        data-confirm="Konfirmasi booking <?= e($b['booking_code']) ?>?">Confirm Booking</button>
            </form>
        </section>
        <section class="card p-4 mb-3">
            <h5>Reject Booking</h5>
            <form method="post" action="<?= url('actions/booking-decision.php') ?>">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                <input type="hidden" name="decision" value="reject">
                <label class="form-label small" for="reason">Alasan penolakan (dilihat customer)</label>
                <textarea class="form-control mb-3" id="reason" name="reason" rows="3" minlength="5" maxlength="255" required
                          placeholder="Contoh: kamar sedang perawatan"></textarea>
                <button class="btn btn-outline-danger w-100" type="submit"
                        data-confirm="Tolak booking <?= e($b['booking_code']) ?>? Kamar akan dilepas<?= $payOk ? ' dan dibuat refund penuh' : '' ?>.">Reject Booking</button>
            </form>
        </section>
        <?php endif; ?>
        <?php if ($canFinish): ?>
        <section class="card p-4 mb-3">
            <h5>Selesaikan Reservasi</h5>
            <p class="small">Masa menginap sudah berakhir.</p>
            <form method="post" action="<?= url('actions/booking-decision.php') ?>">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                <input type="hidden" name="decision" value="complete">
                <button class="btn btn-travana w-100" type="submit" data-confirm="Tandai booking selesai?">Mark as Completed</button>
            </form>
        </section>
        <?php endif; ?>
        <?php else: ?>
        <section class="card p-4 mb-3">
            <h5>Status Reservasi</h5>
            <p class="mb-0"><?= statusBadge($b['status']) ?>
                <?= $b['status'] === 'confirmed' ? '<span class="small d-block mt-2">Dikonfirmasi. Bisa ditandai selesai setelah tanggal check-out.</span>' : '' ?></p>
        </section>
        <?php endif; ?>
    </div>
</div>
<div class="mt-4"><a class="btn btn-outline-travana" href="<?= url('admin/bookings.php') ?>">Kembali ke Bookings</a></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
