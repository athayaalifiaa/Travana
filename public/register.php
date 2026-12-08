<?php
require_once __DIR__ . '/../includes/auth.php';
if (isLoggedIn()) {
    redirect('public/index.php');
}
$error = flash('error');
$old   = flash('old') ?? [];
$pageTitle = 'Register';
include __DIR__ . '/../includes/header.php';
?>
<div class="container section">
    <form class="card p-4 mx-auto auth-card" method="post" action="<?= url('actions/register-process.php') ?>">
        <h2 class="mb-3">Daftar Akun</h2>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <?= csrfField() ?>
        <label class="form-label" for="name">Nama lengkap</label>
        <input class="form-control mb-3" id="name" name="name" maxlength="100" value="<?= e($old['name'] ?? '') ?>" required>
        <label class="form-label" for="email">Email</label>
        <input class="form-control mb-3" type="email" id="email" name="email" maxlength="100" value="<?= e($old['email'] ?? '') ?>" required>
        <label class="form-label" for="phone">No. HP</label>
        <input class="form-control mb-3" type="tel" id="phone" name="phone" maxlength="20" value="<?= e($old['phone'] ?? '') ?>" required>
        <label class="form-label" for="password">Password (minimal 8 karakter)</label>
        <input class="form-control mb-3" type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
        <label class="form-label" for="password_confirm">Ulangi password</label>
        <input class="form-control mb-2" type="password" id="password_confirm" name="password_confirm" minlength="8" autocomplete="new-password" required>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="show" data-show-password>
            <label class="form-check-label" for="show">Tampilkan password</label>
        </div>
        <button class="btn btn-travana mb-3" type="submit">Daftar</button>
        <p class="mb-0 text-center">Sudah punya akun? <a href="<?= url('public/login.php') ?>">Login</a></p>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
