<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('user');
expireBookings($pdo);

$stmt = $pdo->prepare('SELECT * FROM bookings WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

$today = date('Y-m-d');
$active = array_filter($bookings, function ($b) use ($today) {
    return in_array($b['status'], ['pending', 'confirmed'], true) && $b['end_date'] >= $today;
});
$done = array_filter($bookings, function ($b) use ($today) {
    return $b['status'] === 'completed' || ($b['status'] === 'confirmed' && $b['end_date'] < $today);
});
usort($active, function ($a, $b) {
    return strcmp($a['start_date'], $b['start_date']);
});

$stmt = $pdo->prepare('SELECT name, email, phone FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$hour     = (int) date('H');
$greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));

$pageTitle = 'Dashboard'; $activePage = 'dashboard'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<!-- 1. Welcome -->
<section class="card welcome p-4 mb-4">
    <h2 class="h4 mb-1"><?= $greeting ?>, <?= e($user['name']) ?>!</h2>
    <p class="mb-0">Siap untuk petualangan berikutnya?</p>
</section>

<!-- 2. Statistik -->
<div class="row g-3 mb-4">
    <?php foreach (['Total booking' => count($bookings), 'Booking aktif' => count($active), 'Booking selesai' => count($done)] as $label => $value): ?>
    <div class="col-sm-4">
        <div class="card p-3 h-100"><span class="small"><?= $label ?></span><span class="h3 mb-0"><?= $value ?></span></div>
    </div>
    <?php endforeach; ?>
</div>

<!-- 3. Booking aktif -->
<section class="mb-4">
    <h4>Booking Aktif</h4>
    <?php if (!$active): ?>
        <div class="alert alert-light">Belum ada booking aktif.</div>
    <?php endif; ?>
    <div class="row g-3">
        <?php foreach ($active as $b): ?>
        <?php $code = urlencode($b['booking_code']); ?>
        <div class="col-md-6">
            <div class="card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <strong class="text-break"><?= e($b['booking_code']) ?></strong>
                    <?= $b['status'] === 'pending'
                        ? '<span class="badge bg-warning text-dark">Menunggu pembayaran</span>'
                        : '<span class="badge bg-success">Dikonfirmasi</span>' ?>
                </div>
                <p class="mb-1"><?= tanggal($b['start_date']) ?> - <?= tanggal($b['end_date']) ?></p>
                <p class="fw-semibold"><?= rupiah($b['total_price']) ?></p>
                <div class="d-flex gap-2 mt-auto">
                    <?php if ($b['status'] === 'pending' && $b['booking_type'] === 'glamping'): ?>
                        <a class="btn btn-sm btn-travana" href="<?= url('user/payment.php?code=' . $code) ?>">Bayar Sekarang</a>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-sand" href="<?= url('user/booking-detail.php?code=' . $code) ?>">Detail</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- 4. Booking terbaru -->
<section class="mb-4">
    <h4>Booking Terbaru</h4>
    <?php bookingTable(array_slice($bookings, 0, 5)); ?>
</section>

<div class="row g-3">
    <!-- 5. Quick access -->
    <div class="col-md-6">
        <section class="card p-4 h-100">
            <h5>Akses Cepat</h5>
            <div class="d-grid gap-2">
                <a class="btn btn-travana" href="<?= url('public/destinations.php') ?>">Cari Destinasi</a>
                <a class="btn btn-sand" href="<?= url('user/history.php') ?>">Riwayat Booking</a>
            </div>
        </section>
    </div>
    <!-- 6. Profil -->
    <div class="col-md-6">
        <section class="card p-4 h-100">
            <h5>Profil Saya</h5>
            <p class="mb-1 text-break"><?= e($user['email']) ?></p>
            <p class="mb-3"><?= e($user['phone']) ?></p>
            <a class="btn btn-outline-travana mt-auto" href="<?= url('user/profile.php') ?>">Pengaturan Akun</a>
        </section>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
