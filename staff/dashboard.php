<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('staff', 'admin');
expireBookings($pdo);

$today = date('Y-m-d');
$one = function (string $sql, array $params = []) use ($pdo) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
};

$recent = $pdo->query(
    'SELECT b.*, u.name FROM bookings b JOIN users u ON u.id = b.user_id ORDER BY b.id DESC LIMIT 8'
)->fetchAll();

$pageTitle = 'Dashboard Staff'; $activePage = 'dashboard'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';

statCards([
    'Transaksi hari ini'   => $one('SELECT COUNT(*) FROM bookings WHERE DATE(created_at) = ?', [$today]),
    'Booking aktif'        => $one("SELECT COUNT(*) FROM bookings WHERE status IN ('pending', 'confirmed') AND end_date >= ?", [$today]),
    'Pembatalan menunggu'  => $one("SELECT COUNT(*) FROM cancellations WHERE status = 'pending'"),
    'Pendapatan dummy'     => rupiah($one(
        "SELECT COALESCE(SUM(CASE WHEN payment_type = 'refund' THEN -amount ELSE amount END), 0)
         FROM payments WHERE status IN ('paid', 'refunded')"
    )),
]);
?>
<div class="d-flex flex-wrap gap-2 mb-4">
    <a class="btn btn-travana" href="transactions.php">Transaksi</a>
    <a class="btn btn-travana" href="handovers.php">Serah Terima</a>
    <a class="btn btn-travana" href="cancellations.php">Pembatalan</a>
    <a class="btn btn-travana" href="equipment.php">Kelola Alat</a>
    <a class="btn btn-travana" href="rooms.php">Kelola Kamar</a>
    <a class="btn btn-travana" href="articles.php">Kelola Artikel</a>
    <form method="post" action="<?= url('actions/admin-logout.php') ?>" class="ms-auto m-0">
        <?= csrfField() ?>
        <button class="btn btn-sand" type="submit">Logout</button>
    </form>
</div>
<div class="d-flex flex-wrap align-items-center gap-2 mb-4">
    <span class="small">Unduh spreadsheet:</span>
    <?= exportLink('staff/export.php', 'bookings') ?>
    <?= exportLink('staff/export.php', 'handovers') ?>
    <?= exportLink('staff/export.php', 'equipment') ?>
</div>
<h4>Transaksi terbaru</h4>
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Kode</th><th>Penyewa</th><th>Jenis</th><th>Total</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $b): ?>
        <tr><td><?= e($b['booking_code']) ?></td><td><?= e($b['name']) ?></td>
            <td><?= $b['booking_type'] === 'glamping' ? 'Glamping' : 'Sewa alat' ?></td>
            <td><?= rupiah($b['total_price']) ?></td><td><?= statusBadge($b['status']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
