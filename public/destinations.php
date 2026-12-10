<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
expireBookings($pdo);

const PER_PAGE = 6;

$q        = query('q');
$location = query('location');
$minPrice = max(0, (int) query('min_price'));
$maxPrice = max(0, (int) query('max_price'));
$guests   = max(0, (int) query('guests'));
$checkin  = query('checkin');
$checkout = query('checkout');
$sort     = query('sort');
$page     = max(1, (int) query('page'));
$selected = array_values(array_filter((array) ($_GET['facilities'] ?? []), 'is_string'));

$locations = $pdo->query(
    "SELECT DISTINCT location FROM destinations WHERE status = 'active' ORDER BY location"
)->fetchAll(PDO::FETCH_COLUMN);

$facilityList = [];
foreach ($pdo->query("SELECT facilities FROM destinations WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN) as $row) {
    foreach (array_filter(array_map('trim', explode(',', (string) $row))) as $f) {
        $facilityList[strtolower($f)] = ucfirst($f);
    }
}
asort($facilityList);

$where  = ["d.status = 'active'"];
$params = [];

if ($q !== '') {
    $where[] = '(d.name LIKE ? OR d.location LIKE ?)';
    array_push($params, "%$q%", "%$q%");
}
if ($location !== '') {
    $where[]  = 'd.location = ?';
    $params[] = $location;
}
foreach ($selected as $f) {
    $where[]  = 'd.facilities LIKE ?';
    $params[] = "%$f%";
}
if ($guests > 0) {
    $where[]  = 'rt.capacity >= ?';
    $params[] = $guests;
}

$dateError = '';
if ($checkin !== '' || $checkout !== '') {
    if (!validDate($checkin) || !validDate($checkout) || $checkout <= $checkin || $checkin < date('Y-m-d')) {
        $dateError = 'Isi check-in dan check-out dengan benar. Check-out harus setelah check-in.';
        $where[]   = '1 = 0';
    } else {
        // Hanya tipe kamar yang masih punya unit kosong pada rentang tanggal itu
        $where[] = "EXISTS (
            SELECT 1 FROM rooms r
            WHERE r.room_type_id = rt.id AND r.status = 'available'
              AND NOT EXISTS (
                  SELECT 1 FROM booking_details bd
                  JOIN bookings b ON b.id = bd.booking_id
                  WHERE bd.item_type = 'room' AND bd.item_id = r.id
                    AND b.status IN ('pending', 'confirmed')
                    AND b.start_date < ? AND b.end_date > ?
              )
        )";
        array_push($params, $checkout, $checkin);
    }
}

$having = [];
if ($minPrice > 0) {
    $having[] = 'MIN(rt.price_per_night) >= ? + 0';
    $params[] = $minPrice;
}
if ($maxPrice > 0) {
    $having[] = 'MIN(rt.price_per_night) <= ? + 0';
    $params[] = $maxPrice;
}

$base = "SELECT d.id, d.name, d.location, d.facilities, d.image, MIN(rt.price_per_night) AS price
         FROM destinations d
         JOIN room_types rt ON rt.destination_id = d.id
         WHERE " . implode(' AND ', $where) . "
         GROUP BY d.id, d.name, d.location, d.facilities, d.image"
         . ($having ? ' HAVING ' . implode(' AND ', $having) : '');

$count = $pdo->prepare("SELECT COUNT(*) FROM ($base) AS result");
$count->execute($params);
$total      = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($total / PER_PAGE));
$page       = min($page, $totalPages);

$order  = ['cheapest' => 'price ASC, d.name', 'expensive' => 'price DESC, d.name'][$sort] ?? 'd.name';
$offset = ($page - 1) * PER_PAGE;
$stmt   = $pdo->prepare("$base ORDER BY $order LIMIT " . PER_PAGE . " OFFSET $offset");
$stmt->execute($params);
$destinations = $stmt->fetchAll();

