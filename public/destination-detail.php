<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
expireBookings($pdo);

$id = (int) query('id');
$stmt = $pdo->prepare("SELECT * FROM destinations WHERE id = ? AND status = 'active'");
$stmt->execute([$id]);
$destination = $stmt->fetch();

if (!$destination) {
    http_response_code(404);
    $pageTitle = 'Tidak ditemukan';
    include __DIR__ . '/../includes/header.php';
    echo '<div class="container section text-center"><h2>Destinasi tidak ditemukan</h2>'
       . '<a class="btn btn-travana" href="' . url('public/destinations.php') . '">Kembali ke Destinasi</a></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$checkin  = query('checkin');
$checkout = query('checkout');
if (!validDate($checkin) || !validDate($checkout) || $checkout <= $checkin || $checkin < date('Y-m-d')) {
    $checkin  = date('Y-m-d', strtotime('+1 day'));
    $checkout = date('Y-m-d', strtotime('+2 days'));
}
$guests = max(1, (int) query('guests') ?: 2);

// Tipe kamar beserta jumlah unit kosong pada tanggal terpilih
$stmt = $pdo->prepare(
    "SELECT rt.*,
            (SELECT COUNT(*) FROM rooms r
             WHERE r.room_type_id = rt.id AND r.status = 'available'
               AND NOT EXISTS (
                   SELECT 1 FROM booking_details bd
                   JOIN bookings b ON b.id = bd.booking_id
                   WHERE bd.item_type = 'room' AND bd.item_id = r.id
                     AND b.status IN ('pending', 'confirmed')
                     AND b.start_date < ? AND b.end_date > ?
               )) AS available
     FROM room_types rt
     WHERE rt.destination_id = ?
     ORDER BY rt.price_per_night"
);
$stmt->execute([$checkout, $checkin, $id]);
$roomTypes = $stmt->fetchAll();

$insurances = $pdo->query("SELECT id, name, price FROM insurance WHERE status = 'active'")->fetchAll();

$bookable = array_values(array_filter($roomTypes, function ($r) use ($guests) {
    return $r['available'] > 0 && $r['capacity'] >= $guests;
}));
$startPrice = $roomTypes ? $roomTypes[0]['price_per_night'] : 0;

$base    = pathinfo((string) $destination['image'], PATHINFO_FILENAME);
$gallery = [];
foreach ([2, 3] as $n) {
    if (is_file(__DIR__ . "/../assets/images/$base-$n.jpg")) {
        $gallery[] = "$base-$n.jpg";
    }
}
$facilities = array_filter(array_map('trim', explode(',', (string) $destination['facilities'])));
$mapQuery   = urlencode($destination['location']);

$pageTitle  = $destination['name'];
$activePage = 'destinations';
include __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
    <!-- 1. Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url('public/index.php') ?>">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= url('public/destinations.php') ?>">Destinasi</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($destination['name']) ?></li>
        </ol>
    </nav>

    <!-- 2. Header -->
    <h1 class="mb-1"><?= e($destination['name']) ?></h1>
    <p class="mb-3">
        <?= uiGlyph('pin') ?> <?= e($destination['location']) ?>
        <?php if (!empty($destination['rating'])): ?>
            &middot; <span class="rating">&#9733;</span> <?= e((string) $destination['rating']) ?> / 5
        <?php endif; ?>
    </p>

    <!-- 3. Gallery -->
    <div class="row g-2 mb-4">
        <div class="<?= $gallery ? 'col-md-8' : 'col-12' ?>">
            <img class="gallery-main" src="<?= imageUrl($destination['image']) ?>" alt="<?= e($destination['name']) ?>">
        </div>
        <?php if ($gallery): ?>
        <div class="col-md-4">
            <div class="row g-2">
                <?php foreach ($gallery as $i => $photo): ?>
                <div class="col-6 col-md-12">
                    <img class="gallery-side" src="<?= imageUrl($photo) ?>" alt="Foto <?= $i + 2 ?> <?= e($destination['name']) ?>">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <!-- 4. Overview -->
            <section class="mb-4">
                <h3>Tentang Tempat Ini</h3>
                <p><?= nl2br(e($destination['description'])) ?></p>
            </section>

            <!-- 5. Facilities -->
            <section class="mb-4">
                <h3>Fasilitas</h3>
                <div class="row g-2">
                    <?php foreach ($facilities as $f): ?>
                        <div class="col-6 col-md-4"><div class="facility">&#10003; <?= e(ucfirst($f)) ?></div></div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- 6. Accommodation -->
            <section class="mb-4">
                <h3>Pilihan Glamping</h3>
                <p class="small">Ketersediaan untuk <?= date('d/m/Y', strtotime($checkin)) ?> &ndash; <?= date('d/m/Y', strtotime($checkout)) ?></p>
                <?php foreach ($roomTypes as $room): ?>
                <div class="card mb-3 overflow-hidden">
                    <div class="row g-0">
                        <div class="col-sm-4"><img class="room-photo" src="<?= imageUrl($room['image']) ?>" alt="<?= e($room['name']) ?>"></div>
                        <div class="col-sm-8">
                            <div class="card-body">
                                <h5><?= e($room['name']) ?></h5>
                                <p class="mb-2"><?= e($room['description']) ?></p>
                                <p class="small mb-2">Kapasitas <?= (int) $room['capacity'] ?> tamu &middot;
                                    <?= $room['available'] > 0 ? (int) $room['available'] . ' unit tersedia' : 'Penuh' ?></p>
                                <p class="fw-semibold mb-0"><?= rupiah($room['price_per_night']) ?> / malam</p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </section>

            <!-- 7. Location -->
            <section class="mb-4">
                <h3>Lokasi</h3>
                <p><?= e($destination['address']) ?></p>
                <iframe class="map" src="https://maps.google.com/maps?q=<?= $mapQuery ?>&amp;output=embed" title="Peta lokasi" loading="lazy"></iframe>
            </section>
        </div>

        <!-- 8. Booking Panel -->
        <div class="col-lg-4">
            <form class="card p-4 booking-panel" id="booking" method="get" action="<?= url('user/checkout.php') ?>">
                <input type="hidden" name="id" value="<?= $id ?>">
                <p class="mb-3">Mulai <span class="h4"><?= rupiah($startPrice) ?></span> / malam</p>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label" for="checkin">Check-in</label>
                        <input class="form-control" type="date" id="checkin" name="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($checkin) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="checkout">Check-out</label>
                        <input class="form-control" type="date" id="checkout" name="checkout" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($checkout) ?>" required>
                    </div>
                </div>

                <label class="form-label" for="guests">Jumlah tamu</label>
                <input class="form-control mb-2" type="number" id="guests" name="guests" min="1" max="20" value="<?= $guests ?>" required>

                <button class="btn btn-sand mb-3" type="submit" formaction="<?= url('public/destination-detail.php') ?>">Cek Ketersediaan</button>

                <label class="form-label" for="room_type">Tipe glamping</label>
                <select class="form-select mb-2" id="room_type" name="room_type" <?= $bookable ? '' : 'disabled' ?>>
                    <?php foreach ($bookable as $room): ?>
                        <option value="<?= (int) $room['id'] ?>" data-price="<?= (float) $room['price_per_night'] ?>"><?= e($room['name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label class="form-label" for="insurance">Asuransi</label>
                <select class="form-select mb-3" id="insurance" name="insurance">
                    <option value="" data-price="0">Tanpa asuransi</option>
                    <?php foreach ($insurances as $ins): ?>
                        <option value="<?= (int) $ins['id'] ?>" data-price="<?= (float) $ins['price'] ?>"><?= e($ins['name']) ?> (<?= rupiah($ins['price']) ?>)</option>
                    <?php endforeach; ?>
                </select>

                <?php if ($bookable): ?>
                    <p class="d-flex justify-content-between"><span>Estimasi total</span><strong id="estimate">-</strong></p>
                    <button class="btn btn-travana" type="submit">Booking Sekarang</button>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">Tidak ada kamar yang cocok. Ubah tanggal atau jumlah tamu.</div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- 9. Information -->
    <section class="card p-4 mt-4">
        <h3>Ketentuan dan Kebijakan Reservasi</h3>
        <ul class="mb-0">
            <li>Tanggal check-out harus setelah tanggal check-in.</li>
            <li>Dengan asuransi, batal lebih dari 3 hari sebelum menginap mendapat refund penuh.</li>
            <li>Dengan asuransi, batal 3 hari atau kurang sebelum menginap mendapat refund 50%.</li>
            <li>Tanpa asuransi, berlaku kebijakan pembatalan standar.</li>
            <li>Pengajuan pembatalan diproses oleh staff. Jika ditolak, booking tetap aktif.</li>
            <li>Pembayaran dan refund hanya simulasi.</li>
        </ul>
    </section>
</div>

<div class="mobile-booking d-lg-none">
    <span><strong><?= rupiah($startPrice) ?></strong> / malam</span>
    <a class="btn btn-travana" href="#booking">Booking</a>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
