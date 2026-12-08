<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('user');

$stmt = $pdo->prepare('SELECT * FROM bookings WHERE booking_code = ? AND user_id = ?');
$stmt->execute([query('code'), $_SESSION['user_id']]);
$booking = $stmt->fetch();
if (!$booking) {
    redirect('public/index.php');
}

$pageTitle = 'Booking Berhasil';
include __DIR__ . '/../includes/header.php';
?>
<div class="container section">
    <div class="card p-4 mx-auto auth-card">
        <h2>Booking Berhasil</h2>
        <p class="h5"><?= e($booking['booking_code']) ?></p>
        <p class="mb-1">Pemesan: <?= e($booking['guest_name']) ?></p>
        <p class="mb-1">Tanggal: <?= date('d/m/Y', strtotime($booking['start_date'])) ?> &ndash; <?= date('d/m/Y', strtotime($booking['end_date'])) ?></p>
        <p class="mb-1">Pengunjung: <?= (int) $booking['guests'] ?> orang</p>
        <p class="mb-1">Total: <strong><?= rupiah($booking['total_price']) ?></strong></p>
        <p>Status: <span class="badge bg-warning text-dark"><?= e($booking['status']) ?></span></p>
        <a class="btn btn-travana" href="<?= url('public/index.php') ?>">Kembali ke Home</a>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
