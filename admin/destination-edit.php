<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

$stmt = $pdo->prepare('SELECT * FROM destinations WHERE id = ?');
$stmt->execute([(int) query('id')]);
$d = $stmt->fetch();
if (!$d) {
    flash('error', 'Destinasi tidak ditemukan.');
    redirect('admin/destinations.php');
}

// nilai yang disimpan => label di form (sama dengan form Add New Destination)
$facilityOptions = [
    'WiFi'               => 'Wi-Fi',
    'Toilet pribadi'     => 'Private Bathroom',
    'Sarapan'            => 'Breakfast',
    'Parkir'             => 'Parking Area',
    'Pemandangan gunung' => 'Mountain View',
    'Api unggun'         => 'Bonfire Area',
    'Kolam renang'       => 'Swimming Pool',
    'Restoran'           => 'Restaurant',
    'Air panas'          => 'Hot Water',
];

// Fasilitas tersimpan dicocokkan tanpa peduli huruf besar/kecil; sisanya masuk kolom "fasilitas lain"
$stored  = array_values(array_filter(array_map('trim', explode(',', (string) $d['facilities']))));
$checked = [];
$extra   = [];
foreach ($stored as $facility) {
    $match = null;
    foreach (array_keys($facilityOptions) as $option) {
        if (strcasecmp($option, $facility) === 0) {
            $match = $option;
        }
    }
    if ($match !== null) {
        $checked[] = $match;
    } else {
        $extra[] = $facility;
    }
}

$old = flash('old') ?? [];
if (isset($old['facilities'])) {
    $checked = (array) $old['facilities'];
    $extra   = array_filter(array_map('trim', explode(',', (string) ($old['facilities_extra'] ?? ''))));
}
$v = fn(string $key, string $default = '') => e((string) ($old[$key] ?? $d[$key] ?? $default));
$time = fn(string $key, string $default) => e(substr((string) ($old[$key] ?? $d[$key] ?? $default), 0, 5));
$status = $old['status'] ?? $d['status'];

$pageTitle = 'Edit Destination'; $activePage = 'destinations'; $layout = 'dashboard'; $customTopbar = true;
include __DIR__ . '/../includes/header.php';
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-2">
        <li class="breadcrumb-item"><a href="<?= url('admin/admin-dashboard.php') ?>">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= url('admin/destinations.php') ?>">Destinations</a></li>
        <li class="breadcrumb-item active" aria-current="page">Edit</li>
    </ol>
</nav>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Edit Destination</h1>
        <p class="mb-0">Ubah informasi <?= e($d['name']) ?>. Jenis kamar, tarif, dan unit diatur di menu Kelola Kamar.</p>
    </div>
    <a class="btn btn-outline-travana" href="<?= url('admin/destinations.php') ?>">&larr; Back to Destinations</a>
</div>

<form method="post" action="<?= url('admin/destination-update.php') ?>" enctype="multipart/form-data">
    <?= csrfField() ?>
    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">

    <section class="card p-4 mb-4">
        <h5 class="mb-3">Basic Information</h5>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="name">Destination Name <span class="text-danger">*</span></label>
                <input class="form-control" id="name" name="name" maxlength="150" value="<?= $v('name') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="location">Lokasi <span class="text-danger">*</span></label>
                <input class="form-control" id="location" name="location" maxlength="200" value="<?= $v('location') ?>" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="short_description">Short Description</label>
                <input class="form-control" id="short_description" name="short_description" maxlength="255" value="<?= $v('short_description') ?>">
            </div>
            <div class="col-12">
                <label class="form-label" for="description">Full Description</label>
                <textarea class="form-control" id="description" name="description" rows="5"><?= $v('description') ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label" for="address">Alamat lengkap</label>
                <textarea class="form-control" id="address" name="address" rows="2"><?= $v('address') ?></textarea>
            </div>
        </div>
    </section>

    <section class="card p-4 mb-4">
        <h5 class="mb-3">Facilities</h5>
        <div class="row g-2">
            <?php foreach ($facilityOptions as $value => $label): ?>
            <div class="col-6 col-md-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="facilities[]" id="f-<?= e(slugify($value)) ?>" value="<?= e($value) ?>"
                           <?= in_array($value, $checked, true) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="f-<?= e(slugify($value)) ?>"><?= e($label) ?></label>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <label class="form-label mt-3" for="facilities_extra">Fasilitas lain (pisahkan dengan koma)</label>
        <input class="form-control" id="facilities_extra" name="facilities_extra" maxlength="200" value="<?= e(implode(', ', $extra)) ?>" placeholder="Contoh: BBQ, Hammock">
    </section>

    <section class="card p-4 mb-4">
        <h5 class="mb-3">Schedule, Photo &amp; Status</h5>
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="checkin_time">Check-in</label>
                <input class="form-control" type="time" id="checkin_time" name="checkin_time" value="<?= $time('checkin_time', '14:00') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="checkout_time">Check-out</label>
                <input class="form-control" type="time" id="checkout_time" name="checkout_time" value="<?= $time('checkout_time', '12:00') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <?php foreach (['active' => 'Active', 'inactive' => 'Inactive', 'draft' => 'Draft'] as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 text-center">
                <img class="img-fluid rounded" style="max-height: 80px" src="<?= imageUrl($d['image']) ?>" alt="Foto utama saat ini">
            </div>
            <div class="col-12">
                <label class="form-label" for="main_image">Ganti foto utama (JPG/PNG/WEBP, maks 2 MB, kosongkan jika tidak diganti)</label>
                <input class="form-control" type="file" id="main_image" name="main_image" accept="image/jpeg,image/png,image/webp">
            </div>
        </div>
        <p class="small mt-3 mb-0">Status Active hanya bisa dipilih kalau deskripsi, lokasi, alamat, foto utama, dan minimal satu jenis kamar sudah ada.</p>
    </section>

    <div class="d-flex gap-2 mb-4">
        <button class="btn btn-travana" type="submit">Simpan Perubahan</button>
        <a class="btn btn-outline-travana" href="<?= url('admin/destinations.php') ?>">Batal</a>
    </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
