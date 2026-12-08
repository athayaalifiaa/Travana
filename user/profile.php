<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('user');

$stmt = $pdo->prepare('SELECT name, email, phone FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$pageTitle = 'Profil Saya'; $activePage = 'profile'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<form class="card p-4 auth-card" method="post" action="<?= url('actions/profile-process.php') ?>">
    <?= csrfField() ?>
    <label class="form-label" for="name">Nama</label>
    <input class="form-control mb-3" id="name" name="name" maxlength="100" value="<?= e($user['name']) ?>" required>
    <label class="form-label">Email</label>
    <input class="form-control mb-3" value="<?= e($user['email']) ?>" disabled>
    <label class="form-label" for="phone">No. HP</label>
    <input class="form-control mb-3" id="phone" name="phone" maxlength="20" value="<?= e($user['phone']) ?>" required>
    <label class="form-label" for="password">Password baru (kosongkan jika tidak diganti)</label>
    <input class="form-control mb-3" type="password" id="password" name="password" minlength="8" autocomplete="new-password">
    <button class="btn btn-travana" type="submit">Simpan</button>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