$pageTitle  = 'Destinasi Glamping';
$activePage = 'destinations';
include __DIR__ . '/../includes/header.php';
?>
<!-- Header -->
<section class="page-header text-center" style="--header-image: url('<?= imageUrl('dek-pinus.jpg') ?>')">
    <div class="container">
        <h1>Destinasi Glamping</h1>
        <p class="mb-0">Temukan tempat menginap di alam yang sesuai dengan rencanamu.</p>
    </div>
</section>

<form class="container section" method="get">
    <!-- Search -->
    <div class="input-group mb-4">
        <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama tempat atau lokasi..." aria-label="Cari destinasi">
        <button class="btn btn-travana px-4" type="submit">Cari</button>
    </div>

    <div class="row g-4">
        <!-- Filter -->
        <aside class="col-lg-3">
            <div class="card p-3">
                <h5>Filter</h5>
                <label class="form-label" for="location">Lokasi</label>
                <select class="form-select mb-3" id="location" name="location">
                    <option value="">Semua lokasi</option>
                    <?php foreach ($locations as $l): ?>
                        <option value="<?= e($l) ?>" <?= $location === $l ? 'selected' : '' ?>><?= e($l) ?></option>
                    <?php endforeach; ?>
                </select>

                <label class="form-label">Harga per malam</label>
                <input class="form-control mb-2" type="number" name="min_price" min="0" step="50000" placeholder="Minimum" value="<?= $minPrice ?: '' ?>">
                <input class="form-control mb-3" type="number" name="max_price" min="0" step="50000" placeholder="Maksimum" value="<?= $maxPrice ?: '' ?>">

                <label class="form-label">Fasilitas</label>
                <?php foreach (array_values($facilityList) as $i => $f): ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="facilities[]" id="f<?= $i ?>" value="<?= e($f) ?>" <?= in_array($f, $selected, true) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="f<?= $i ?>"><?= e($f) ?></label>
                </div>
                <?php endforeach; ?>

                <hr>
                <label class="form-label" for="checkin">Check-in</label>
                <input class="form-control mb-2" type="date" id="checkin" name="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($checkin) ?>">
                <label class="form-label" for="checkout">Check-out</label>
                <input class="form-control mb-2" type="date" id="checkout" name="checkout" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($checkout) ?>">
                <label class="form-label" for="guests">Jumlah tamu</label>
                <input class="form-control mb-3" type="number" id="guests" name="guests" min="1" max="20" value="<?= $guests ?: '' ?>">

                <button class="btn btn-travana mb-2" type="submit">Terapkan</button>
                <a class="btn btn-sand" href="<?= url('public/destinations.php') ?>">Reset</a>
            </div>
        </aside>

        <div class="col-lg-9">
            <!-- Sorting -->
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <span><?= $total ?> destinasi ditemukan</span>
                <select class="form-select w-auto" name="sort" aria-label="Urutkan" onchange="this.form.submit()">
                    <option value="">Urutkan: Nama</option>
                    <option value="cheapest" <?= $sort === 'cheapest' ? 'selected' : '' ?>>Harga termurah</option>
                    <option value="expensive" <?= $sort === 'expensive' ? 'selected' : '' ?>>Harga termahal</option>
                </select>
            </div>

            <?php if ($dateError): ?>
                <div class="alert alert-warning"><?= e($dateError) ?></div>
            <?php elseif (!$destinations): ?>
                <div class="alert alert-light">Tidak ada destinasi yang cocok. Coba ubah filter.</div>
            <?php endif; ?>

            <!-- Destination Cards -->
            <div class="row g-4">
                <?php foreach ($destinations as $d): ?>
                    <div class="col-md-6 col-xl-4"><?php destinationCard($d); ?></div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total > 0): ?>
            <nav class="mt-4" aria-label="Navigasi halaman">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?<?= e(http_build_query(array_merge($_GET, ['page' => $i]))) ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
