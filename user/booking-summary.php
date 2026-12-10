<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('public/destinations.php');
}
verifyCsrf();

$id       = (int) post('id');
$typeId   = (int) post('room_type');
$checkin  = post('checkin');
$checkout = post('checkout');
$guests   = (int) post('guests');
$qty      = (int) post('qty');
$name     = post('name');
$email    = post('email');
$phone    = post('phone');
$insId    = (int) post('insurance');

$editUrl = 'user/checkout.php?' . http_build_query([
    'id' => $id, 'room_type' => $typeId, 'checkin' => $checkin,
    'checkout' => $checkout, 'guests' => $guests, 'qty' => $qty,
]);

$stmt = $pdo->prepare(
    "SELECT d.name AS destination, d.location, d.image, rt.name AS room, rt.capacity, rt.price_per_night
     FROM room_types rt JOIN destinations d ON d.id = rt.destination_id
     WHERE rt.id = ? AND d.id = ? AND d.status = 'active'"
);
$stmt->execute([$typeId, $id]);
$room = $stmt->fetch();

$error = validateStay($checkin, $checkout, $guests, $qty);
if (!$error && ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 100 || !preg_match('/^[0-9+\- ]{8,20}$/', $phone))) {
    $error = 'Data pemesan belum lengkap atau tidak valid.';
}
if (!$error && (!$room || $guests > $room['capacity'] * $qty
    || $qty > count(availableRooms($pdo, $typeId, $checkin, $checkout)))) {
    $error = 'Kamar tidak tersedia untuk pilihan tersebut.';
}

// Disimpan agar isian tidak hilang saat kembali ke form
flash('old', ['name' => $name, 'email' => $email, 'phone' => $phone, 'insurance' => $insId]);
if ($error) {
    flash('error', $error);
    redirect($editUrl);
}

$insurance = null;
if ($insId > 0) {
    $stmt = $pdo->prepare("SELECT id, name, price FROM insurance WHERE id = ? AND status = 'active'");
    $stmt->execute([$insId]);
    $insurance = $stmt->fetch() ?: null;
}
$night    = nights($checkin, $checkout);
$subtotal = $room['price_per_night'] * $night * $qty;
$fee      = $insurance ? $insurance['price'] : 0;

$pageTitle  = 'Ringkasan Booking';
$activePage = 'destinations';
include __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url('public/index.php') ?>">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= e(url($editUrl)) ?>">Booking</a></li>
            <li class="breadcrumb-item active" aria-current="page">Ringkasan</li>
        </ol>
    </nav>
    <h1 class="mb-4">Ringkasan Booking</h1>

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="card mb-3 overflow-hidden">
                <img class="card-photo" src="<?= imageUrl($room['image']) ?>" alt="<?= e($room['destination']) ?>">
                <div class="card-body">
                    <h4><?= e($room['destination']) ?></h4>
                    <p class="mb-1"><?= uiGlyph('pin') ?> <?= e($room['location']) ?></p>
                    <p class="mb-0">Tipe glamping: <strong><?= e($room['room']) ?></strong> (<?= $qty ?> kamar)</p>
                </div>
            </section>

            <section class="card p-3 mb-3">
                <h5>Detail Menginap</h5>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Check-in</dt><dd class="col-sm-8"><?= tanggal($checkin) ?></dd>
                    <dt class="col-sm-4">Check-out</dt><dd class="col-sm-8"><?= tanggal($checkout) ?></dd>
                    <dt class="col-sm-4">Durasi</dt><dd class="col-sm-8"><?= $night ?> malam</dd>
                    <dt class="col-sm-4">Pengunjung</dt><dd class="col-sm-8"><?= $guests ?> orang</dd>
                </dl>
            </section>

            <section class="card p-3">
                <h5>Data Pemesan</h5>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Nama</dt><dd class="col-sm-8 text-break"><?= e($name) ?></dd>
                    <dt class="col-sm-4">Email</dt><dd class="col-sm-8 text-break"><?= e($email) ?></dd>
                    <dt class="col-sm-4">No. telepon</dt><dd class="col-sm-8"><?= e($phone) ?></dd>
                </dl>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="card p-4 mb-3">
                <h5>Rincian Harga</h5>
                <div class="d-flex justify-content-between"><span>Harga kamar per malam</span><span><?= rupiah($room['price_per_night']) ?></span></div>
                <div class="d-flex justify-content-between"><span>Jumlah malam</span><span><?= $night ?></span></div>
                <div class="d-flex justify-content-between"><span>Jumlah kamar</span><span><?= $qty ?></span></div>
                <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= rupiah($subtotal) ?></span></div>
                <div class="d-flex justify-content-between"><span><?= $insurance ? e($insurance['name']) : 'Tanpa asuransi' ?></span><span><?= rupiah($fee) ?></span></div>
                <hr>
                <div class="d-flex justify-content-between h5 mb-0"><span>Total</span><span><?= rupiah($subtotal + $fee) ?></span></div>
            </section>

            <section class="card p-4 mb-3">
                <h5>Ketentuan Pembatalan</h5>
                <ul class="mb-0 ps-3">
                    <?php if ($insurance): ?>
                        <li>Batal lebih dari 3 hari sebelum menginap: refund penuh.</li>
                        <li>Batal 3 hari atau kurang: refund 50%.</li>
                    <?php else: ?>
                        <li>Tanpa asuransi, pembatalan tidak mendapat refund.</li>
                    <?php endif; ?>
                    <li>Pembatalan harus disetujui staff. Jika ditolak, booking tetap aktif.</li>
                    <li>Pembayaran dan refund hanya simulasi.</li>
                </ul>
            </section>

            <form class="card p-4" method="post" action="<?= url('actions/booking-process.php') ?>">
                <?= csrfField() ?>
                <?php foreach ([
                    'id' => $id, 'room_type' => $typeId, 'checkin' => $checkin, 'checkout' => $checkout,
                    'guests' => $guests, 'qty' => $qty, 'name' => $name, 'email' => $email,
                    'phone' => $phone, 'insurance' => $insId,
                ] as $field => $value): ?>
                    <input type="hidden" name="<?= $field ?>" value="<?= e((string) $value) ?>">
                <?php endforeach; ?>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="agree" required>
                    <label class="form-check-label" for="agree">Data sudah benar dan saya setuju dengan ketentuan.</label>
                </div>
                <button class="btn btn-travana mb-2" type="submit">Konfirmasi Booking</button>
                <a class="btn btn-sand" href="<?= e(url($editUrl)) ?>">Ubah Data</a>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
