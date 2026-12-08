<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
expireBookings($pdo);

$code    = strtoupper(query('code'));
$contact = query('contact');
$booking = null;
$items   = [];
$error   = '';

if ($code !== '' || $contact !== '') {
    // Kode booking harus cocok dengan email atau nomor telepon pemesan
    $stmt = $pdo->prepare(
        "SELECT b.*, u.email AS user_email, u.phone AS user_phone FROM bookings b
         JOIN users u ON u.id = b.user_id
         WHERE b.booking_code = ?
           AND (LOWER(COALESCE(b.guest_email, u.email)) = LOWER(?) OR COALESCE(b.guest_phone, u.phone) = ?)"
    );
    $stmt->execute([$code, $contact, $contact]);
    $booking = $stmt->fetch();

    if (!$booking) {
        $error = 'Kode booking dan email/telepon tidak cocok.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT bd.item_type, bd.quantity, rt.name AS room, r.room_number, d.name AS destination, e.name AS equipment
             FROM booking_details bd
             LEFT JOIN rooms r ON r.id = bd.item_id AND bd.item_type = 'room'
             LEFT JOIN room_types rt ON rt.id = r.room_type_id
             LEFT JOIN destinations d ON d.id = rt.destination_id
             LEFT JOIN equipment e ON e.id = bd.item_id AND bd.item_type = 'equipment'
             WHERE bd.booking_id = ?"
        );
        $stmt->execute([$booking['id']]);
        $items = $stmt->fetchAll();

        $stmt = $pdo->prepare('SELECT checklist FROM handovers WHERE booking_id = ? ORDER BY id LIMIT 1');
        $stmt->execute([$booking['id']]);
        $glamping  = $booking['booking_type'] === 'glamping';
        $default   = $glamping ? 'Kunci tenda, Kasur, Selimut, Lampu' : 'Jumlah unit sesuai, Kondisi alat baik, Kelengkapan alat';
        $checklist = array_filter(array_map('trim', explode(',', $stmt->fetchColumn() ?: $default)));
        $hash      = hash('sha256', $booking['booking_code']);
    }
}

$pageTitle  = 'Cek Booking';
$activePage = 'check';
include __DIR__ . '/../includes/header.php';
?>
<div class="container py-5">
    <div class="mx-auto" style="max-width: 640px">
        <h1>Cek Status Booking</h1>
        <p>Masukkan kode booking dan email atau nomor telepon yang kamu pakai saat memesan.</p>
        <form class="card p-4 mb-4" method="get">
            <label class="form-label" for="code">Kode booking</label>
            <input class="form-control mb-2" id="code" name="code" value="<?= e($code) ?>" placeholder="TRV-20261208-XXXXXXXX" maxlength="30" required>
            <label class="form-label" for="contact">Email atau nomor telepon</label>
            <input class="form-control mb-3" id="contact" name="contact" value="<?= e($contact) ?>" maxlength="100" required>
            <button class="btn btn-travana" type="submit">Cek Booking</button>
        </form>

        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

        <?php if ($booking): ?>
        <div class="card p-4">
            <div class="d-flex justify-content-between align-items-start">
                <div><span class="small">Kode booking</span><h2 class="h4 text-break mb-0"><?= e($booking['booking_code']) ?></h2></div>
                <?= statusBadge($booking['status']) ?>
            </div>
            <hr>
            <p class="mb-1"><strong><?= $glamping ? 'Glamping' : 'Sewa Alat Camping' ?></strong></p>
            <?php foreach ($items as $i): ?>
                <p class="mb-1">
                    <?= $i['item_type'] === 'room'
                        ? e($i['destination']) . ' &middot; ' . e($i['room']) . ' (' . e($i['room_number']) . ')'
                        : e($i['equipment']) . ' &times; ' . (int) $i['quantity'] ?>
                </p>
            <?php endforeach; ?>
            <p class="mb-1"><?= tanggal($booking['start_date']) ?> &ndash; <?= tanggal($booking['end_date']) ?></p>
            <p class="mb-3">Total: <strong><?= rupiah($booking['total_price']) ?></strong></p>

            <?php if ($booking['status'] === 'confirmed'): ?>
                <h5><?= $glamping ? 'Checklist serah terima kamar' : 'Kartu pengambilan alat' ?></h5>
                <div class="qr-dummy mb-3" aria-label="QR dummy">
                    <?php for ($n = 0; $n < 144; $n++): ?>
                        <span class="<?= hexdec($hash[$n % 64]) + $n % 3 > 8 ? 'on' : '' ?>"></span>
                    <?php endfor; ?>
                </div>
                <ul class="mb-0">
                    <?php foreach ($checklist as $c): ?><li><?= e($c) ?></li><?php endforeach; ?>
                </ul>
            <?php elseif ($booking['status'] === 'pending'): ?>
                <div class="alert alert-warning mb-0">Menunggu pembayaran. Login untuk menyelesaikan pembayaran.</div>
            <?php elseif ($booking['status'] === 'cancelled'): ?>
                <div class="alert alert-secondary mb-0">Booking ini sudah dibatalkan.</div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
