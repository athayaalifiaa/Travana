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

$articles = $pdo->query(
    "SELECT title, slug, content, image FROM articles ORDER BY created_at DESC, id DESC LIMIT 3"
)->fetchAll();

$locations = $pdo->query(
    "SELECT DISTINCT location FROM destinations WHERE status = 'active' ORDER BY location"
)->fetchAll();

$reasons = [
    ['<svg viewBox="0 0 64 64" width="64" height="64" fill="none" stroke="#253F35" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="32" cy="32" r="30" fill="#D7C9A9" stroke="none"/><path d="M12 46 32 18l20 28zM32 31l-8 15M32 31l8 15M9 46h46"/></svg>', 'Lokasi Pilihan',   'Destinasi glamping di tengah alam.'],
    ['<svg viewBox="0 0 64 64" width="64" height="64" fill="none" stroke="#253F35" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="32" cy="32" r="30" fill="#D7C9A9" stroke="none"/><circle cx="32" cy="32" r="18"/><path d="m40 24-5 11-11 5 5-11zM32 14v4M32 46v4"/></svg>', 'Booking Mudah',    'Pilih tanggal, cek ketersediaan, dan pesan.'],
    ['<svg viewBox="0 0 64 64" width="64" height="64" fill="none" stroke="#253F35" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="32" cy="32" r="30" fill="#D7C9A9" stroke="none"/><path d="M26 20a6 6 0 0 1 12 0M23 22h18M25 22l-3 22h20l-3-22M20 48h24M32 29c-5 6-3 10 0 10s5-4 0-10z"/></svg>', 'Pilihan Asuransi', 'Perlindungan jika rencana menginap batal.'],
];

$pageTitle  = 'Home';
$activePage = 'home';
include __DIR__ . '/../includes/header.php';
?>
<!-- 1. Hero -->
<section class="hero text-center" style="--hero-image: url('<?= url('assets/images/hero.jpg') ?>')">
    <div class="container">
        <h1>Find Your Next Adventure.</h1>
        <p class="lead mb-4">Booking glamping di tengah alam dengan mudah.</p>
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

<?php include __DIR__ . '/../includes/home-story.php'; ?>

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

<!-- 6. Why Travana -->
<section class="bg-white">
    <div class="container section text-center">
        <h2 class="mb-4">Kenapa Travana?</h2>
        <div class="row g-4">
            <?php foreach ($reasons as [$icon, $title, $text]): ?>
            <div class="col-md-4">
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
