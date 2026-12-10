<?php
$menu = [
    'home'         => ['Home',      'public/index.php'],
    'destinations' => ['Destinasi', 'public/destinations.php'],
    'articles'     => ['Artikel',   'public/articles.php'],
    'check'        => ['Cek Booking', 'public/check-booking.php'],
    'about'        => ['Tentang Kami', 'public/about.php'],
    'contact'      => ['Kontak',       'public/contact.php'],
    'faq'          => ['FAQ',          'public/faq.php'],
];
?>
<nav class="navbar navbar-expand-xl navbar-dark navbar-travana sticky-top">
    <div class="container">
        <a class="navbar-brand brand brand-with-logo" href="<?= url('public/index.php') ?>">
            <img class="brand-logo" src="<?= url('assets/images/logo-mark.png') ?>" width="46" height="46" alt="">
            <img class="brand-wordmark" src="<?= url('assets/images/wordmark-light.png') ?>" height="26" alt="Travana">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-xl-center gap-xl-2">
                <?php foreach ($menu as $key => [$label, $path]): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === $key ? 'active' : '' ?>" href="<?= url($path) ?>"><?= $label ?></a>
                </li>
                <?php endforeach; ?>
                <li class="nav-item">
                    <?php if (isLoggedIn()): ?>
                        <div class="d-flex gap-2">
                        <a class="btn btn-sand" href="<?= dashboardUrl() ?>">Dashboard</a>
                        <form method="post" action="<?= url('actions/logout.php') ?>">
                            <?= csrfField() ?>
                            <button class="btn btn-outline-light" type="submit">Logout</button>
                        </form>
                        </div>
                    <?php else: ?>
                        <a class="btn btn-sand" href="<?= url('public/login.php') ?>">Login</a>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </div>
</nav>
