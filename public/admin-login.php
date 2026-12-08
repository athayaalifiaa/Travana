<?php
require_once __DIR__ . '/../includes/auth.php';
if (isLoggedIn()) {
    header('Location: ' . dashboardUrl());
    exit;
}
$error   = flash('error');
$success = flash('success');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Admin Portal | Travana</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<main class="admin-login">
    <form class="card p-4 auth-card" method="post" action="<?= url('actions/admin-login-process.php') ?>">
        <div class="text-center mb-3">
            <span class="brand">travana.</span>
            <h1 class="h4 mt-2 mb-1">Admin Portal</h1>
            <p class="small mb-0">Khusus pengelola Travana</p>
        </div>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
        <?= csrfField() ?>
        <label class="form-label" for="email">Email</label>
        <input class="form-control mb-3" type="email" id="email" name="email" value="<?= e(flash('email')) ?>" autocomplete="username" required>
        <label class="form-label" for="password">Password</label>
        <input class="form-control mb-2" type="password" id="password" name="password" autocomplete="current-password" required>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="show" data-show-password>
            <label class="form-check-label" for="show">Tampilkan password</label>
        </div>
        <div class="d-grid gap-2">
            <button class="btn btn-travana auth-btn" type="submit">Masuk</button>
            <a class="btn btn-outline-travana auth-btn" href="<?= url('public/index.php') ?>">Kembali ke Beranda</a>
        </div>
    </form>
</main>
<script src="<?= url('assets/js/script.js') ?>"></script>
</body>
</html>
