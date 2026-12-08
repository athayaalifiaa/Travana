<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

$one = function (string $sql) use ($pdo) { return $pdo->query($sql)->fetchColumn(); };

$monthly = $pdo->query(
    "SELECT SUBSTR(created_at, 1, 7) AS month, COUNT(*) AS total,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled
     FROM bookings GROUP BY SUBSTR(created_at, 1, 7) ORDER BY month DESC LIMIT 6"
)->fetchAll();
$monthly = array_reverse($monthly);

$usage = $pdo->query(
    "SELECT e.name, COALESCE(SUM(CASE WHEN b.status IN ('pending', 'confirmed', 'completed') THEN bd.quantity ELSE 0 END), 0) AS used
     FROM equipment e
     LEFT JOIN booking_details bd ON bd.item_id = e.id AND bd.item_type = 'equipment'
     LEFT JOIN bookings b ON b.id = bd.booking_id
     GROUP BY e.id, e.name ORDER BY e.id"
)->fetchAll();

$recent = $pdo->query(
    'SELECT b.*, u.name FROM bookings b JOIN users u ON u.id = b.user_id ORDER BY b.id DESC LIMIT 5'
)->fetchAll();

$pageTitle = 'Dashboard Admin'; $activePage = 'dashboard'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
statCards([
    'Total user'       => $one("SELECT COUNT(*) FROM users WHERE role = 'user'"),
    'Total staff'      => $one("SELECT COUNT(*) FROM users WHERE role = 'staff'"),
    'Total booking'    => $one('SELECT COUNT(*) FROM bookings'),
    'Pendapatan dummy' => rupiah($one(
        "SELECT COALESCE(SUM(CASE WHEN payment_type = 'refund' THEN -amount ELSE amount END), 0)
         FROM payments WHERE status IN ('paid', 'refunded')"
    )),
]);
?>
<div class="row g-4 mb-4">
    <div class="col-xl-6"><div class="card p-3"><h5>Booking dan pembatalan per bulan</h5><canvas id="monthlyChart"></canvas></div></div>
    <div class="col-xl-6"><div class="card p-3"><h5>Pemakaian alat (unit disewa)</h5><canvas id="usageChart"></canvas></div></div>
</div>
<h4>Transaksi terbaru</h4>
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Kode</th><th>Penyewa</th><th>Total</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $b): ?>
        <tr><td><?= e($b['booking_code']) ?></td><td><?= e($b['name']) ?></td><td><?= rupiah($b['total_price']) ?></td><td><?= statusBadge($b['status']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const monthly = <?= json_encode($monthly, JSON_HEX_TAG) ?>;
const usage = <?= json_encode($usage, JSON_HEX_TAG) ?>;
const options = { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } };
new Chart(document.getElementById('monthlyChart'), { type: 'bar', options, data: {
    labels: monthly.map((r) => r.month),
    datasets: [
        { label: 'Booking', data: monthly.map((r) => r.total), backgroundColor: '#526B56' },
        { label: 'Dibatalkan', data: monthly.map((r) => r.cancelled), backgroundColor: '#D7C9A9' }
    ]
} });
new Chart(document.getElementById('usageChart'), { type: 'bar', options, data: {
    labels: usage.map((r) => r.name),
    datasets: [{ label: 'Unit', data: usage.map((r) => r.used), backgroundColor: '#253F35' }]
} });
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
