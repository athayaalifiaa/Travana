<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('user');
expireBookings($pdo);

$stmt = $pdo->prepare('SELECT * FROM bookings WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

// Destinasi dan tipe akomodasi (atau nama alat) tiap booking
$stmt = $pdo->prepare(
    "SELECT bd.booking_id, bd.item_type, bd.quantity,
            d.name AS destination, rt.name AS room, e.name AS equipment
     FROM booking_details bd
     JOIN bookings b ON b.id = bd.booking_id
     LEFT JOIN rooms r ON r.id = bd.item_id AND bd.item_type = 'room'
     LEFT JOIN room_types rt ON rt.id = r.room_type_id
     LEFT JOIN destinations d ON d.id = rt.destination_id
     LEFT JOIN equipment e ON e.id = bd.item_id AND bd.item_type = 'equipment'
     WHERE b.user_id = ?
     ORDER BY bd.id"
);
$stmt->execute([$_SESSION['user_id']]);
$items = [];
foreach ($stmt->fetchAll() as $row) {
    $title = $row['item_type'] === 'room' ? $row['destination'] : 'Sewa Alat Camping';
    $name  = $row['item_type'] === 'room' ? $row['room'] : $row['equipment'];
    $items[$row['booking_id']]['title'] = $title;
    $items[$row['booking_id']]['names'][$name] = ($items[$row['booking_id']]['names'][$name] ?? 0) + $row['quantity'];
}

// Booking terkonfirmasi yang tanggalnya sudah lewat dihitung selesai
$today = date('Y-m-d');
foreach ($bookings as &$b) {
    $b['view'] = $b['status'] === 'confirmed' && $b['end_date'] < $today ? 'completed' : $b['status'];
}
unset($b);

$filters = [
    ''          => ['Semua',               ['pending', 'confirmed', 'completed', 'cancelled']],
    'active'    => ['Aktif',               ['pending', 'confirmed']],
    'pending'   => ['Menunggu Pembayaran', ['pending']],
    'confirmed' => ['Dikonfirmasi',        ['confirmed']],
    'completed' => ['Selesai',             ['completed']],
    'cancelled' => ['Dibatalkan',          ['cancelled']],
];
$filter = query('status');
if (!isset($filters[$filter])) {
    $filter = '';
}

$counts = [];
foreach ($filters as $key => [, $statuses]) {
    $counts[$key] = count(array_filter($bookings, function ($b) use ($statuses) {
        return in_array($b['view'], $statuses, true);
    }));
}
$shown = array_filter($bookings, function ($b) use ($filters, $filter) {
    return in_array($b['view'], $filters[$filter][1], true);
});

$labels = [
    'pending'   => ['Menunggu pembayaran', 'warning text-dark'],
    'confirmed' => ['Dikonfirmasi',        'success'],
    'completed' => ['Selesai',             'secondary'],
    'cancelled' => ['Dibatalkan',          'danger'],
];

$pageTitle  = $filter === 'active' ? 'Booking Saya' : 'Riwayat Booking';
$activePage = $filter === 'active' ? 'booking' : 'history';
$layout     = 'dashboard';
include __DIR__ . '/../includes/header.php';

// Ringkasan
statCards([
    'Total booking' => $counts[''],
    'Aktif'         => $counts['active'],
    'Selesai'       => $counts['completed'],
    'Dibatalkan'    => $counts['cancelled'],
]);
?>
<!-- Filter status -->
<div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($filters as $key => [$label]): ?>
        <a class="btn btn-sm <?= $filter === $key ? 'btn-travana' : 'btn-outline-travana' ?>"
           href="<?= url('user/history.php' . ($key ? "?status=$key" : '')) ?>"><?= $label ?> (<?= $counts[$key] ?>)</a>
    <?php endforeach; ?>
</div>

<?php if (!$shown): ?>
    <div class="alert alert-light">Tidak ada booking pada status ini.
        <a href="<?= url('public/destinations.php') ?>">Cari destinasi</a></div>
<?php endif; ?>

<?php foreach ($shown as $b): ?>
<?php
$item = $items[$b['id']] ?? ['title' => '-', 'names' => []];
$names = [];
foreach ($item['names'] as $name => $qty) {
    $names[] = $name . ' x' . $qty;
}
[$label, $color] = $labels[$b['view']];
$code = urlencode($b['booking_code']);
?>
<div class="card p-3 mb-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h5 class="mb-0"><?= e($item['title']) ?></h5>
            <span class="small text-break"><?= e($b['booking_code']) ?></span>
        </div>
        <span class="badge bg-<?= $color ?>"><?= $label ?></span>
    </div>
    <hr>
    <div class="row g-2">
        <div class="col-sm-6 col-xl-3"><span class="small d-block"><?= $b['booking_type'] === 'glamping' ? 'Tipe akomodasi' : 'Alat' ?></span><?= e(implode(', ', $names) ?: '-') ?></div>
        <div class="col-sm-6 col-xl-3"><span class="small d-block">Tanggal</span><?= tanggal($b['start_date']) ?> - <?= tanggal($b['end_date']) ?></div>
        <div class="col-sm-6 col-xl-3"><span class="small d-block">Jumlah tamu</span><?= $b['booking_type'] === 'glamping' ? (int) $b['guests'] . ' orang' : '-' ?></div>
        <div class="col-sm-6 col-xl-3"><span class="small d-block">Total pembayaran</span><strong><?= rupiah($b['total_price']) ?></strong></div>
    </div>
    <div class="d-flex justify-content-end gap-2 mt-3">
        <?php if ($b['view'] === 'pending' && $b['booking_type'] === 'glamping'): ?>
            <a class="btn btn-sm btn-sand" href="<?= url('user/payment.php?code=' . $code) ?>">Bayar Sekarang</a>
        <?php endif; ?>
        <a class="btn btn-sm btn-travana" href="<?= url('user/booking-detail.php?code=' . $code) ?>">Lihat Detail</a>
    </div>
</div>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
