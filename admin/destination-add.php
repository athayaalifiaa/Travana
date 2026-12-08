<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

// nilai yang disimpan => label di form (disimpan berbahasa Indonesia agar cocok dengan filter fasilitas publik)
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

$old = flash('old') ?? [];
$v   = fn(string $key, string $default = '') => e((string) ($old[$key] ?? $default));
$checkedFacilities = (array) ($old['facilities'] ?? []);
$oldType   = $old['acc_type'] ?? 'tent';
$oldStatus = $old['status'] ?? 'active';

$pageTitle = 'Add New Destination'; $activePage = 'destinations'; $layout = 'dashboard'; $customTopbar = true;
include __DIR__ . '/../includes/header.php';
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-2">
        <li class="breadcrumb-item"><a href="<?= url('admin/admin-dashboard.php') ?>">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= url('admin/destinations.php') ?>">Destinations</a></li>
        <li class="breadcrumb-item active" aria-current="page">Add New</li>
    </ol>
</nav>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Add New Destination</h1>
        <p class="mb-0">Tambahkan destinasi glamping baru beserta tipe akomodasi, fasilitas, dan foto.</p>
    </div>
    <a class="btn btn-outline-travana" href="<?= url('admin/destinations.php') ?>">&larr; Back to Destinations</a>
</div>

<form method="post" action="<?= url('actions/destination-process.php') ?>" enctype="multipart/form-data" id="destinationForm">
    <?= csrfField() ?>

    <!-- B. Basic Information -->
    <section class="card p-4 mb-4">
        <h5 class="mb-3">Basic Information</h5>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="name">Destination Name <span class="text-danger">*</span></label>
                <input class="form-control" id="name" name="name" maxlength="150" value="<?= $v('name') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="slug">Slug</label>
                <div class="input-group">
                    <span class="input-group-text">/destinasi/</span>
                    <input class="form-control" id="slug" name="slug" maxlength="200" value="<?= $v('slug') ?>" placeholder="otomatis dari nama">
                </div>
            </div>
            <div class="col-12">
                <label class="form-label" for="short_description">Short Description <span class="text-danger">*</span></label>
                <input class="form-control" id="short_description" name="short_description" maxlength="255" value="<?= $v('short_description') ?>" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="description">Full Description <span class="text-danger">*</span></label>
                <textarea class="form-control" id="description" name="description" rows="5" required><?= $v('description') ?></textarea>
            </div>
            <div class="col-md-5">
                <label class="form-label" for="location">Location <span class="text-danger">*</span></label>
                <input class="form-control" id="location" name="location" maxlength="200" placeholder="Kota/Kabupaten, Provinsi" value="<?= $v('location') ?>" required>
            </div>
            <div class="col-md-7">
                <label class="form-label" for="address">Full Address <span class="text-danger">*</span></label>
                <input class="form-control" id="address" name="address" value="<?= $v('address') ?>" required>
            </div>
        </div>
    </section>

    <!-- C. Accommodation Details -->
    <section class="card p-4 mb-4">
        <h5 class="mb-1">Accommodation Details</h5>
        <p class="small mb-3">Untuk versi awal diisi satu tipe akomodasi utama. Tipe lain bisa ditambah lewat menu Kelola Kamar.</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="acc_name">Accommodation Name <span class="text-danger">*</span></label>
                <input class="form-control" id="acc_name" name="acc_name" maxlength="100" value="<?= $v('acc_name') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="acc_type">Accommodation Type</label>
                <select class="form-select" id="acc_type" name="acc_type">
                    <?php foreach (['tent' => 'Tent', 'cabin' => 'Cabin', 'villa' => 'Villa'] as $val => $label): ?>
                        <option value="<?= $val ?>" <?= $oldType === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="price_per_night">Price per Night (Rp) <span class="text-danger">*</span></label>
                <input class="form-control" type="number" min="0" step="1000" id="price_per_night" name="price_per_night" value="<?= $v('price_per_night') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="max_guests">Maximum Guests <span class="text-danger">*</span></label>
                <input class="form-control" type="number" min="1" max="20" id="max_guests" name="max_guests" value="<?= $v('max_guests') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="units">Available Units <span class="text-danger">*</span></label>
                <input class="form-control" type="number" min="1" max="50" id="units" name="units" value="<?= $v('units') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="bed_config">Bed Configuration</label>
                <input class="form-control" id="bed_config" name="bed_config" maxlength="100" placeholder="Contoh: 1 Queen bed" value="<?= $v('bed_config') ?>">
            </div>
        </div>
    </section>

    <!-- D. Facilities & Amenities -->
    <section class="card p-4 mb-4">
        <h5 class="mb-3">Facilities &amp; Amenities</h5>
        <div class="row g-2">
            <?php $i = 0; foreach ($facilityOptions as $value => $label): $i++; ?>
            <div class="col-6 col-md-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="facilities[]" id="fac<?= $i ?>" value="<?= e($value) ?>" <?= in_array($value, $checkedFacilities, true) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="fac<?= $i ?>"><?= e($label) ?></label>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- E. Destination Images -->
    <section class="card p-4 mb-4">
        <h5 class="mb-3">Destination Images</h5>
        <p class="small">Format JPG/PNG/WEBP, maksimal 2 MB per foto. Foto yang dipilih tidak tersimpan jika form gagal disimpan, jadi pilih ulang bila perlu.</p>
        <div class="row g-4">
            <div class="col-md-5">
                <label class="form-label" for="main_image">Main Image <span class="text-danger">*</span></label>
                <input class="form-control" type="file" id="main_image" name="main_image" accept="image/jpeg,image/png,image/webp">
                <div id="mainPreview" class="mt-2"></div>
            </div>
            <div class="col-md-7">
                <label class="form-label" for="gallery">Additional Gallery Images <span class="small">(maks 6)</span></label>
                <input class="form-control" type="file" id="gallery" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple>
                <div id="galleryPreview" class="d-flex flex-wrap gap-2 mt-2"></div>
                <div id="imageError" class="text-danger small mt-1"></div>
            </div>
        </div>
    </section>

    <!-- F. Additional Information -->
    <section class="card p-4 mb-4">
        <h5 class="mb-3">Additional Information</h5>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="checkin_time">Check-in Time</label>
                <input class="form-control" type="time" id="checkin_time" name="checkin_time" value="<?= $v('checkin_time', '14:00') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="checkout_time">Check-out Time</label>
                <input class="form-control" type="time" id="checkout_time" name="checkout_time" value="<?= $v('checkout_time', '12:00') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="status">Destination Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="active" <?= $oldStatus === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $oldStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
                <div class="form-text">Dipakai saat Publish. Save as Draft selalu berstatus draft (tidak tampil di publik).</div>
            </div>
        </div>
    </section>

    <!-- G. Form Actions -->
    <div class="d-flex flex-wrap gap-2 mb-5">
        <button class="btn btn-travana" type="submit" name="action" value="publish">Publish Destination</button>
        <button class="btn btn-sand" type="submit" name="action" value="draft" formnovalidate>Save as Draft</button>
        <a class="btn btn-outline-travana" href="<?= url('admin/destinations.php') ?>" data-confirm="Batalkan dan buang perubahan?">Cancel</a>
    </div>
