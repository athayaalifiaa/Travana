<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

$stmt = $pdo->prepare('SELECT name, email, phone, role, status, created_at FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();
$old = flash('old') ?? [];

$stats = $pdo->prepare('SELECT COUNT(*) AS total, MAX(created_at) AS last_at FROM staff_logs WHERE staff_id = ?');
$stats->execute([$_SESSION['user_id']]);
$activity = $stats->fetch();

$pageTitle = 'Admin Profile'; $activePage = 'profile'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<section class="card p-4 mb-3">
    <div class="d-flex align-items-center flex-wrap gap-3">
        <div class="avatar" aria-hidden="true"><?= e(strtoupper(substr($admin['name'], 0, 1))) ?></div>
        <div class="flex-grow-1">
            <h2 class="h4 mb-1"><?= e($admin['name']) ?></h2>
            <span class="text-break"><?= e($admin['email']) ?></span>
        </div>
        <a class="btn btn-outline-travana" href="<?= url('admin/activity-logs.php?staff=' . (int) $_SESSION['user_id']) ?>">Lihat Aktivitas Saya</a>
    </div>
    <dl class="row mt-4 mb-0">
        <dt class="col-sm-4">Jenis akun</dt><dd class="col-sm-8"><?= e(ucfirst($admin['role'])) ?></dd>
        <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= $admin['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?></dd>
        <dt class="col-sm-4">Bergabung</dt><dd class="col-sm-8"><?= tanggal($admin['created_at']) ?></dd>
        <dt class="col-sm-4">Tindakan tercatat</dt>
        <dd class="col-sm-8"><?= (int) $activity['total'] ?><?= $activity['last_at'] ? ' (terakhir ' . e(date('d/m/Y H:i', strtotime($activity['last_at']))) . ')' : '' ?></dd>
    </dl>
</section>

<form class="card p-4 mb-3" method="post" action="<?= url('admin/profile-process.php') ?>">
    <?= csrfField() ?>
    <input type="hidden" name="do" value="info">
    <h5>Ubah Data Diri</h5>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="name">Nama lengkap</label>
            <input class="form-control" id="name" name="name" maxlength="100" value="<?= e($old['name'] ?? $admin['name']) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="phone">No. HP</label>
            <input class="form-control" id="phone" name="phone" maxlength="20" value="<?= e($old['phone'] ?? $admin['phone']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="email">Email (diubah lewat menu Kelola Akun)</label>
            <input class="form-control" id="email" value="<?= e($admin['email']) ?>" disabled>
        </div>
        <div class="col-12"><button class="btn btn-travana" type="submit">Simpan</button></div>
    </div>
</form>

<form class="card p-4" method="post" action="<?= url('admin/profile-process.php') ?>">
    <?= csrfField() ?>
    <input type="hidden" name="do" value="password">
    <h5>Ubah Password</h5>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label" for="current_password">Password lama</label>
            <input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="password">Password baru (min. 8 karakter)</label>
            <input class="form-control" type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="password_confirm">Ulangi password baru</label>
            <input class="form-control" type="password" id="password_confirm" name="password_confirm" minlength="8" autocomplete="new-password" required>
        </div>
        <div class="col-12 d-flex align-items-center gap-3">
            <button class="btn btn-travana" type="submit">Ubah Password</button>
            <label class="small"><input type="checkbox" data-show-password> Tampilkan password</label>
        </div>
    </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
