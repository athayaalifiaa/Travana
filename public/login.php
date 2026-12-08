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
        <input class="form-control mb-3" type="email" id="email" name="email" required>
        <label class="form-label" for="password">Password</label>
        <input class="form-control mb-3" type="password" id="password" name="password" required>
        <button class="btn btn-travana mb-3" type="submit">Masuk</button>
        <p class="mb-0 text-center">Belum punya akun? <a href="<?= url('public/register.php') ?>">Daftar</a></p>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
