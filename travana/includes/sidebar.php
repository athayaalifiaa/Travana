<?php
$role = $_SESSION['role'] ?? 'user';

$staffMenu = [
    'transactions'  => ['Transaksi',      'staff/transactions.php'],
    'cancellations' => ['Pembatalan',     'staff/cancellations.php'],
    'handovers'     => ['Serah Terima',   'staff/handovers.php'],
    'equipment'     => ['Kelola Alat',    'staff/equipment.php'],
    'rooms'         => ['Kelola Kamar',   'staff/rooms.php'],
    'articles'      => ['Kelola Artikel', 'staff/articles.php'],
];

$menus = [
    'user' => [
        'dashboard'    => ['Dashboard',            'user/dashboard.php'],
        'booking'      => ['Booking Saya',         'user/booking.php'],
        'history'      => ['Riwayat Sewa',         'user/history.php'],
        'cancellation' => ['Pengajuan Pembatalan', 'user/cancellation.php'],
        'profile'      => ['Profil Saya',          'user/profile.php'],
    ],
    'staff' => ['dashboard' => ['Dashboard', 'staff/dashboard.php']] + $staffMenu,
    'admin' => ['dashboard' => ['Dashboard', 'admin/dashboard.php']] + $staffMenu + [
        'users'   => ['Kelola Akun',  'admin/users.php'],
        'staff'   => ['Kelola Staff', 'admin/staff.php'],
        'logs'    => ['Audit Staff',  'admin/activity-logs.php'],
        'reports' => ['Laporan',      'admin/reports.php'],
    ],
];
?>
<aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar">
    <div class="sidebar-inner">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <a class="brand" href="<?= url('public/index.php') ?>">travana.</a>
            <button class="btn-close btn-close-white d-lg-none" type="button" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
        </div>
        <p class="small opacity-75 mb-3"><?= e($_SESSION['name'] ?? '') ?> &middot; <?= e(ucfirst($role)) ?></p>
        <nav class="nav flex-column">
            <?php foreach ($menus[$role] as $key => [$label, $path]): ?>
            <?php if (!is_file(__DIR__ . '/../' . $path)) continue; ?>
            <a class="nav-link <?= $activePage === $key ? 'active' : '' ?>" href="<?= url($path) ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <form class="mt-4" method="post" action="<?= url('actions/logout.php') ?>">
            <?= csrfField() ?>
            <button class="btn btn-sand w-100" type="submit">Logout</button>
        </form>
    </div>
</aside>