</form>

<script>
(function () {
    const MAX_SIZE = 2 * 1024 * 1024, MAX_GALLERY = 6;
    const TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    const errorBox = document.getElementById('imageError');

    // Slug otomatis dari nama, berhenti kalau slug diedit manual
    const nameInput = document.getElementById('name');
    const slugInput = document.getElementById('slug');
    let slugTouched = slugInput.value !== '';
    const slugify = t => t.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    nameInput.addEventListener('input', () => { if (!slugTouched) slugInput.value = slugify(nameInput.value); });
    slugInput.addEventListener('input', () => { slugTouched = slugInput.value !== ''; });

    function validFile(f) {
        if (!TYPES.includes(f.type)) { errorBox.textContent = f.name + ': format harus JPG, PNG, atau WEBP.'; return false; }
        if (f.size > MAX_SIZE) { errorBox.textContent = f.name + ': ukuran lebih dari 2 MB.'; return false; }
        return true;
    }

    function thumb(file, onRemove, size) {
        const wrap = document.createElement('div');
        wrap.className = 'position-relative';
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.alt = file.name;
        img.style.cssText = 'width:' + size + 'px;height:' + Math.round(size * 0.7) + 'px;object-fit:cover;border-radius:.6rem';
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-sm btn-danger position-absolute top-0 end-0 m-1 py-0 px-2';
        btn.setAttribute('aria-label', 'Remove image');
        btn.textContent = '\u00d7';
        btn.addEventListener('click', onRemove);
        wrap.append(img, btn);
        return wrap;
    }

    // Main image
    const mainInput = document.getElementById('main_image');
    const mainPreview = document.getElementById('mainPreview');
    mainInput.addEventListener('change', () => {
        errorBox.textContent = '';
        mainPreview.innerHTML = '';
        const f = mainInput.files[0];
        if (!f) return;
        if (!validFile(f)) { mainInput.value = ''; return; }
        mainPreview.append(thumb(f, () => { mainInput.value = ''; mainPreview.innerHTML = ''; }, 220));
    });

    // Gallery: daftar file dipegang di JS supaya bisa dihapus satu per satu
    const gInput = document.getElementById('gallery');
    const gPreview = document.getElementById('galleryPreview');
    let files = [];
    function sync() {
        const dt = new DataTransfer();
        files.forEach(f => dt.items.add(f));
        gInput.files = dt.files;
        gPreview.innerHTML = '';
        files.forEach((f, i) => gPreview.append(thumb(f, () => { files.splice(i, 1); sync(); }, 110)));
    }
    gInput.addEventListener('change', () => {
        errorBox.textContent = '';
        for (const f of gInput.files) {
            if (files.length >= MAX_GALLERY) { errorBox.textContent = 'Maksimal ' + MAX_GALLERY + ' foto galeri.'; break; }
            if (files.some(x => x.name === f.name && x.size === f.size)) continue;
            if (validFile(f)) files.push(f);
        }
        sync();
    });
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
