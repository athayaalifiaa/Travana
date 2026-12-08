<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('user');

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
$old  = (flash('old') ?? []) + $user;

$photo = basename((string) ($user['photo'] ?? ''));
$photo = $photo !== '' && is_file(__DIR__ . '/../assets/uploads/' . $photo) ? url('assets/uploads/' . $photo) : '';

$pageTitle = 'Edit Profil'; $activePage = 'profile'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<a class="d-inline-block mb-3" href="<?= url('user/profile.php') ?>">&larr; Kembali ke Profil</a>

<form id="profileForm" method="post" action="<?= url('actions/profile-process.php') ?>" enctype="multipart/form-data">
    <?= csrfField() ?>
    <input type="hidden" name="remove_photo" id="removePhoto" value="0">

    <!-- A. Foto profil -->
    <section class="card p-4 mb-3">
        <h5>Foto Profil</h5>
        <div class="d-flex align-items-center flex-wrap gap-3">
            <img class="avatar" id="photoPreview" src="<?= e($photo) ?>" alt="Pratinjau foto profil" <?= $photo ? '' : 'hidden' ?>>
            <div class="avatar" id="photoEmpty" aria-hidden="true" <?= $photo ? 'hidden' : '' ?>><?= e(strtoupper(substr($user['name'], 0, 1))) ?></div>
            <div class="flex-grow-1">
                <label class="form-label" for="photo">Upload atau ganti foto (JPG, PNG, WEBP, maks. 2 MB)</label>
                <input class="form-control mb-2" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
                <button class="btn btn-sm btn-outline-danger" type="button" id="deletePhoto">Hapus Foto</button>
            </div>
        </div>
    </section>

    <!-- B. Informasi pribadi -->
    <section class="card p-4 mb-3">
        <h5>Informasi Pribadi</h5>
        <div class="row g-3">
            <div class="col-md-12">
                <label class="form-label" for="name">Nama lengkap</label>
                <input class="form-control" id="name" name="name" maxlength="100" value="<?= e($old['name']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="birth_date">Tanggal lahir</label>
                <input class="form-control" type="date" id="birth_date" name="birth_date" max="<?= date('Y-m-d') ?>" value="<?= e($old['birth_date'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="gender">Jenis kelamin</label>
                <select class="form-select" id="gender" name="gender">
                    <option value="">Pilih</option>
                    <option value="male" <?= ($old['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="female" <?= ($old['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>
            <div class="col-md-12">
                <label class="form-label" for="address">Alamat lengkap</label>
                <textarea class="form-control" id="address" name="address" rows="3" maxlength="255"><?= e($old['address'] ?? '') ?></textarea>
            </div>
        </div>
    </section>

    <!-- C. Informasi kontak -->
    <section class="card p-4 mb-3">
        <h5>Informasi Kontak</h5>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" type="email" id="email" name="email" maxlength="100" value="<?= e($old['email']) ?>" required>
                <div class="form-text">Mengganti email memerlukan password saat ini.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="phone">Nomor telepon</label>
                <input class="form-control" type="tel" id="phone" name="phone" maxlength="20" pattern="[0-9+\- ]{8,20}" value="<?= e($old['phone']) ?>" required>
                <div class="form-text">8-20 karakter: angka, spasi, + atau -.</div>
            </div>
        </div>
    </section>

    <!-- D. Keamanan akun -->
    <section class="card p-4 mb-3">
        <h5>Keamanan Akun</h5>
        <p class="small">Kosongkan password baru jika tidak ingin mengganti.</p>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="current_password">Password saat ini</label>
                <input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="password">Password baru</label>
                <input class="form-control" type="password" id="password" name="password" minlength="8" autocomplete="new-password">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="password_confirm">Konfirmasi password baru</label>
                <input class="form-control" type="password" id="password_confirm" name="password_confirm" minlength="8" autocomplete="new-password">
            </div>
        </div>
        <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" id="show" data-show-password>
            <label class="form-check-label" for="show">Tampilkan password</label>
        </div>
    </section>

    <!-- E. Tombol aksi -->
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-travana" type="submit">Simpan Perubahan</button>
        <button class="btn btn-sand" type="reset">Batalkan</button>
        <a class="btn btn-outline-travana" href="<?= url('user/profile.php') ?>">Kembali ke Profil</a>
    </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
