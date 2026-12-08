<?php
require_once __DIR__ . '/../includes/auth.php';
if (isLoggedIn()) {
    redirect('public/index.php');
}
$error   = flash('error');
$success = flash('success');
$pageTitle = 'Login';
include __DIR__ . '/../includes/header.php';
?>
<div class="container section">
    <form class="card p-4 mx-auto auth-card" method="post" action="<?= url('actions/login-process.php') ?>">
        <h2 class="mb-3">Login</h2>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
        <?= csrfField() ?>
        <label class="form-label" for="email">Email</label>
        <input class="form-control mb-3" type="email" id="email" name="email" value="<?= e(flash('email')) ?>" autocomplete="email" required>
        <label class="form-label" for="password">Password</label>
        <input class="form-control mb-2" type="password" id="password" name="password" autocomplete="current-password" required>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="show" data-show-password>
            <label class="form-check-label" for="show">Tampilkan password</label>
        </div>
        <div class="d-grid gap-2">
            <button class="btn btn-travana auth-btn" type="submit">Masuk</button>
            <div class="auth-divider">Belum punya akun?</div>
            <a class="btn btn-outline-travana auth-btn" href="<?= url('public/register.php') ?>">Daftar Akun</a>
        </div>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
