<?php
require_once __DIR__ . '/../includes/helpers.php';

$missions = [
    'Memudahkan pencarian dan pemesanan glamping dalam satu platform.',
    'Menyediakan informasi harga, fasilitas, dan ketersediaan yang jelas.',
    'Menghadirkan pilihan sewa perlengkapan camping yang praktis.',
    'Mengajak pengguna menikmati alam secara bertanggung jawab.',
];
$reasons = [
    ['&#127957;', 'Destinasi Alam',    'Pilihan glamping di hutan pinus, danau, gunung, dan pantai.'],
    ['&#128197;', 'Booking Mudah',     'Cek ketersediaan kamar sesuai tanggal sebelum memesan.'],
    ['&#128176;', 'Harga Transparan',  'Rincian biaya ditampilkan sebelum konfirmasi.'],
    ['&#128737;', 'Pilihan Asuransi',  'Perlindungan jika rencana menginap berubah.'],
];
$values = [
    'Peduli Alam' => 'Menjaga kebersihan dan kelestarian tempat yang dikunjungi.',
    'Kenyamanan'  => 'Menikmati alam tanpa repot menyiapkan semuanya sendiri.',
    'Kejujuran'   => 'Menyampaikan informasi dan kebijakan apa adanya.',
    'Kebersamaan' => 'Menciptakan momen hangat bersama keluarga dan teman.',
];

$pageTitle  = 'Tentang Kami';
$activePage = 'about';
include __DIR__ . '/../includes/header.php';
?>
<!-- 1. Hero -->
<section class="hero hero-about text-center" style="--hero-image: url('<?= imageUrl('pinus.jpg') ?>')">
    <div class="container">
        <h1>Explore &middot; Stay &middot; Enjoy</h1>
        <p class="lead mb-0">Menginap di alam, nyaman seperti di rumah.</p>
    </div>
</section>

<!-- 2. About Travana -->
<section class="container section">
    <div class="row g-4 align-items-center">
        <div class="col-lg-6">
            <h2>Tentang Travana</h2>
            <p>Travana adalah platform layanan wisata glamping yang membantu kamu mencari tempat menginap di alam,
               melihat fasilitas dan tarif, lalu memesannya secara online.</p>
            <p class="mb-0">Selain glamping, Travana juga menyediakan layanan penyewaan perlengkapan camping seperti
               tenda, sleeping bag, dan kompor portable.</p>
        </div>
        <div class="col-lg-6"><img class="about-photo" src="<?= imageUrl('lake.jpg') ?>" alt="Glamping di tepi danau"></div>
    </div>
</section>

<!-- 3. Our Story -->
<section class="bg-white">
    <div class="container section">
        <div class="row g-4 align-items-center flex-lg-row-reverse">
            <div class="col-lg-6">
                <h2>Cerita Kami</h2>
                <p>Travana berawal dari satu masalah sederhana: ingin berlibur ke alam, tetapi informasi tempat,
                   harga, dan perlengkapan sering tersebar dan membingungkan.</p>
                <p class="mb-0">Dari situ Travana dirancang sebagai satu tempat untuk merencanakan perjalanan,
                   mulai dari memilih lokasi sampai menyiapkan perlengkapan.</p>
            </div>
            <div class="col-lg-6"><img class="about-photo" src="<?= imageUrl('bromo.jpg') ?>" alt="Glamping berlatar gunung"></div>
        </div>
    </div>
</section>

<!-- 4. Visi dan Misi -->
<section class="container section">
    <h2 class="text-center mb-4">Visi dan Misi</h2>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card p-4 h-100">
                <h4>Visi</h4>
                <p class="mb-0">Menjadi platform wisata alam yang memudahkan siapa saja menikmati pengalaman glamping
                   yang nyaman, aman, dan berkesan.</p>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card p-4 h-100">
                <h4>Misi</h4>
                <ol class="mb-0 ps-3">
                    <?php foreach ($missions as $mission): ?><li><?= $mission ?></li><?php endforeach; ?>
                </ol>
            </div>
        </div>
    </div>
</section>

<!-- 5. Why Choose Travana -->
<section class="bg-white">
    <div class="container section text-center">
        <h2 class="mb-4">Kenapa Memilih Travana?</h2>
        <div class="row g-4">
            <?php foreach ($reasons as [$icon, $title, $text]): ?>
            <div class="col-lg-3 col-sm-6">
                <div class="why-icon"><?= $icon ?></div>
                <h5><?= $title ?></h5>
                <p class="mb-0"><?= $text ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 6. Our Values -->
<section class="container section">
    <h2 class="text-center mb-4">Nilai Kami</h2>
    <div class="row g-4">
        <?php foreach ($values as $title => $text): ?>
        <div class="col-lg-3 col-sm-6">
            <div class="card value-card p-4 h-100">
                <h5><?= $title ?></h5>
                <p class="mb-0"><?= $text ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- 7. CTA -->
<section class="container pb-5">
    <div class="cta text-center">
        <h2>Siap Menjelajah?</h2>
        <p class="mb-4">Temukan tempat glamping untuk perjalananmu berikutnya.</p>
        <a class="btn btn-sand btn-lg" href="<?= url('public/destinations.php') ?>">Jelajahi Destinasi</a>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
