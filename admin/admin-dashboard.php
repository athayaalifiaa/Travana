<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('admin');
expireBookings($pdo);

$one = function (string $sql, array $params = []) use ($pdo) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
};

// ===== Statistik =====
$paid    = (float) $one("SELECT COALESCE(SUM(COALESCE(paid_amount, amount)), 0) FROM payments WHERE payment_type = 'payment' AND status = 'paid'");
$refunds = (float) $one("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_type = 'refund' AND status = 'refunded'");
$pendingBookings      = (int) $one("SELECT COUNT(*) FROM bookings WHERE status = 'pending'");
$pendingPayments      = (int) $one("SELECT COUNT(*) FROM payments WHERE payment_type = 'payment' AND status = 'waiting'");
$pendingCancellations = (int) $one("SELECT COUNT(*) FROM cancellations WHERE status = 'pending'");

$stats = [
    'Total Destinations' => [(int) $one("SELECT COUNT(*) FROM destinations WHERE status = 'active'"), 'Jumlah destinasi aktif'],
    'Total Bookings'     => [(int) $one('SELECT COUNT(*) FROM bookings'), 'Glamping dan sewa alat'],
    'Pending Bookings'   => [$pendingBookings, 'Menunggu konfirmasi'],
    'Total Revenue'      => [rupiah($paid - $refunds), 'Pembayaran terverifikasi dikurangi refund'],
];

// ===== Grafik 6 bulan terakhir =====
$monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = mktime(0, 0, 0, (int) date('n') - $i, 1, (int) date('Y'));
    $months[date('Y-m', $ts)] = $monthNames[(int) date('n', $ts) - 1];
}
$since = array_key_first($months) . '-01';

$monthly = array_fill_keys(array_keys($months), 0);
$stmt = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total FROM bookings WHERE created_at >= ? GROUP BY ym");
$stmt->execute([$since]);
foreach ($stmt->fetchAll() as $row) {
    if (isset($monthly[$row['ym']])) {
        $monthly[$row['ym']] = (int) $row['total'];
    }
}
$cancelled = array_fill_keys(array_keys($months), 0);
$stmt = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total FROM cancellations WHERE created_at >= ? GROUP BY ym");
$stmt->execute([$since]);
foreach ($stmt->fetchAll() as $row) {
    if (isset($cancelled[$row['ym']])) {
        $cancelled[$row['ym']] = (int) $row['total'];
    }
}

// ===== Destinasi populer dan pemakaian alat =====
$popular = $pdo->query(
    "SELECT d.name, COUNT(DISTINCT bd.booking_id) AS total
     FROM booking_details bd
     JOIN bookings b ON b.id = bd.booking_id AND b.status <> 'cancelled'
     JOIN rooms r ON r.id = bd.item_id
     JOIN room_types rt ON rt.id = r.room_type_id
     JOIN destinations d ON d.id = rt.destination_id
     WHERE bd.item_type = 'room'
     GROUP BY d.id, d.name ORDER BY total DESC, d.name LIMIT 5"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$roomUsage = $pdo->query(
    "SELECT rt.name, SUM(bd.quantity) AS total
     FROM booking_details bd
     JOIN bookings b ON b.id = bd.booking_id AND b.status <> 'cancelled'
     JOIN rooms r ON r.id = bd.item_id
     JOIN room_types rt ON rt.id = r.room_type_id
     WHERE bd.item_type = 'room'
     GROUP BY rt.id, rt.name ORDER BY total DESC, rt.name LIMIT 5"
)->fetchAll(PDO::FETCH_KEY_PAIR);

// ===== Booking terbaru =====
$recent = $pdo->query(
    "SELECT b.id, b.booking_code, b.booking_type, b.start_date, b.total_price, b.status,
            COALESCE(NULLIF(b.guest_name, ''), u.name) AS customer,
            COALESCE((SELECT d.name FROM booking_details bd
                      JOIN rooms r ON r.id = bd.item_id
                      JOIN room_types rt ON rt.id = r.room_type_id
                      JOIN destinations d ON d.id = rt.destination_id
                      WHERE bd.booking_id = b.id AND bd.item_type = 'room' ORDER BY bd.id LIMIT 1), 'Sewa Alat Camping') AS destination
     FROM bookings b JOIN users u ON u.id = b.user_id ORDER BY b.id DESC LIMIT 5"
)->fetchAll();

$notifications = [];
if ($pendingPayments)      $notifications[] = [$pendingPayments . ' pembayaran menunggu verifikasi', url('admin/payments.php?status=pending')];
if ($pendingBookings)      $notifications[] = [$pendingBookings . ' booking menunggu konfirmasi', url('admin/bookings.php?status=pending')];
if ($pendingCancellations) $notifications[] = [$pendingCancellations . ' pengajuan pembatalan baru', url('staff/cancellations.php?status=pending')];

