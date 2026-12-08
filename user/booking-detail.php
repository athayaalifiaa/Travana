<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
expireBookings($pdo);
requireRole('user');

$stmt = $pdo->prepare('SELECT * FROM bookings WHERE booking_code = ? AND user_id = ?');
$stmt->execute([query('code'), $_SESSION['user_id']]);
$booking = $stmt->fetch();
if (!$booking) {
    redirect('user/history.php');
}

$stmt = $pdo->prepare(
    "SELECT d.name AS destination, rt.name AS room, r.room_number
     FROM booking_details bd
     JOIN rooms r ON r.id = bd.item_id
     JOIN room_types rt ON rt.id = r.room_type_id
     JOIN destinations d ON d.id = rt.destination_id
     WHERE bd.booking_id = ? AND bd.item_type = 'room'"
);
$stmt->execute([$booking['id']]);
$items = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT checklist FROM handovers WHERE booking_id = ? ORDER BY id LIMIT 1');
$stmt->execute([$booking['id']]);
$checklist = array_map('trim', explode(',', $stmt->fetchColumn() ?: 'Kunci tenda, Kasur, Selimut, Lampu'));

$hash = hash('sha256', $booking['booking_code']);

$pageTitle = 'Detail Booking'; $activePage = 'history'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card p-4">
            <h4><?= e($booking['booking_code']) ?></h4>
            <p><?= statusBadge($booking['status']) ?></p>
            <?php if ($booking['status'] === 'pending'): ?>
                <p><a class="btn btn-travana" href="<?= url('user/payment.php?code=' . urlencode($booking['booking_code'])) ?>">Bayar Sekarang</a></p>
            <?php endif; ?>
            <?php foreach ($items as $item): ?>
                <p class="mb-1"><?= e($item['destination']) ?> &middot; <?= e($item['room']) ?> (<?= e($item['room_number']) ?>)</p>
            <?php endforeach; ?>
            <p class="mb-1">Pemesan: <?= e($booking['guest_name'] ?: $_SESSION['name']) ?></p>
            <p class="mb-1">Dipesan: <?= tanggal($booking['created_at']) ?></p>
            <p class="mb-1">Menginap: <?= tanggal($booking['start_date']) ?> - <?= tanggal($booking['end_date']) ?></p>
            <p class="mb-3">Total: <strong><?= rupiah($booking['total_price']) ?></strong></p>
            <h5>Checklist serah terima</h5>
            <?php foreach ($checklist as $i => $item): ?>
                <div class="form-check"><input class="form-check-input" type="checkbox" id="c<?= $i ?>"><label class="form-check-label" for="c<?= $i ?>"><?= e($item) ?></label></div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card p-4 text-center">
            <div class="qr-dummy mx-auto" aria-hidden="true">
                <?php for ($i = 0; $i < 144; $i++): ?>
                    <span class="<?= hexdec($hash[$i % 64]) + $i % 3 > 8 ? 'on' : '' ?>"></span>
                <?php endfor; ?>
            </div>
            <p class="small mt-2 mb-0">QR dummy</p>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
