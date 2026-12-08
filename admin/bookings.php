<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('admin');
expireBookings($pdo);

$filters = ['all' => 'All Bookings', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
$filter  = isset($filters[query('status')]) ? query('status') : 'all';
$search  = query('q');
$date    = validDate(query('date')) ? query('date') : '';
$page    = max(1, (int) query('page'));
$perPage = 10;

// B. Statistik (hanya booking glamping)
$row = $pdo->query(
    "SELECT COUNT(*) AS total, COALESCE(SUM(status = 'pending'), 0) AS pending, COALESCE(SUM(status = 'confirmed'), 0) AS confirmed,
            COALESCE(SUM(status = 'completed'), 0) AS completed, COALESCE(SUM(status = 'cancelled'), 0) AS cancelled
     FROM bookings WHERE booking_type = 'glamping'"
)->fetch();
$counts = ['all' => (int) $row['total'], 'pending' => (int) $row['pending'], 'confirmed' => (int) $row['confirmed'],
           'completed' => (int) $row['completed'], 'cancelled' => (int) $row['cancelled']];

// C & D. Pencarian, filter, tabel
$base = "SELECT b.id, b.booking_code, b.start_date, b.end_date, b.guests, b.total_price, b.status, DATE(b.created_at) AS booked_on,
                COALESCE(NULLIF(b.guest_name, ''), u.name) AS customer, u.name AS account_name,
                COALESCE((SELECT d.name FROM booking_details bd
                          JOIN rooms r ON r.id = bd.item_id
                          JOIN room_types rt ON rt.id = r.room_type_id
                          JOIN destinations d ON d.id = rt.destination_id
                          WHERE bd.booking_id = b.id AND bd.item_type = 'room' ORDER BY bd.id LIMIT 1), '-') AS destination
         FROM bookings b JOIN users u ON u.id = b.user_id
         WHERE b.booking_type = 'glamping'";
$where = [];
$params = [];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(t.booking_code LIKE ? OR t.customer LIKE ? OR t.account_name LIKE ? OR t.destination LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}
if ($date !== '') {
    $where[] = 't.booked_on = ?';
    $params[] = $date;
}
if ($filter !== 'all') {
    $where[] = 't.status = ?';
    $params[] = $filter;
}
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM ($base) t" . $sqlWhere);
$stmt->execute($params);
$totalRows = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($totalRows / $perPage));
$page  = min($page, $pages);

$stmt = $pdo->prepare("SELECT * FROM ($base) t" . $sqlWhere . " ORDER BY (t.status = 'pending') DESC, t.id DESC LIMIT $perPage OFFSET " . ($page - 1) * $perPage);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

function bookingsLink(array $override): string
{
    $params = array_filter(
        array_merge(['q' => query('q'), 'date' => query('date'), 'status' => query('status'), 'page' => query('page')], $override),
        fn($v) => $v !== '' && $v !== null && $v !== 'all' && $v !== 1 && $v !== '1'
    );
    return '?' . http_build_query($params);
}

$pageTitle = 'Manage Bookings'; $activePage = 'bookings'; $layout = 'dashboard'; $customTopbar = true;
include __DIR__ . '/../includes/header.php';
?>
<!-- A. Page header -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= url('admin/admin-dashboard.php') ?>">Dashboard</a></li>
        <li class="breadcrumb-item active" aria-current="page">Bookings</li>
    </ol>
</nav>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-1">Manage Bookings</h1>
        <p class="mb-4">Kelola reservasi pelanggan. Penyewaan alat ada di menu Transaksi.</p>
    </div>
    <?= exportLink('admin/export.php', 'bookings', ['type' => 'glamping', 'q' => $search, 'date' => $date, 'status' => $filter]) ?>
</div>

<!-- B. Booking statistics -->
<?php statCards([
    'Total Bookings' => $counts['all'],
    'Pending'        => $counts['pending'],
    'Confirmed'      => $counts['confirmed'],
    'Completed'      => $counts['completed'],
]); ?>

<!-- C. Search & filter -->
<form class="card p-3 mb-3" method="get">
    <input type="hidden" name="status" value="<?= e($filter) ?>">
    <div class="row g-2 align-items-center">
        <div class="col-md">
            <input class="form-control" type="search" name="q" value="<?= e($search) ?>" maxlength="100"
                   placeholder="Cari kode booking, nama customer, atau destinasi" aria-label="Cari booking">
        </div>
        <div class="col-md-auto">
            <input class="form-control" type="date" name="date" value="<?= e($date) ?>" aria-label="Tanggal booking" title="Tanggal booking">
        </div>
        <div class="col-md-auto d-flex gap-2">
            <button class="btn btn-travana" type="submit">Cari</button>
            <?php if ($search !== '' || $date !== ''): ?><a class="btn btn-sand" href="<?= e(bookingsLink(['q' => '', 'date' => '', 'page' => ''])) ?>">Reset</a><?php endif; ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <?php foreach ($filters as $key => $label): ?>
            <a class="btn btn-sm <?= $filter === $key ? 'btn-travana' : 'btn-outline-travana' ?>"
               href="<?= e(bookingsLink(['status' => $key, 'page' => ''])) ?>"><?= e($label) ?> (<?= $counts[$key] ?>)</a>
        <?php endforeach; ?>
    </div>
</form>

<!-- D. Booking table -->
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr>
        <th>Booking Code</th><th>Customer</th><th>Destination</th><th>Check-in</th><th>Check-out</th>
        <th>Guests</th><th>Total</th><th>Status</th><th>Action</th>
    </tr></thead>
    <tbody>
    <?php foreach ($bookings as $b): ?>
        <tr>
            <td class="text-nowrap"><?= e($b['booking_code']) ?></td>
            <td><?= e($b['customer']) ?></td>
            <td><?= e($b['destination']) ?></td>
            <td class="text-nowrap"><?= tanggal($b['start_date']) ?></td>
            <td class="text-nowrap"><?= tanggal($b['end_date']) ?></td>
            <td><?= (int) $b['guests'] ?></td>
            <td class="text-nowrap"><?= rupiah($b['total_price']) ?></td>
            <td><?= statusBadge($b['status']) ?></td>
            <td><a class="btn btn-sm btn-travana text-nowrap" href="<?= url('admin/booking-detail.php?id=' . (int) $b['id']) ?>">View Detail</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$bookings): ?>
        <tr><td colspan="9" class="text-center py-4">
            <?= $search !== '' || $date !== '' || $filter !== 'all' ? 'Tidak ada booking yang cocok dengan pencarian atau filter.' : 'Belum ada reservasi.' ?>
        </td></tr>
    <?php endif; ?>
    </tbody>
</table></div></div>

<?php if ($pages > 1): ?>
<nav class="mt-3" aria-label="Halaman">
    <ul class="pagination justify-content-center mb-0">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e(bookingsLink(['page' => $i])) ?>"><?= $i ?></a></li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
<p class="small mt-3 mb-0">Menampilkan <?= count($bookings) ?> dari <?= $totalRows ?> reservasi.</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
