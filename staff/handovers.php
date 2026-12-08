<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('staff', 'admin');

// Booking yang sudah dibayar (confirmed) atau selesai, beserta catatan serah terima terakhir
$search = query('q');
$like   = '%' . addcslashes($search, '%_\\') . '%';
$stmt = $pdo->prepare(
    "SELECT b.id, b.booking_code, b.booking_type, b.start_date, b.end_date, b.status,
            COALESCE(NULLIF(b.guest_name, ''), u.name) AS name,
            (SELECT COUNT(*) FROM handovers h WHERE h.booking_id = b.id AND h.handover_type = 'check_out') AS taken,
            (SELECT COUNT(*) FROM handovers h WHERE h.booking_id = b.id AND h.handover_type = 'return') AS returned
     FROM bookings b JOIN users u ON u.id = b.user_id
     WHERE b.status IN ('confirmed', 'completed')
       AND (? = '' OR b.booking_code LIKE ? OR u.name LIKE ? OR b.guest_name LIKE ?)
     ORDER BY b.start_date DESC, b.id DESC"
);
$stmt->execute([$search, $like, $like, $like]);
$bookings = $stmt->fetchAll();

$history = $pdo->query(
    "SELECT h.*, b.booking_code, s.name AS staff_name FROM handovers h
     JOIN bookings b ON b.id = h.booking_id LEFT JOIN users s ON s.id = h.staff_id
     WHERE h.handover_date IS NOT NULL ORDER BY h.id DESC LIMIT 20"
)->fetchAll();

$pageTitle = 'Serah Terima'; $activePage = 'handovers'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<p>Catat pengambilan dan pengembalian. Jika perlengkapan kamar rusak/hilang, isi nilai ganti rugi yang harus dibayar penyewa.</p>
<form class="d-flex flex-wrap gap-2 mb-3" method="get">
    <input class="form-control w-auto flex-grow-1" type="search" name="q" value="<?= e($search) ?>" maxlength="100"
           placeholder="Cari kode booking atau nama penyewa" aria-label="Cari booking">
    <button class="btn btn-travana" type="submit">Cari</button>
    <?php if ($search !== ''): ?><a class="btn btn-sand" href="handovers.php">Reset</a><?php endif; ?>
    <?= exportLink('staff/export.php', 'handovers') ?>
</form>
<?php foreach ($bookings as $b): ?>
<div class="card p-3 mb-3">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
        <h5 class="mb-0"><?= e($b['booking_code']) ?> <?= statusBadge($b['status']) ?></h5>
        <span class="small"><?= e($b['name']) ?> &middot; <?= $b['booking_type'] === 'glamping' ? 'Glamping' : 'Sewa alat' ?>
            &middot; <?= tanggal($b['start_date']) ?> &ndash; <?= tanggal($b['end_date']) ?></span>
    </div>
    <?php if ($b['returned']): ?>
        <span class="badge bg-secondary align-self-start">Sudah dikembalikan</span>
    <?php else: ?>
    <form class="row g-2 align-items-end" method="post" action="<?= url('actions/handover-process.php') ?>">
        <?= csrfField() ?>
        <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
        <div class="col-md-2"><label class="form-label small">Jenis</label>
            <select class="form-select" name="handover_type">
                <?php if (!$b['taken']): ?><option value="check_out">Pengambilan</option><?php endif; ?>
                <option value="return">Pengembalian</option>
            </select></div>
        <div class="col-md-2"><label class="form-label small">Kondisi</label>
            <select class="form-select" name="item_condition">
                <option value="good">Baik</option><option value="damaged">Rusak</option><option value="lost">Hilang</option>
            </select></div>
        <div class="col-md-2"><label class="form-label small">Ganti rugi (Rp)</label>
            <input class="form-control" type="number" min="0" step="1000" name="compensation" value="0"></div>
        <div class="col-md-4"><label class="form-label small">Catatan</label>
            <input class="form-control" name="notes" maxlength="500" placeholder="Contoh: tenda sobek di sisi kiri"></div>
        <div class="col-md-2 d-grid"><button class="btn btn-travana" type="submit">Catat</button></div>
    </form>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$bookings): ?><div class="alert alert-light"><?= $search !== '' ? 'Tidak ada booking yang cocok.' : 'Belum ada booking yang dikonfirmasi.' ?></div><?php endif; ?>

<h4 class="mt-4">Catatan terakhir</h4>
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Waktu</th><th>Kode</th><th>Jenis</th><th>Kondisi</th><th>Ganti rugi</th><th>Staff</th><th>Catatan</th></tr></thead>
    <tbody>
    <?php foreach ($history as $h): ?>
        <tr><td><?= e($h['handover_date']) ?></td><td><?= e($h['booking_code']) ?></td>
            <td><?= $h['handover_type'] === 'return' ? 'Pengembalian' : 'Pengambilan' ?></td>
            <td><?= e($h['item_condition']) ?></td><td><?= rupiah($h['compensation'] ?? 0) ?></td>
            <td><?= e($h['staff_name'] ?? '-') ?></td><td><?= e($h['notes']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
