<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('user');

$id = (int) query('id');
$stmt = $pdo->prepare("SELECT id, name, location FROM destinations WHERE id = ? AND status = 'active'");
$stmt->execute([$id]);
$destination = $stmt->fetch();
if (!$destination) {
    redirect('public/destinations.php');
}

$stmt = $pdo->prepare('SELECT id, name, capacity, price_per_night FROM room_types WHERE destination_id = ? ORDER BY price_per_night');
$stmt->execute([$id]);
$roomTypes = $stmt->fetchAll();

$checkin  = query('checkin')  ?: date('Y-m-d', strtotime('+1 day'));
$checkout = query('checkout') ?: date('Y-m-d', strtotime('+2 days'));
$guests   = query('guests') === '' ? 2 : (int) query('guests');
$qty      = query('qty') === '' ? 1 : (int) query('qty');
$typeId   = (int) query('room_type');

$room = $roomTypes[0] ?? null;
foreach ($roomTypes as $type) {
    if ((int) $type['id'] === $typeId) {
        $room = $type;
    }
}

// Cek ketersediaan
$problem = $room ? validateStay($checkin, $checkout, $guests, $qty) : 'Belum ada tipe kamar.';
$free    = 0;
if (!$problem) {
    $free = count(availableRooms($pdo, (int) $room['id'], $checkin, $checkout));
    if ($guests > $room['capacity'] * $qty) {
        $problem = 'Kapasitas tidak cukup. Tambah jumlah kamar atau pilih tipe yang lebih besar.';
    } elseif ($qty > $free) {
        $problem = $free ? "Hanya tersisa $free unit pada tanggal tersebut." : 'Kamar penuh pada tanggal tersebut.';
    }
}

$insurances = $pdo->query("SELECT id, name, price FROM insurance WHERE status = 'active'")->fetchAll();
$stmt = $pdo->prepare('SELECT name, email, phone FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$old   = (flash('old') ?? []) + $stmt->fetch() + ['insurance' => query('insurance')];
$error = flash('error');

$night    = $problem ? 0 : nights($checkin, $checkout);
$subtotal = $problem ? 0 : $room['price_per_night'] * $night * $qty;

$pageTitle  = 'Booking Glamping';
$activePage = 'destinations';
include __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
    <h1 class="mb-1">Booking Glamping</h1>
    <p><a href="<?= url('public/destination-detail.php?id=' . $id) ?>">&larr; <?= e($destination['name']) ?></a> &middot; <?= e($destination['location']) ?></p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

    <!-- Tanggal, pengunjung, tipe kamar -->
    <form class="card p-4 mb-4" method="get" id="availability">
        <h4>1. Pilih Jadwal dan Kamar</h4>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label" for="checkin">Check-in</label>
                <input class="form-control" type="date" id="checkin" name="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($checkin) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="checkout">Check-out</label>
                <input class="form-control" type="date" id="checkout" name="checkout" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($checkout) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="guests">Jumlah pengunjung</label>
                <input class="form-control" type="number" id="guests" name="guests" min="1" max="50" value="<?= $guests ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="qty">Jumlah kamar</label>
                <input class="form-control" type="number" id="qty" name="qty" min="1" max="20" value="<?= $qty ?>" required>
            </div>
            <div class="col-md-9">
                <label class="form-label" for="room_type">Tipe kamar / tenda</label>
                <select class="form-select" id="room_type" name="room_type">
                    <?php foreach ($roomTypes as $type): ?>
                    <option value="<?= (int) $type['id'] ?>" <?= $room && $type['id'] == $room['id'] ? 'selected' : '' ?>>
                        <?= e($type['name']) ?> (maks. <?= (int) $type['capacity'] ?> orang) - <?= rupiah($type['price_per_night']) ?>/malam
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-sand w-100" type="submit">Cek Ketersediaan</button>
            </div>
        </div>
    </form>

    <?php if ($problem): ?>
        <div class="alert alert-warning"><?= e($problem) ?></div>
    <?php else: ?>
    <form method="post" action="<?= url('actions/booking-process.php') ?>" id="orderForm">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="room_type" value="<?= (int) $room['id'] ?>">
        <input type="hidden" name="checkin" value="<?= e($checkin) ?>">
        <input type="hidden" name="checkout" value="<?= e($checkout) ?>">
        <input type="hidden" name="guests" value="<?= $guests ?>">
        <input type="hidden" name="qty" value="<?= $qty ?>">

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card p-4">
                    <h4>2. Data Pemesan</h4>
                    <label class="form-label" for="name">Nama lengkap</label>
                    <input class="form-control mb-3" id="name" name="name" maxlength="100" value="<?= e($old['name']) ?>" required>
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control mb-3" type="email" id="email" name="email" maxlength="100" value="<?= e($old['email']) ?>" required>
                    <label class="form-label" for="phone">No. HP</label>
                    <input class="form-control mb-3" type="tel" id="phone" name="phone" maxlength="20" value="<?= e($old['phone']) ?>" required>
                    <label class="form-label" for="insurance">Asuransi</label>
                    <select class="form-select" id="insurance" name="insurance">
                        <option value="" data-price="0">Tanpa asuransi</option>
                        <?php foreach ($insurances as $ins): ?>
                        <option value="<?= (int) $ins['id'] ?>" data-price="<?= (float) $ins['price'] ?>" <?= $old['insurance'] == $ins['id'] ? 'selected' : '' ?>>
                            <?= e($ins['name']) ?> (<?= rupiah($ins['price']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card p-4">
                    <h4>3. Rincian Harga</h4>
                    <p class="text-success">&#10003; <?= $free ?> unit tersedia</p>
                    <p class="mb-1"><?= e($room['name']) ?></p>
                    <p class="small"><?= date('d/m/Y', strtotime($checkin)) ?> &ndash; <?= date('d/m/Y', strtotime($checkout)) ?> &middot; <?= $guests ?> pengunjung</p>
                    <div class="d-flex justify-content-between">
                        <span><?= $qty ?> kamar &times; <?= $night ?> malam</span><span><?= rupiah($subtotal) ?></span>
                    </div>
                    <div class="d-flex justify-content-between"><span>Asuransi</span><span id="insuranceFee">Rp0</span></div>
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <strong>Estimasi total</strong><strong id="total" data-subtotal="<?= (float) $subtotal ?>"><?= rupiah($subtotal) ?></strong>
                    </div>
                    <button class="btn btn-travana" type="submit">Konfirmasi Pemesanan</button>
                </div>
            </div>
        </div>
    </form>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
