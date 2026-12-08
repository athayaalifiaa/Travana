<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('staff', 'admin');

$tabs = ['all' => 'Semua', 'pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
$filter = isset($tabs[query('status')]) ? query('status') : 'all';

$counts = array_fill_keys(array_keys($tabs), 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM cancellations GROUP BY status')->fetchAll() as $row) {
    $counts[$row['status']] = (int) $row['total'];
    $counts['all'] += (int) $row['total'];
}

$stmt = $pdo->prepare(
    "SELECT c.*, b.booking_code, u.name FROM cancellations c
     JOIN bookings b ON b.id = c.booking_id
     JOIN users u ON u.id = c.user_id
     WHERE (? = 'all' OR c.status = ?)
     ORDER BY CASE WHEN c.status = 'pending' THEN 0 ELSE 1 END, c.id DESC"
);
$stmt->execute([$filter, $filter]);
$requests = $stmt->fetchAll();

$pageTitle = 'Pembatalan'; $activePage = 'cancellations'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($tabs as $key => $label): ?>
            <a class="btn btn-sm <?= $filter === $key ? 'btn-travana' : 'btn-outline-travana' ?>"
               href="?status=<?= e($key) ?>"><?= e($label) ?> (<?= $counts[$key] ?>)</a>
        <?php endforeach; ?>
    </div>
    <?= exportLink('staff/export.php', 'cancellations', ['status' => $filter]) ?>
</div>
<?php
if (!$requests) echo '<div class="alert alert-light">Belum ada pengajuan.</div>';
foreach ($requests as $r): ?>
<div class="card p-3 mb-3">
    <h5><?= e($r['booking_code']) ?> <?= statusBadge($r['status']) ?></h5>
    <p class="mb-1"><?= e($r['name']) ?>: <?= e($r['reason']) ?></p>
    <p class="mb-2">Refund: <?= rupiah($r['refund_amount']) ?></p>
    <?php if ($r['status'] === 'pending'): ?>
    <form class="d-flex flex-wrap gap-2" method="post" action="<?= url('actions/cancellation-decision.php') ?>">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <input class="form-control w-auto flex-grow-1" name="note" placeholder="Catatan" maxlength="500">
        <button class="btn btn-travana" name="decision" value="approved">Setujui</button>
        <button class="btn btn-outline-danger" name="decision" value="rejected">Tolak</button>
    </form>
    <?php elseif ($r['staff_note']): ?>
        <p class="small mb-0">Catatan: <?= e($r['staff_note']) ?></p>
    <?php endif; ?>
</div>
<?php endforeach;
include __DIR__ . '/../includes/footer.php';
