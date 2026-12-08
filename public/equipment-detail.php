<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
expireBookings($pdo);

$id = (int) query('id');
$stmt = $pdo->prepare(
    "SELECT e.*, c.name AS category FROM equipment e
     JOIN categories c ON c.id = e.category_id
     WHERE e.id = ? AND e.status = 'active'"
);
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    http_response_code(404);
    $pageTitle = 'Tidak ditemukan';
    $activePage = 'equipment';
    include __DIR__ . '/../includes/header.php';
    echo '<div class="container section text-center"><h2>Alat tidak ditemukan</h2>'
       . '<a class="btn btn-travana" href="' . url('public/equipment.php') . '">Kembali ke Sewa Alat</a></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$start = query('start');
$end   = query('end');
if (!validDate($start) || !validDate($end) || $end <= $start || $start < date('Y-m-d')) {
    $start = date('Y-m-d', strtotime('+1 day'));
    $end   = date('Y-m-d', strtotime('+2 days'));
}
$available = availableStock($pdo, $id, $start, $end);
$qty       = max(1, (int) query('qty') ?: 1);
$ready     = $item['condition'] === 'good' && $available > 0;
$conditionLabel = ['good' => 'Baik', 'damaged' => 'Rusak', 'lost' => 'Hilang'][$item['condition']] ?? $item['condition'];

$pageTitle  = $item['name'];
$activePage = 'equipment';
include __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url('public/index.php') ?>">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= url('public/equipment.php') ?>">Sewa Alat</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($item['name']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-7">
            <img class="gallery-main mb-4" src="<?= imageUrl($item['image']) ?>" alt="<?= e($item['name']) ?>">
            <span class="badge badge-facility mb-2"><?= e($item['category']) ?></span>
            <h1 class="mb-3"><?= e($item['name']) ?></h1>
            <p><?= nl2br(e($item['description'])) ?></p>
            <div class="row g-2">
                <div class="col-6 col-md-4"><div class="facility"><span class="small d-block">Tarif harian</span><?= rupiah($item['price_per_day']) ?></div></div>
                <div class="col-6 col-md-4"><div class="facility"><span class="small d-block">Stok total</span><?= (int) $item['total_stock'] ?> unit</div></div>
                <div class="col-6 col-md-4"><div class="facility"><span class="small d-block">Kondisi</span><?= e($conditionLabel) ?></div></div>
            </div>
            <div class="alert alert-light border mt-4">
                Alat yang dikembalikan rusak atau hilang wajib diganti oleh penyewa sesuai pemeriksaan staff saat pengembalian.
            </div>
        </div>

        <div class="col-lg-5">
            <form class="card p-4 booking-panel" id="rentForm" method="get" action="<?= url('user/equipment-checkout.php') ?>"
                  data-price="<?= (float) $item['price_per_day'] ?>">
                <input type="hidden" name="id" value="<?= $id ?>">
                <p class="mb-3"><span class="h4"><?= rupiah($item['price_per_day']) ?></span> / hari</p>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label" for="start">Mulai sewa</label>
                        <input class="form-control" type="date" id="start" name="start" min="<?= date('Y-m-d') ?>" value="<?= e($start) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="end">Selesai sewa</label>
                        <input class="form-control" type="date" id="end" name="end" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($end) ?>" required>
                    </div>
                </div>
                <button class="btn btn-sand mb-3" type="submit" formaction="<?= url('public/equipment-detail.php') ?>">Cek Ketersediaan</button>

                <p class="mb-2">
                    <?php if ($item['condition'] !== 'good'): ?>
                        <span class="badge bg-secondary">Tidak dapat disewa (kondisi <?= e($conditionLabel) ?>)</span>
                    <?php elseif ($available > 0): ?>
                        Tersedia <strong><?= $available ?></strong> unit pada tanggal ini
                    <?php else: ?>
                        <span class="badge bg-danger">Stok habis pada tanggal ini</span>
                    <?php endif; ?>
                </p>

                <?php if ($ready): ?>
                    <label class="form-label" for="qty">Jumlah unit</label>
                    <input class="form-control mb-3" type="number" id="qty" name="qty" min="1" max="<?= $available ?>" value="<?= min($qty, $available) ?>" required>
                    <p class="d-flex justify-content-between"><span>Estimasi total</span><strong id="rentEstimate">-</strong></p>
                    <button class="btn btn-travana" type="submit">Sewa Sekarang</button>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">Coba pilih tanggal lain.</div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>
<script>
(function () {
    const form = document.getElementById('rentForm');
    const out = document.getElementById('rentEstimate');
    if (!form || !out) return;
    function update() {
        const days = Math.round((new Date(form.end.value) - new Date(form.start.value)) / 86400000);
        const qty = Number(form.qty.value) || 0;
        out.textContent = days > 0 && qty > 0
            ? 'Rp' + (days * qty * Number(form.dataset.price)).toLocaleString('id-ID')
            : '-';
    }
    form.addEventListener('input', update);
    update();
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