$pageTitle = 'Dashboard'; $activePage = 'dashboard'; $layout = 'dashboard'; $customTopbar = true;
include __DIR__ . '/../includes/header.php';
?>
<!-- B. Topbar -->
<header class="card p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h1 class="h4 mb-0">Dashboard</h1>
            <span class="small">Welcome Back, <?= e($_SESSION['name']) ?></span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="dropdown">
                <button class="btn btn-sand position-relative" type="button" data-bs-toggle="dropdown" aria-label="Notifikasi">
                    <?= uiGlyph('bell') ?>
                    <?php if ($notifications): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= count($notifications) ?></span>
                    <?php endif; ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php foreach ($notifications as [$text, $link]): ?>
                        <li><a class="dropdown-item" href="<?= e($link) ?>"><?= e($text) ?></a></li>
                    <?php endforeach; ?>
                    <?php if (!$notifications): ?><li><span class="dropdown-item-text">Tidak ada notifikasi baru</span></li><?php endif; ?>
                </ul>
            </div>
            <a class="d-flex align-items-center gap-2 text-decoration-none" href="<?= url('admin/profile.php') ?>">
                <span class="avatar avatar-sm" aria-hidden="true"><?= e(strtoupper(substr($_SESSION['name'], 0, 1))) ?></span>
                <span><?= e($_SESSION['name']) ?></span>
            </a>
            <form method="post" action="<?= url('actions/admin-logout.php') ?>" class="m-0">
                <?= csrfField() ?>
                <button class="btn btn-sand" type="submit">Logout</button>
            </form>
        </div>
    </div>
</header>

<!-- C. Statistics overview -->
<div class="row g-3 mb-4">
    <?php foreach ($stats as $label => [$value, $note]): ?>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <span class="small"><?= e($label) ?></span>
            <span class="h3 mb-1"><?= e((string) $value) ?></span>
            <span class="small text-muted"><?= e($note) ?></span>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <!-- D. Booking overview -->
    <div class="col-xl-8">
        <section class="card p-3 h-100">
            <h5>Booking Overview</h5>
            <canvas id="bookingChart" aria-label="Grafik booking dan pembatalan per bulan" role="img"></canvas>
        </section>
    </div>
    <!-- F. Popular destinations & room usage -->
    <div class="col-xl-4">
        <section class="card p-3 h-100">
            <h5>Popular Destinations</h5>
            <?php foreach ($popular as $name => $total): ?>
                <div class="d-flex justify-content-between small"><span><?= e($name) ?></span><span><?= (int) $total ?> booking</span></div>
                <div class="progress mb-3" style="height: 8px">
                    <div class="progress-bar bar-sage" style="width: <?= round($total / max($popular) * 100) ?>%"></div>
                </div>
            <?php endforeach; ?>
            <?php if (!$popular): ?><p class="small mb-3">Belum ada booking glamping.</p><?php endif; ?>

            <h5 class="mt-2">Pemakaian Kamar</h5>
            <?php foreach ($roomUsage as $name => $total): ?>
                <div class="d-flex justify-content-between small"><span><?= e($name) ?></span><span><?= (int) $total ?> kamar</span></div>
                <div class="progress mb-3" style="height: 8px">
                    <div class="progress-bar bar-sage" style="width: <?= round($total / max($roomUsage) * 100) ?>%"></div>
                </div>
            <?php endforeach; ?>
            <?php if (!$roomUsage): ?><p class="small mb-0">Belum ada pemakaian kamar.</p><?php endif; ?>
        </section>
    </div>
</div>

<!-- E. Recent bookings -->
<section class="card p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <h5 class="mb-0">Recent Bookings</h5>
        <?= exportLink('admin/export.php', 'bookings') ?>
    </div>
    <div class="table-responsive">
        <table class="table align-middle text-nowrap mb-0">
            <thead><tr><th>Booking Code</th><th>Customer</th><th>Destination</th><th>Check-in</th><th>Total Payment</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $i => $b): ?>
                <tr>
                    <td><?= e($b['booking_code']) ?></td><td><?= e($b['customer']) ?></td><td><?= e($b['destination']) ?></td>
                    <td><?= tanggal($b['start_date']) ?></td><td><?= rupiah($b['total_price']) ?></td><td><?= statusBadge($b['status']) ?></td>
                    <td>
                        <?php if ($b['booking_type'] === 'glamping'): ?>
                            <a class="btn btn-sm btn-outline-travana" href="<?= url('admin/booking-detail.php?id=' . (int) $b['id']) ?>">View Detail</a>
                        <?php else: ?>
                            <a class="btn btn-sm btn-outline-travana" href="<?= url('staff/transactions.php?q=' . urlencode($b['booking_code'])) ?>">Lihat Transaksi</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recent): ?><tr><td colspan="7" class="text-center py-4">Belum ada booking.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- G. Quick actions -->
<section class="card p-3">
    <h5>Quick Actions</h5>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-travana" href="<?= url('admin/destination-add.php') ?>">Add New Destination</a>
        <a class="btn btn-sand" href="<?= url('admin/bookings.php') ?>">View All Bookings</a>
        <a class="btn btn-outline-travana" href="<?= url('admin/payments.php') ?>">Verify Payments</a>
        <a class="btn btn-outline-travana" href="<?= url('admin/reports.php') ?>">Laporan &amp; Export</a>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('bookingChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_values($months)) ?>,
        datasets: [
            { label: 'Booking', data: <?= json_encode(array_values($monthly)) ?>, backgroundColor: '#526B56', borderRadius: 6 },
            { label: 'Pembatalan', data: <?= json_encode(array_values($cancelled)) ?>, backgroundColor: '#D7C9A9', borderRadius: 6 }
        ]
    },
    options: { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
