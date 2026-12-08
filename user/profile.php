<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('user');

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$edit  = query('edit') === '1';
$photo = basename((string) ($user['photo'] ?? ''));
$photo = $photo !== '' && is_file(__DIR__ . '/../assets/uploads/' . $photo) ? url('assets/uploads/' . $photo) : '';

$pageTitle = $edit ? 'Edit Profil' : 'Profil Saya'; $activePage = 'profile'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<!-- Navigasi -->
<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-sm btn-outline-travana" href="<?= url('user/dashboard.php') ?>">Dashboard</a>
    <a class="btn btn-sm btn-outline-travana" href="<?= url('user/history.php') ?>">Riwayat Booking</a>
</div>

<!-- Foto dan identitas -->
<section class="card p-4 mb-3">
    <div class="d-flex align-items-center flex-wrap gap-3">
        <?php if ($photo): ?>
            <img class="avatar" src="<?= e($photo) ?>" alt="Foto profil">
        <?php else: ?>
            <div class="avatar" aria-hidden="true"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></div>
        <?php endif; ?>
        <div class="flex-grow-1">
            <h2 class="h4 mb-1"><?= e($user['name']) ?></h2>
            <span class="text-break"><?= e($user['email']) ?></span>
        </div>
        <?php if (!$edit): ?>
            <a class="btn btn-travana" href="?edit=1">Edit Profil</a>
        <?php endif; ?>
    </div>
</section>

<?php if ($edit): ?>
<form class="card p-4" method="post" action="<?= url('actions/profile-process.php') ?>" enctype="multipart/form-data">
    <?= csrfField() ?>
    <label class="form-label" for="photo">Foto profil (JPG, PNG, atau WEBP, maks. 2 MB)</label>
    <input class="form-control mb-3" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">

    <h5>Informasi Pribadi</h5>
    <label class="form-label" for="name">Nama lengkap</label>
    <input class="form-control mb-3" id="name" name="name" maxlength="100" value="<?= e($user['name']) ?>" required>
    <label class="form-label" for="birth_date">Tanggal lahir</label>
    <input class="form-control mb-3" type="date" id="birth_date" name="birth_date" max="<?= date('Y-m-d') ?>" value="<?= e($user['birth_date'] ?? '') ?>">
    <label class="form-label" for="address">Alamat</label>
    <textarea class="form-control mb-3" id="address" name="address" rows="2" maxlength="255"><?= e($user['address'] ?? '') ?></textarea>

    <h5>Informasi Kontak</h5>
    <label class="form-label">Email (tidak bisa diubah)</label>
    <input class="form-control mb-3" value="<?= e($user['email']) ?>" disabled>
    <label class="form-label" for="phone">No. HP</label>
    <input class="form-control mb-3" type="tel" id="phone" name="phone" maxlength="20" value="<?= e($user['phone']) ?>" required>

    <h5>Ganti Password</h5>
    <p class="small">Kosongkan jika tidak ingin mengganti.</p>
    <label class="form-label" for="current_password">Password saat ini</label>
    <input class="form-control mb-3" type="password" id="current_password" name="current_password" autocomplete="current-password">
    <label class="form-label" for="password">Password baru</label>
    <input class="form-control mb-3" type="password" id="password" name="password" minlength="8" autocomplete="new-password">

    <div class="d-flex gap-2">
        <button class="btn btn-travana" type="submit">Simpan</button>
        <a class="btn btn-sand" href="<?= url('user/profile.php') ?>">Batal</a>
    </div>
</form>
<?php else: ?>
<?php
$sections = [
    'Informasi Pribadi' => [
        'Nama lengkap'  => $user['name'],
        'Tanggal lahir' => !empty($user['birth_date']) ? tanggal($user['birth_date']) : '-',
        'Alamat'        => ($user['address'] ?? '') ?: '-',
    ],
    'Informasi Kontak' => [
        'Email'  => $user['email'],
        'No. HP' => $user['phone'] ?: '-',
    ],
    'Informasi Akun' => [
        'Jenis akun' => ucfirst($user['role']),
        'Status'     => $user['status'] === 'active' ? 'Aktif' : 'Nonaktif',
        'Bergabung'  => tanggal($user['created_at']),
    ],
];
foreach ($sections as $title => $rows): ?>
<section class="card p-4 mb-3">
    <h5><?= $title ?></h5>
    <dl class="row mb-0">
        <?php foreach ($rows as $label => $value): ?>
            <dt class="col-sm-4"><?= $label ?></dt>
            <dd class="col-sm-8 text-break"><?= e($value) ?></dd>
        <?php endforeach; ?>
    </dl>
</section>
<?php endforeach; ?>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
