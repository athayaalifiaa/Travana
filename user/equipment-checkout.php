<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('user');

$id    = (int) query('id');
$start = query('start');
$end   = query('end');
$qty   = (int) query('qty');

$stmt = $pdo->prepare(
    "SELECT e.*, c.name AS category FROM equipment e
     JOIN categories c ON c.id = e.category_id
     WHERE e.id = ? AND e.status = 'active'"
);
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item) {
    redirect('public/equipment.php');
}

$problem = validateRental($start, $end, $qty);
$days = $total = 0;
if (!$problem) {
    $available = availableStock($pdo, $id, $start, $end);
    if ($item['condition'] !== 'good') {
        $problem = 'Alat ini sedang tidak dapat disewa.';
    } elseif ($qty > $available) {
        $problem = $available ? "Hanya tersisa $available unit pada tanggal tersebut." : 'Stok habis pada tanggal tersebut.';
    } else {
        $days  = nights($start, $end);
        $total = (float) $item['price_per_day'] * $days * $qty;
    }
}

$stmt = $pdo->prepare('SELECT name, email, phone FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$old   = (flash('old') ?? []) + $stmt->fetch();
$error = flash('error');

$pageTitle  = 'Sewa Alat';
$activePage = 'equipment';
include __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
    <h1 class="mb-1">Konfirmasi Sewa Alat</h1>
    <p><a href="<?= url('public/equipment-detail.php?' . http_build_query(['id' => $id, 'start' => $start, 'end' => $end])) ?>">&larr; <?= e($item['name']) ?></a></p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

    <?php if ($problem): ?>
        <div class="alert alert-warning"><?= e($problem) ?></div>
        <a class="btn btn-travana" href="<?= url('public/equipment-detail.php?id=' . $id) ?>">Ubah pilihan</a>
    <?php else: ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <form class="card p-4" method="post" action="<?= url('actions/equipment-booking-process.php') ?>">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="start" value="<?= e($start) ?>">
                <input type="hidden" name="end" value="<?= e($end) ?>">
                <input type="hidden" name="qty" value="<?= $qty ?>">
                <h4>Data Penyewa</h4>
                <label class="form-label" for="name">Nama</label>
                <input class="form-control mb-2" id="name" name="name" maxlength="100" value="<?= e($old['name']) ?>" required>
                <label class="form-label" for="email">Email</label>
                <input class="form-control mb-2" type="email" id="email" name="email" maxlength="100" value="<?= e($old['email']) ?>" required>
                <label class="form-label" for="phone">No. HP</label>
                <input class="form-control mb-3" id="phone" name="phone" maxlength="20" pattern="[0-9+\- ]{8,20}" value="<?= e($old['phone']) ?>" required>
                <button class="btn btn-travana" type="submit">Konfirmasi Pemesanan</button>
            </form>
        </div>
        <div class="col-lg-5">
            <section class="card p-4">
                <h5>Rincian</h5>
                <p class="mb-1"><strong><?= e($item['name']) ?></strong> (<?= e($item['category']) ?>)</p>
                <p class="mb-1">Mulai: <?= tanggal($start) ?></p>
                <p class="mb-3">Selesai: <?= tanggal($end) ?> (<?= $days ?> hari)</p>
                <div class="d-flex justify-content-between"><span><?= rupiah($item['price_per_day']) ?> &times; <?= $days ?> hari &times; <?= $qty ?> unit</span><span><?= rupiah($total) ?></span></div>
                <hr>
                <div class="d-flex justify-content-between h5 mb-0"><span>Total</span><span><?= rupiah($total) ?></span></div>
            </section>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
