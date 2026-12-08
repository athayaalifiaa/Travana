<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

$pageTitle = 'Manage Destinations'; $activePage = 'destinations'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="card p-4">
    <p>Halaman ini belum dibuat.</p>
    <div><a class="btn btn-travana" href="<?= url('admin/admin-dashboard.php') ?>">Kembali ke Dashboard</a></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
