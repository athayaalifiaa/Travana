<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

// ===== DATA DUMMY (belum terhubung ke database) =====
$stats = [
    'Total Destinations' => ['12',           'Jumlah destinasi aktif'],
    'Total Bookings'     => ['128',          'Seluruh reservasi'],
    'Pending Bookings'   => ['9',            'Menunggu verifikasi'],
    'Total Revenue'      => ['Rp86.450.000', 'Total pendapatan'],
];
$monthly = ['Jul' => 14, 'Agu' => 22, 'Sep' => 18, 'Okt' => 21, 'Nov' => 27, 'Des' => 26];
$recent = [
    ['TRV-DEMO-0128', 'Nadia Putri',   'Pinus Hills Glamping', '2026-12-20', 850000,  'confirmed'],
    ['TRV-DEMO-0127', 'Raka Pratama',  'Lake View Camp',       '2026-12-19', 1150000, 'pending'],
    ['TRV-DEMO-0126', 'Sinta Maharani','Bromo Sunrise Camp',   '2026-12-15', 1200000, 'confirmed'],
    ['TRV-DEMO-0125', 'Dimas Saputra', 'Coral Beach Camp',     '2026-12-05', 1300000, 'completed'],
    ['TRV-DEMO-0124', 'Ayu Lestari',   'Pinus Hills Glamping', '2026-12-02', 700000,  'cancelled'],
];
$popular = ['Pinus Hills Glamping' => 46, 'Lake View Camp' => 35, 'Bromo Sunrise Camp' => 29, 'Coral Beach Camp' => 18];
$notifications = ['Booking baru TRV-DEMO-0127', 'Pembayaran menunggu verifikasi', 'Pengajuan pembatalan baru'];
// =====================================================

$pageTitle = 'Dashboard'; $activePage = 'dashboard'; $layout = 'dashboard'; $customTopbar = true;
include __DIR__ . '/../includes/header.php';
?>
<!-- B. Topbar -->
<header class="card p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h1 class="h4 mb-0">Dashboard</h1>
            <span class="small">Welcome Back, Admin</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="dropdown">
                <button class="btn btn-sand position-relative" type="button" data-bs-toggle="dropdown" aria-label="Notifikasi">
                    &#128276;
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= count($notifications) ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php foreach ($notifications as $note): ?>
                        <li><span class="dropdown-item-text"><?= e($note) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <a class="d-flex align-items-center gap-2 text-decoration-none" href="<?= url('admin/profile.php') ?>">
                <span class="avatar avatar-sm" aria-hidden="true"><?= e(strtoupper(substr($_SESSION['name'], 0, 1))) ?></span>
                <span><?= e($_SESSION['name']) ?></span>
            </a>
        </div>
    </div>
</header>

<!-- C. Statistics overview -->
<div class="row g-3 mb-4">
    <?php foreach ($stats as $label => [$value, $note]): ?>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <span class="small"><?= $label ?></span>
            <span class="h3 mb-1"><?= $value ?></span>
            <span class="small text-muted"><?= $note ?></span>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <!-- D. Booking overview -->
    <div class="col-xl-8">
        <section class="card p-3 h-100">
            <h5>Booking Overview</h5>
            <canvas id="bookingChart" aria-label="Grafik booking per bulan" role="img"></canvas>
        </section>
    </div>
    <!-- F. Popular destinations -->
    <div class="col-xl-4">
        <section class="card p-3 h-100">
            <h5>Popular Destinations</h5>
            <?php foreach ($popular as $name => $total): ?>
                <div class="d-flex justify-content-between small"><span><?= e($name) ?></span><span><?= $total ?> booking</span></div>
                <div class="progress mb-3" style="height: 8px">
                    <div class="progress-bar bar-sage" style="width: <?= round($total / max($popular) * 100) ?>%"></div>
                </div>
            <?php endforeach; ?>
        </section>
    </div>
</div>

<!-- E. Recent bookings -->
<section class="card p-3 mb-4">
    <h5>Recent Bookings</h5>
    <div class="table-responsive">
        <table class="table align-middle text-nowrap mb-0">
            <thead><tr><th>Booking Code</th><th>Customer</th><th>Destination</th><th>Check-in</th><th>Total Payment</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $i => [$code, $customer, $destination, $checkin, $total, $status]): ?>
                <tr>
                    <td><?= $code ?></td><td><?= e($customer) ?></td><td><?= e($destination) ?></td>
                    <td><?= tanggal($checkin) ?></td><td><?= rupiah($total) ?></td><td><?= statusBadge($status) ?></td>
                    <td><button class="btn btn-sm btn-outline-travana" type="button" data-bs-toggle="modal" data-bs-target="#booking<?= $i ?>">View Detail</button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php foreach ($recent as $i => [$code, $customer, $destination, $checkin, $total, $status]): ?>
<div class="modal fade" id="booking<?= $i ?>" tabindex="-1" aria-label="Detail <?= $code ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?= $code ?></h5>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-1">Customer: <?= e($customer) ?></p>
                <p class="mb-1">Destination: <?= e($destination) ?></p>
                <p class="mb-1">Check-in: <?= tanggal($checkin) ?></p>
                <p class="mb-1">Total Payment: <?= rupiah($total) ?></p>
                <p class="mb-0">Status: <?= statusBadge($status) ?></p>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- G. Quick actions -->
<section class="card p-3">
    <h5>Quick Actions</h5>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-travana" href="<?= url('admin/destinations.php?action=add') ?>">Add New Destination</a>
        <a class="btn btn-sand" href="<?= url('admin/bookings.php') ?>">View All Bookings</a>
        <a class="btn btn-outline-travana" href="<?= url('admin/payments.php') ?>">Verify Payments</a>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('bookingChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_keys($monthly)) ?>,
        datasets: [{ label: 'Booking', data: <?= json_encode(array_values($monthly)) ?>, backgroundColor: '#526B56', borderRadius: 6 }]
    },
    options: { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
