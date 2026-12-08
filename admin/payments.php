<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('admin');
expireBookings($pdo);

// Hanya pembayaran yang sudah dikirim customer (bukan yang belum dibayar) yang dianggap transaksi
const PAYMENT_SCOPE = "p.payment_type = 'payment' AND p.status IN ('waiting', 'paid', 'rejected')";

$filters = ['all' => ['All Payments', null], 'pending' => ['Pending', 'waiting'], 'verified' => ['Verified', 'paid'], 'rejected' => ['Rejected', 'rejected']];
$filter  = isset($filters[query('status')]) ? query('status') : 'all';
$search  = query('q');
$page    = max(1, (int) query('page'));
$perPage = 10;

// B. Statistik
$row = $pdo->query(
    "SELECT COUNT(*) AS total, COALESCE(SUM(p.status = 'waiting'), 0) AS pending,
            COALESCE(SUM(p.status = 'paid'), 0) AS verified, COALESCE(SUM(p.status = 'rejected'), 0) AS rejected
     FROM payments p WHERE " . PAYMENT_SCOPE
)->fetch();
$counts = ['all' => (int) $row['total'], 'pending' => (int) $row['pending'], 'verified' => (int) $row['verified'], 'rejected' => (int) $row['rejected']];

// C & D. Pencarian, filter, dan tabel
$base = "SELECT p.id, p.method, COALESCE(p.paid_amount, p.amount) AS amount, p.paid_at, p.status,
                b.booking_code, COALESCE(NULLIF(b.guest_name, ''), u.name) AS customer, u.name AS account_name,
                COALESCE((SELECT d.name FROM booking_details bd
                          JOIN rooms r ON r.id = bd.item_id
                          JOIN room_types rt ON rt.id = r.room_type_id
                          JOIN destinations d ON d.id = rt.destination_id
                          WHERE bd.booking_id = b.id AND bd.item_type = 'room' ORDER BY bd.id LIMIT 1),
                         'Sewa Alat Camping') AS destination
         FROM payments p
         JOIN bookings b ON b.id = p.booking_id
         JOIN users u ON u.id = b.user_id
         WHERE " . PAYMENT_SCOPE;

$where  = [];
$params = [];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $clause = 't.booking_code LIKE ? OR t.customer LIKE ? OR t.account_name LIKE ? OR t.destination LIKE ?';
    array_push($params, $like, $like, $like, $like);
    // Payment ID bisa diketik "PAY-00012", "12", atau "00012"
    if (preg_match('/^(?:pay-?)?0*(\d+)$/i', $search, $m)) {
        $clause .= ' OR t.id = ?';
        $params[] = (int) $m[1];
    }
    $where[] = "($clause)";
}
if ($filters[$filter][1]) {
    $where[] = 't.status = ?';
    $params[] = $filters[$filter][1];
}
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM ($base) t" . $sqlWhere);
$stmt->execute($params);
$totalRows = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($totalRows / $perPage));
$page  = min($page, $pages);

$stmt = $pdo->prepare(
    "SELECT * FROM ($base) t" . $sqlWhere .
    " ORDER BY (t.status = 'waiting') DESC, t.paid_at DESC, t.id DESC LIMIT $perPage OFFSET " . ($page - 1) * $perPage
);
$stmt->execute($params);
$payments = $stmt->fetchAll();

function paymentsLink(array $override): string
{
    $params = array_filter(
        array_merge(['q' => query('q'), 'status' => query('status'), 'page' => query('page')], $override),
        fn($v) => $v !== '' && $v !== null && $v !== 'all' && $v !== 1 && $v !== '1'
    );
    return '?' . http_build_query($params);
}

$pageTitle = 'Manage Payments'; $activePage = 'payments'; $layout = 'dashboard'; $customTopbar = true;
include __DIR__ . '/../includes/header.php';
?>
<!-- A. Page header -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= url('admin/admin-dashboard.php') ?>">Dashboard</a></li>
        <li class="breadcrumb-item active" aria-current="page">Payments</li>
    </ol>
</nav>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-1">Manage Payments</h1>
        <p class="mb-4">Kelola dan verifikasi transaksi pembayaran pelanggan.</p>
    </div>
    <?= exportLink('admin/export.php', 'payments', ['q' => $search, 'status' => $filter]) ?>
</div>

<!-- B. Payment statistics -->
<?php statCards([
    'Total Transactions'   => $counts['all'],
    'Pending Verification' => $counts['pending'],
    'Verified Payments'    => $counts['verified'],
    'Rejected Payments'    => $counts['rejected'],
]); ?>

<!-- C. Search & filter -->
<form class="card p-3 mb-3" method="get">
    <input type="hidden" name="status" value="<?= e($filter) ?>">
    <div class="row g-2 align-items-center">
        <div class="col-md">
            <input class="form-control" type="search" name="q" value="<?= e($search) ?>" maxlength="100"
                   placeholder="Cari Payment ID, kode booking, nama customer, atau destinasi" aria-label="Cari pembayaran">
        </div>
        <div class="col-md-auto d-flex gap-2">
            <button class="btn btn-travana" type="submit">Cari</button>
            <?php if ($search !== ''): ?><a class="btn btn-sand" href="<?= e(paymentsLink(['q' => '', 'page' => ''])) ?>">Reset</a><?php endif; ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <?php foreach ($filters as $key => [$label]): ?>
            <a class="btn btn-sm <?= $filter === $key ? 'btn-travana' : 'btn-outline-travana' ?>"
               href="<?= e(paymentsLink(['status' => $key, 'page' => ''])) ?>"><?= e($label) ?> (<?= $counts[$key] ?>)</a>
        <?php endforeach; ?>
    </div>
</form>

<!-- D. Payment table -->
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr>
        <th>Payment ID</th><th>Booking Code</th><th>Customer</th><th>Destination</th>
        <th>Payment Method</th><th>Amount</th><th>Payment Date</th><th>Status</th><th>Action</th>
    </tr></thead>
    <tbody>
    <?php foreach ($payments as $p): ?>
        <tr>
            <td class="text-nowrap"><?= e(paymentCode((int) $p['id'])) ?></td>
            <td class="text-nowrap"><?= e($p['booking_code']) ?></td>
            <td><?= e($p['customer']) ?></td>
            <td><?= e($p['destination']) ?></td>
            <td><?= e(paymentMethodLabel($p['method'])) ?></td>
            <td class="text-nowrap"><?= rupiah($p['amount']) ?></td>
            <td class="text-nowrap"><?= $p['paid_at'] ? e(date('d/m/Y H:i', strtotime($p['paid_at']))) : '-' ?></td>
            <td><?= paymentBadge($p['status']) ?></td>
            <td><a class="btn btn-sm btn-travana text-nowrap" href="<?= url('admin/payment-detail.php?id=' . (int) $p['id']) ?>">View Detail</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$payments): ?>
        <tr><td colspan="9" class="text-center py-4">
            <?= $search !== '' || $filter !== 'all' ? 'Tidak ada transaksi yang cocok dengan pencarian atau filter.' : 'Belum ada transaksi pembayaran.' ?>
        </td></tr>
    <?php endif; ?>
    </tbody>
</table></div></div>

<?php if ($pages > 1): ?>
<nav class="mt-3" aria-label="Halaman">
    <ul class="pagination justify-content-center mb-0">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e(paymentsLink(['page' => $i])) ?>"><?= $i ?></a></li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
<p class="small mt-3 mb-0">Menampilkan <?= count($payments) ?> dari <?= $totalRows ?> transaksi.</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
