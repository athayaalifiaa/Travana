<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

$logs = $pdo->query(
    'SELECT l.*, u.name FROM staff_logs l JOIN users u ON u.id = l.staff_id ORDER BY l.id DESC LIMIT 100'
)->fetchAll();

$pageTitle = 'Audit Staff'; $activePage = 'logs'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Waktu</th><th>Nama</th><th>Aksi</th><th>Keterangan</th></tr></thead>
    <tbody>
    <?php foreach ($logs as $l): ?>
        <tr><td><?= e($l['created_at']) ?></td><td><?= e($l['name']) ?></td><td><?= e($l['action']) ?></td><td><?= e($l['description']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
