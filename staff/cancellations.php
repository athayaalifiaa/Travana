<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('staff', 'admin');

$requests = $pdo->query(
    "SELECT c.*, b.booking_code, u.name FROM cancellations c
     JOIN bookings b ON b.id = c.booking_id
     JOIN users u ON u.id = c.user_id
     ORDER BY CASE WHEN c.status = 'pending' THEN 0 ELSE 1 END, c.id DESC"
)->fetchAll();

$pageTitle = 'Pembatalan'; $activePage = 'cancellations'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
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
