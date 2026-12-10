<?php
$role = $_SESSION['role'] ?? 'user';

$staffMenu = [
    'transactions'  => ['Transaksi',      'staff/transactions.php'],
    'cancellations' => ['Pembatalan',     'staff/cancellations.php'],
    'handovers'     => ['Serah Terima',   'staff/handovers.php'],
    'rooms'         => ['Kelola Kamar',   'staff/rooms.php'],
    'articles'      => ['Kelola Artikel', 'staff/articles.php'],
];

$menus = [
    'user' => [
        'dashboard'    => ['Dashboard',            'user/dashboard.php'],
        'booking'      => ['Booking Saya',         'user/booking.php'],
        'history'      => ['Riwayat Booking',      'user/history.php'],
        'cancellation' => ['Pengajuan Pembatalan', 'user/cancellation.php'],
        'profile'      => ['Profil Saya',          'user/profile.php'],
    ],
    'staff' => ['dashboard' => ['Dashboard', 'staff/dashboard.php']] + $staffMenu,
    'admin' => [
        'dashboard'     => ['Dashboard',           'admin/admin-dashboard.php'],
        'destinations'  => ['Manage Destinations', 'admin/destinations.php'],
        'bookings'      => ['Manage Bookings',     'admin/bookings.php'],
        'payments'      => ['Manage Payments',     'admin/payments.php'],
        'profile'       => ['Admin Profile',       'admin/profile.php'],
        // Menu tambahan yang sudah berfungsi
        'transactions'  => ['Transaksi',           'staff/transactions.php'],
        'cancellations' => ['Pembatalan',          'staff/cancellations.php'],
        'users'         => ['Kelola Akun',         'admin/users.php'],
        'logs'          => ['Audit Staff',         'admin/activity-logs.php'],
        'messages'      => ['Pesan Masuk',         'admin/messages.php'],
        'reports'       => ['Laporan &amp; Export',    'admin/reports.php'],
    ] + $staffMenu,
];
?>
<aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar">
    <div class="sidebar-inner">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <a class="brand brand-with-logo" href="<?= url('public/index.php') ?>">
                <img class="brand-logo" src="<?= url('assets/images/logo-mark.png') ?>" width="44" height="44" alt="">
                <img class="brand-wordmark" src="<?= url('assets/images/wordmark-light.png') ?>" height="24" alt="Travana">
            </a>
            <button class="btn-close btn-close-white d-lg-none" type="button" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
        </div>
        <p class="small opacity-75 mb-3"><?= e($_SESSION['name'] ?? '') ?> &middot; <?= e(ucfirst($role)) ?></p>
        <nav class="nav flex-column">
            <?php foreach ($menus[$role] as $key => [$label, $path]): ?>
            <?php if (!is_file(__DIR__ . '/../' . $path)) continue; ?>
            <a class="nav-link <?= $activePage === $key ? 'active' : '' ?>" href="<?= url($path) ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <form class="mt-4" method="post" action="<?= url($role === 'user' ? 'actions/logout.php' : 'actions/admin-logout.php') ?>">
            <?= csrfField() ?>
            <button class="btn btn-sand w-100" type="submit">Logout</button>
        </form>
    </div>
</aside>
