<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

$popular = $pdo->query(
    "SELECT d.id, d.name, d.location, d.facilities, d.image, MIN(rt.price_per_night) AS price,
            (SELECT COUNT(*) FROM booking_details bd
             JOIN rooms r ON r.id = bd.item_id AND bd.item_type = 'room'
             JOIN room_types t ON t.id = r.room_type_id
             WHERE t.destination_id = d.id) AS total_booking
     FROM destinations d
     JOIN room_types rt ON rt.destination_id = d.id
     WHERE d.status = 'active'
     GROUP BY d.id, d.name, d.location, d.facilities, d.image
     ORDER BY total_booking DESC, d.id
     LIMIT 3"
)->fetchAll();

$featured = $pdo->query(
    "SELECT rt.name, rt.description, rt.capacity, rt.price_per_night, rt.image,
            d.id AS destination_id, d.name AS destination
     FROM room_types rt
     JOIN destinations d ON d.id = rt.destination_id
     WHERE d.status = 'active'
     ORDER BY rt.price_per_night DESC
     LIMIT 3"
)->fetchAll();

$equipment = $pdo->query(
    "SELECT id, name, price_per_day, total_stock, image
     FROM equipment
     WHERE status = 'active' AND `condition` = 'good'
     ORDER BY id
     LIMIT 4"
)->fetchAll();

$articles = $pdo->query(
    "SELECT title, slug, content, image FROM articles ORDER BY created_at DESC, id DESC LIMIT 3"
)->fetchAll();

$locations = $pdo->query(
    "SELECT DISTINCT location FROM destinations WHERE status = 'active' ORDER BY location"
)->fetchAll();

$reasons = [
    ['&#127957;', 'Lokasi Pilihan',   'Destinasi glamping di tengah alam.'],
    ['&#128197;', 'Booking Mudah',    'Pilih tanggal, cek ketersediaan, dan pesan.'],
    ['&#127890;', 'Sewa Alat Lengkap','Tenda sampai peralatan memasak tersedia.'],
    ['&#128737;', 'Pilihan Asuransi', 'Perlindungan jika rencana menginap batal.'],
];

$pageTitle  = 'Home';
$activePage = 'home';
include __DIR__ . '/../includes/header.php';
?>
<!-- 1. Hero -->
<section class="hero text-center" style="--hero-image: url('<?= url('assets/images/hero.jpg') ?>')">
    <div class="container">
        <h1>Find Your Next Adventure.</h1>
        <p class="lead mb-4">Booking glamping dan sewa perlengkapan camping dalam satu tempat.</p>
        <a class="btn btn-sand btn-lg" href="<?= url('public/destinations.php') ?>">Jelajahi Destinasi</a>
    </div>
</section>

