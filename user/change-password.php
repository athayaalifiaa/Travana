<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('user');

$pageTitle = 'Ubah Password'; $activePage = 'profile'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';

$fields = [
    'current_password' => ['Password lama',            'current-password'],
    'password'         => ['Password baru',            'new-password'],
    'password_confirm' => ['Konfirmasi password baru', 'new-password'],
];
?>
<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= url('user/dashboard.php') ?>">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= url('user/profile.php') ?>">Profil</a></li>
        <li class="breadcrumb-item active" aria-current="page">Ubah Password</li>
    </ol>
</nav>
<!-- Page header -->
<p>Ganti password secara berkala agar akun kamu tetap aman.</p>

<div class="row g-3">
    <!-- Navigasi akun -->
    <aside class="col-lg-3">
        <div class="list-group account-nav">
            <a class="list-group-item list-group-item-action" href="<?= url('user/profile.php') ?>">Profil Saya</a>
            <a class="list-group-item list-group-item-action" href="<?= url('user/edit-profile.php') ?>">Edit Profil</a>
            <a class="list-group-item list-group-item-action active" href="<?= url('user/change-password.php') ?>" aria-current="page">Ubah Password</a>
        </div>
    </aside>

    <div class="col-lg-9">
        <form class="card p-4 mb-3" id="passwordForm" method="post" action="<?= url('actions/password-process.php') ?>">
            <?= csrfField() ?>
            <?php foreach ($fields as $name => [$label, $autocomplete]): ?>
            <div class="mb-3">
                <label class="form-label" for="<?= $name ?>"><?= $label ?></label>
                <div class="input-group">
                    <input class="form-control" type="password" id="<?= $name ?>" name="<?= $name ?>" autocomplete="<?= $autocomplete ?>"
                           <?= $name === 'current_password' ? '' : 'minlength="8"' ?> required>
                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="<?= $name ?>" aria-label="Tampilkan <?= strtolower($label) ?>">Lihat</button>
                </div>
                <?php if ($name === 'password'): ?>
                    <div class="progress mt-2" style="height: 8px"><div class="progress-bar" id="strengthBar" style="width: 0"></div></div>
                    <div class="form-text" id="strengthText">Minimal 8 karakter.</div>
                <?php elseif ($name === 'password_confirm'): ?>
                    <div class="form-text" id="matchText"></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <!-- Action -->
            <div class="d-flex gap-2">
                <button class="btn btn-travana" type="submit">Simpan</button>
                <a class="btn btn-sand" href="<?= url('user/profile.php') ?>">Batalkan</a>
            </div>
        </form>

        <!-- Security notice -->
        <div class="alert alert-warning mb-0">
            <strong>Informasi keamanan</strong>
            <ul class="mb-0">
                <li>Gunakan gabungan huruf besar, huruf kecil, angka, dan simbol.</li>
                <li>Jangan pakai password yang sama dengan akun lain.</li>
                <li>Jangan bagikan password kepada siapa pun, termasuk staff.</li>
            </ul>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
