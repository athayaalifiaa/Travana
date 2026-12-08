<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('user');

$stmt = $pdo->prepare(
    "SELECT * FROM bookings b
     WHERE user_id = ? AND status IN ('pending', 'confirmed') AND start_date > ?
       AND NOT EXISTS (SELECT 1 FROM cancellations c WHERE c.booking_id = b.id)
     ORDER BY start_date"
);
$stmt->execute([$_SESSION['user_id'], date('Y-m-d')]);
$eligible = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT c.*, b.booking_code FROM cancellations c JOIN bookings b ON b.id = c.booking_id
     WHERE c.user_id = ? ORDER BY c.id DESC'
);
$stmt->execute([$_SESSION['user_id']]);
$requests = $stmt->fetchAll();

$pageTitle = 'Pengajuan Pembatalan'; $activePage = 'cancellation'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<form class="card p-4 mb-4" method="post" action="<?= url('actions/cancellation-process.php') ?>">
    <?= csrfField() ?>
    <label class="form-label" for="booking_id">Booking</label>
    <select class="form-select mb-3" id="booking_id" name="booking_id" required>
        <option value="">Pilih booking</option>
        <?php foreach ($eligible as $b): ?>
            <option value="<?= (int) $b['id'] ?>" <?= (int) query('booking') === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['booking_code']) ?> (<?= tanggal($b['start_date']) ?>)</option>
        <?php endforeach; ?>
    </select>
    <label class="form-label" for="reason">Alasan</label>
    <textarea class="form-control mb-3" id="reason" name="reason" rows="3" maxlength="500" required></textarea>
    <button class="btn btn-travana" type="submit" data-confirm="Ajukan pembatalan booking ini?">Ajukan</button>
</form>
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Kode</th><th>Alasan</th><th>Status</th><th>Refund</th><th>Catatan staff</th></tr></thead>
    <tbody>
    <?php foreach ($requests as $r): ?>
        <tr><td><?= e($r['booking_code']) ?></td><td><?= e($r['reason']) ?></td><td><?= statusBadge($r['status']) ?></td>
            <td><?= rupiah($r['refund_amount']) ?></td><td><?= e($r['staff_note']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$requests): ?><tr><td colspan="5">Belum ada pengajuan.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