<!-- 2. Search -->
<section class="container search-box">
    <form class="card p-4" method="get" action="<?= url('public/destinations.php') ?>">
        <div class="row g-3 align-items-end">
            <div class="col-lg-3 col-md-6">
                <label class="form-label" for="location">Lokasi</label>
                <select class="form-select" id="location" name="location">
                    <option value="">Semua lokasi</option>
                    <?php foreach ($locations as $l): ?>
                        <option value="<?= e($l['location']) ?>"><?= e($l['location']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <label class="form-label" for="checkin">Check-in</label>
                <input class="form-control" type="date" id="checkin" name="checkin" min="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-lg-2 col-md-6">
                <label class="form-label" for="checkout">Check-out</label>
                <input class="form-control" type="date" id="checkout" name="checkout" min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
            </div>
            <div class="col-lg-2 col-md-6">
                <label class="form-label" for="guests">Jumlah tamu</label>
                <input class="form-control" type="number" id="guests" name="guests" min="1" max="20" value="2">
            </div>
            <div class="col-lg-3">
                <button class="btn btn-travana w-100" type="submit">Cari</button>
            </div>
        </div>
    </form>
</section>

<!-- 3. Popular Destinations -->
<section class="container section">
    <h2 class="mb-4">Destinasi Populer</h2>
    <div class="row g-4">
        <?php foreach ($popular as $d): ?>
            <div class="col-lg-4 col-md-6"><?php destinationCard($d); ?></div>
        <?php endforeach; ?>
    </div>
</section>

<!-- 4. Featured Glamping -->
<section class="bg-white">
    <div class="container section">
        <h2 class="mb-4">Rekomendasi Penginapan</h2>
        <div class="row g-4">
            <?php foreach ($featured as $room): ?>
            <div class="col-lg-4 col-md-6">
                <div class="card h-100 overflow-hidden">
                    <img class="card-photo" src="<?= imageUrl($room['image']) ?>" alt="<?= e($room['name']) ?>">
                    <div class="card-body d-flex flex-column">
                        <h5><?= e($room['name']) ?></h5>
                        <p class="small mb-2"><?= e($room['destination']) ?> &middot; <?= (int) $room['capacity'] ?> tamu</p>
                        <p><?= e($room['description']) ?></p>
                        <p class="fw-semibold mt-auto"><?= rupiah($room['price_per_night']) ?> / malam</p>
                        <a class="btn btn-travana" href="<?= url('public/destination-detail.php?id=' . (int) $room['destination_id']) ?>">Lihat Detail</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 5. Camping Equipment -->
<section class="container section">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h2 class="mb-0">Sewa Alat Camping</h2>
        <a href="<?= url('public/equipment.php') ?>">Lihat semua &rarr;</a>
    </div>
    <div class="row g-4">
        <?php foreach ($equipment as $item): ?>
        <div class="col-lg-3 col-sm-6">
            <div class="card h-100 overflow-hidden">
                <?php if ($item['image'] && is_file(__DIR__ . '/../assets/images/' . basename($item['image']))): ?>
                    <img class="card-photo" src="<?= imageUrl($item['image']) ?>" alt="<?= e($item['name']) ?>">
                <?php else: ?>
                    <div class="card-photo photo-empty">&#9978;</div>
                <?php endif; ?>
                <div class="card-body d-flex flex-column">
                    <h5><?= e($item['name']) ?></h5>
                    <p class="small">Stok total: <?= (int) $item['total_stock'] ?> unit</p>
                    <p class="fw-semibold mt-auto"><?= rupiah($item['price_per_day']) ?> / hari</p>
                    <a class="btn btn-travana" href="<?= url('public/equipment-detail.php?id=' . (int) $item['id']) ?>">Detail</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- 6. Why Travana -->
<section class="bg-white">
    <div class="container section text-center">
        <h2 class="mb-4">Kenapa Travana?</h2>
        <div class="row g-4">
            <?php foreach ($reasons as [$icon, $title, $text]): ?>
            <div class="col-lg-3 col-sm-6">
                <div class="why-icon"><?= $icon ?></div>
                <h5><?= $title ?></h5>
                <p class="mb-0"><?= $text ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 7. Travel Articles -->
<section class="container section">
    <h2 class="mb-4">Tips Camping dan Wisata</h2>
    <div class="row g-4">
        <?php foreach ($articles as $a): ?>
        <div class="col-lg-4 col-md-6">
            <div class="card h-100 overflow-hidden">
                <img class="card-photo" src="<?= imageUrl($a['image']) ?>" alt="<?= e($a['title']) ?>">
                <div class="card-body">
                    <h5><?= e($a['title']) ?></h5>
                    <p><?= e(excerpt($a['content'])) ?></p>
                    <a href="<?= url('public/article-detail.php?slug=' . urlencode($a['slug'])) ?>">Baca selengkapnya &rarr;</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- 8. CTA -->
<section class="container pb-5">
    <div class="cta text-center">
        <h2>Siap Berpetualang?</h2>
        <p class="mb-4">Pesan tempat glamping untuk liburan berikutnya.</p>
        <a class="btn btn-sand btn-lg" href="<?= url('public/destinations.php') ?>">Booking Sekarang</a>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; // 9. Footer ?>
