<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('user');

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$photo = basename((string) ($user['photo'] ?? ''));
$photo = $photo !== '' && is_file(__DIR__ . '/../assets/uploads/' . $photo) ? url('assets/uploads/' . $photo) : '';

$pageTitle = 'Profil Saya'; $activePage = 'profile'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<!-- Navigasi -->
<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-sm btn-outline-travana" href="<?= url('user/dashboard.php') ?>">Dashboard</a>
    <a class="btn btn-sm btn-outline-travana" href="<?= url('user/history.php') ?>">Riwayat Booking</a>
    <a class="btn btn-sm btn-outline-travana" href="<?= url('user/change-password.php') ?>">Ubah Password</a>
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
        <a class="btn btn-travana" href="<?= url('user/edit-profile.php') ?>">Edit Profil</a>
    </div>
</section>

<?php
$sections = [
    'Informasi Pribadi' => [
        'Nama lengkap'  => $user['name'],
        'Tanggal lahir' => !empty($user['birth_date']) ? tanggal($user['birth_date']) : '-',
        'Jenis kelamin' => ['male' => 'Laki-laki', 'female' => 'Perempuan'][$user['gender'] ?? ''] ?? '-',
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
<?php include __DIR__ . '/../includes/footer.php'; ?>
