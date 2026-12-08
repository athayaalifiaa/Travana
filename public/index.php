<?php
require_once __DIR__ . '/../config/database.php';

$destinations = $pdo->query(
    "SELECT d.id, d.name, d.location, MIN(rt.price_per_night) AS price
     FROM destinations d
     JOIN room_types rt ON rt.destination_id = d.id
     WHERE d.status = 'active'
     GROUP BY d.id, d.name, d.location
     LIMIT 3"
)->fetchAll();

$pageTitle  = 'Home';
$activePage = 'home';
include __DIR__ . '/../includes/header.php';
?>
<section class="hero text-center">
    <div class="container">
        <h1>Find Your Next Adventure.</h1>
        <p class="lead mb-4">Booking glamping dan sewa perlengkapan camping dalam satu tempat.</p>
        <a class="btn btn-sand btn-lg" href="<?= url('public/destinations.php') ?>">Lihat Destinasi</a>
    </div>
</section>

<section class="container py-5">
    <h2 class="mb-4">Rekomendasi Glamping</h2>
    <div class="row g-4">
        <?php foreach ($destinations as $d): ?>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5><?= e($d['name']) ?></h5>
                    <p class="mb-2"><?= e($d['location']) ?></p>
                    <p class="fw-semibold">Rp<?= number_format((float) $d['price'], 0, ',', '.') ?> / malam</p>
                    <a class="btn btn-travana" href="<?= url('public/destination-detail.php?id=' . (int) $d['id']) ?>">Lihat Detail</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
