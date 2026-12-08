<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('staff', 'admin');

$bookings = $pdo->query(
    "SELECT b.*, u.name,
            (SELECT p.status FROM payments p WHERE p.booking_id = b.id AND p.payment_type = 'payment' ORDER BY p.id LIMIT 1) AS pay_status
     FROM bookings b JOIN users u ON u.id = b.user_id ORDER BY b.id DESC"
)->fetchAll();

$pageTitle = 'Transaksi'; $activePage = 'transactions'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Kode</th><th>Penyewa</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($bookings as $b): ?>
        <tr><td><?= e($b['booking_code']) ?></td><td><?= e($b['name']) ?></td>
            <td><?= tanggal($b['start_date']) ?> - <?= tanggal($b['end_date']) ?></td>
            <td><?= rupiah($b['total_price']) ?></td><td><?= statusBadge($b['status']) ?></td>
            <td>
            <?php
            $next = $b['status'] === 'pending' ? ['confirmed', 'Konfirmasi']
                  : ($b['status'] === 'confirmed' && $b['end_date'] <= date('Y-m-d') ? ['completed', 'Selesai'] : null);
            if ($next && $next[0] === 'confirmed' && in_array($b['pay_status'], ['waiting', 'rejected'], true)): ?>
                <span class="small">Menunggu verifikasi admin</span>
            <?php elseif ($next): ?>
                <form method="post" action="<?= url('actions/booking-status.php') ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                    <input type="hidden" name="status" value="<?= $next[0] ?>">
                    <button class="btn btn-sm btn-travana" type="submit"><?= $next[1] ?></button>
                </form>
            <?php endif; ?>
            </td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
