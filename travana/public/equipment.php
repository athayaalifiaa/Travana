<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
expireBookings($pdo);

$q        = query('q');
$category = (int) query('category');
$maxPrice = max(0, (int) query('max_price'));
$onlyFree = query('available') === '1';
$start    = query('start');
$end      = query('end');

$dateError = '';
if (!validDate($start) || !validDate($end) || $end <= $start || $start < date('Y-m-d')) {
    if ($start !== '' || $end !== '') {
        $dateError = 'Tanggal tidak valid. Tanggal selesai harus setelah tanggal mulai.';
    }
    $start = date('Y-m-d', strtotime('+1 day'));
    $end   = date('Y-m-d', strtotime('+2 days'));
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$where  = ["e.status = 'active'"];
$params = [$end, $start];
if ($q !== '') {
    $where[]  = '(e.name LIKE ? OR e.description LIKE ?)';
    array_push($params, "%$q%", "%$q%");
}
if ($category > 0) {
    $where[]  = 'e.category_id = ?';
    $params[] = $category;
}
if ($maxPrice > 0) {
    $where[]  = 'e.price_per_day <= ?';
    $params[] = $maxPrice;
}

$stmt = $pdo->prepare(
    'SELECT e.*, c.name AS category, ' . EQUIPMENT_AVAILABLE_SQL . ' AS available
     FROM equipment e JOIN categories c ON c.id = e.category_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY c.name, e.name'
);
$stmt->execute($params);
$items = $stmt->fetchAll();
if ($onlyFree) {
    $items = array_filter($items, function ($i) { return $i['available'] > 0 && $i['condition'] === 'good'; });
}

$pageTitle  = 'Sewa Alat Camping';
$activePage = 'equipment';
include __DIR__ . '/../includes/header.php';
?>
<section class="page-header">
    <div class="container">
        <h1>Sewa Alat Camping</h1>
        <p class="mb-0">Tenda, sleeping bag, kompor, dan perlengkapan lain untuk perjalananmu.</p>
    </div>
</section>

<div class="container py-4">
    <form class="card p-3 mb-4" method="get">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="q">Cari alat</label>
                <input class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Nama alat">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="category">Kategori</label>
                <select class="form-select" id="category" name="category">
                    <option value="0">Semua</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= $category === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="max_price">Harga maks / hari</label>
                <input class="form-control" type="number" min="0" step="5000" id="max_price" name="max_price" value="<?= $maxPrice ?: '' ?>" placeholder="Rp">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="start">Mulai sewa</label>
                <input class="form-control" type="date" id="start" name="start" min="<?= date('Y-m-d') ?>" value="<?= e($start) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="end">Selesai sewa</label>
                <input class="form-control" type="date" id="end" name="end" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($end) ?>">
            </div>
            <div class="col-md-1 d-grid"><button class="btn btn-travana" type="submit">Cari</button></div>
        </div>
        <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" id="available" name="available" value="1" <?= $onlyFree ? 'checked' : '' ?>>
            <label class="form-check-label" for="available">Hanya yang tersedia pada tanggal ini</label>
        </div>
    </form>

    <?php if ($dateError): ?><div class="alert alert-warning"><?= e($dateError) ?></div><?php endif; ?>
    <p class="small">Stok tersedia untuk <?= tanggal($start) ?> &ndash; <?= tanggal($end) ?></p>

    <?php if (!$items): ?>
        <div class="alert alert-light">Tidak ada alat yang cocok dengan pencarianmu.</div>
    <?php endif; ?>
    <div class="row g-4">
        <?php foreach ($items as $item):
            $ready = $item['available'] > 0 && $item['condition'] === 'good'; ?>
        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 overflow-hidden">
                <img class="card-photo" src="<?= imageUrl($item['image']) ?>" alt="<?= e($item['name']) ?>">
                <div class="card-body d-flex flex-column">
                    <span class="badge badge-facility align-self-start mb-2"><?= e($item['category']) ?></span>
                    <h5><?= e($item['name']) ?></h5>
                    <p class="small mb-2"><?= e(excerpt($item['description'], 80)) ?></p>
                    <p class="fw-semibold mb-1"><?= rupiah($item['price_per_day']) ?> / hari</p>
                    <p class="small mb-3">
                        <?php if ($item['condition'] !== 'good'): ?>
                            <span class="badge bg-secondary">Tidak tersedia (kondisi <?= e($item['condition']) ?>)</span>
                        <?php elseif ($item['available'] > 0): ?>
                            Stok tersedia: <strong><?= (int) $item['available'] ?></strong> unit
                        <?php else: ?>
                            <span class="badge bg-danger">Stok habis pada tanggal ini</span>
                        <?php endif; ?>
                    </p>
                    <a class="btn btn-travana mt-auto" href="<?= url('public/equipment-detail.php?' . http_build_query(['id' => $item['id'], 'start' => $start, 'end' => $end])) ?>">
                        <?= $ready ? 'Detail dan Sewa' : 'Lihat Detail' ?>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
