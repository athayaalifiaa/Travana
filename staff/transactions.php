<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('staff', 'admin');
expireBookings($pdo);

$filters = ['all' => 'Semua', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
$filter  = isset($filters[query('status')]) ? query('status') : 'all';
$type    = in_array(query('type'), ['glamping', 'equipment'], true) ? query('type') : '';
$search  = query('q');
$page    = max(1, (int) query('page'));
$perPage = 15;

$where  = [];
$params = [];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(b.booking_code LIKE ? OR u.name LIKE ? OR b.guest_name LIKE ?)';
    array_push($params, $like, $like, $like);
}
if ($type !== '') {
    $where[] = 'b.booking_type = ?';
    $params[] = $type;
}
if ($filter !== 'all') {
    $where[] = 'b.status = ?';
    $params[] = $filter;
}
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings b JOIN users u ON u.id = b.user_id' . $sqlWhere);
$stmt->execute($params);
$totalRows = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($totalRows / $perPage));
$page  = min($page, $pages);

$stmt = $pdo->prepare(
    "SELECT b.*, COALESCE(NULLIF(b.guest_name, ''), u.name) AS name,
            (SELECT p.status FROM payments p WHERE p.booking_id = b.id AND p.payment_type = 'payment' ORDER BY p.id LIMIT 1) AS pay_status
     FROM bookings b JOIN users u ON u.id = b.user_id" . $sqlWhere .
    " ORDER BY b.id DESC LIMIT $perPage OFFSET " . ($page - 1) * $perPage
);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

function transactionsLink(array $override): string
{
    $params = array_filter(
        array_merge(['q' => query('q'), 'type' => query('type'), 'status' => query('status'), 'page' => query('page')], $override),
        fn($v) => $v !== '' && $v !== null && $v !== 'all' && $v !== 1 && $v !== '1'
    );
    return '?' . http_build_query($params);
}

$pageTitle = 'Transaksi'; $activePage = 'transactions'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<form class="card p-3 mb-3" method="get">
    <input type="hidden" name="status" value="<?= e($filter) ?>">
    <div class="row g-2 align-items-center">
        <div class="col-md">
            <input class="form-control" type="search" name="q" value="<?= e($search) ?>" maxlength="100"
                   placeholder="Cari kode booking atau nama penyewa" aria-label="Cari transaksi">
        </div>
        <div class="col-md-auto">
            <select class="form-select" name="type" aria-label="Jenis transaksi">
                <option value="">Semua jenis</option>
                <option value="glamping" <?= $type === 'glamping' ? 'selected' : '' ?>>Glamping</option>
                <option value="equipment" <?= $type === 'equipment' ? 'selected' : '' ?>>Sewa alat</option>
            </select>
        </div>
        <div class="col-md-auto d-flex gap-2">
            <button class="btn btn-travana" type="submit">Cari</button>
            <?php if ($search !== '' || $type !== ''): ?><a class="btn btn-sand" href="<?= e(transactionsLink(['q' => '', 'type' => '', 'page' => ''])) ?>">Reset</a><?php endif; ?>
            <?= exportLink('staff/export.php', 'bookings', ['q' => $search, 'type' => $type, 'status' => $filter]) ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <?php foreach ($filters as $key => $label): ?>
            <a class="btn btn-sm <?= $filter === $key ? 'btn-travana' : 'btn-outline-travana' ?>"
               href="<?= e(transactionsLink(['status' => $key, 'page' => ''])) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</form>

<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Kode</th><th>Penyewa</th><th>Jenis</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($bookings as $b): ?>
        <tr><td class="text-nowrap"><?= e($b['booking_code']) ?></td><td><?= e($b['name']) ?></td>
            <td><?= $b['booking_type'] === 'glamping' ? 'Glamping' : 'Sewa alat' ?></td>
            <td class="text-nowrap"><?= tanggal($b['start_date']) ?> - <?= tanggal($b['end_date']) ?></td>
            <td class="text-nowrap"><?= rupiah($b['total_price']) ?></td><td><?= statusBadge($b['status']) ?></td>
            <td>
            <?php
            $next = $b['status'] === 'pending' ? ['confirmed', 'Konfirmasi']
                  : ($b['status'] === 'confirmed' && $b['end_date'] <= date('Y-m-d') ? ['completed', 'Selesai'] : null);
            if ($next && $next[0] === 'confirmed' && $b['pay_status'] !== 'paid'): ?>
                <span class="small">Menunggu pembayaran terverifikasi</span>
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
    <?php if (!$bookings): ?>
        <tr><td colspan="7" class="text-center py-4">
            <?= $search !== '' || $type !== '' || $filter !== 'all' ? 'Tidak ada transaksi yang cocok dengan pencarian atau filter.' : 'Belum ada transaksi.' ?>
        </td></tr>
    <?php endif; ?>
    </tbody>
</table></div></div>

<?php if ($pages > 1): ?>
<nav class="mt-3" aria-label="Halaman">
    <ul class="pagination justify-content-center mb-0">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e(transactionsLink(['page' => $i])) ?>"><?= $i ?></a></li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
<p class="small mt-3 mb-0">Menampilkan <?= count($bookings) ?> dari <?= $totalRows ?> transaksi.</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
