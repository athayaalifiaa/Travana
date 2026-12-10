<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/contact.php';

$success = flash('success');
$error   = flash('error');
$old     = (flash('old') ?? []) + [
    'name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'category' => '', 'message' => '',
];

// Semua data berikut masih dummy
$contacts = [
    [uiIcon('mail'),     'Email',              'halo@travana.test'],
    [uiIcon('phone'),    'Telepon / WhatsApp', '0812-0000-0000'],
    [uiIcon('building'), 'Alamat Kantor',      'Belum tersedia'],
    [uiIcon('clock'),    'Jam Operasional',    'Senin - Sabtu, 08.00 - 17.00 WIB'],
];

$pageTitle  = 'Kontak';
$activePage = 'contact';
include __DIR__ . '/../includes/header.php';
?>
<!-- 1. Hero -->
<section class="hero hero-about text-center" style="--hero-image: url('<?= imageUrl('lake.jpg') ?>')">
    <div class="container">
        <h1>Get in Touch</h1>
        <p class="lead mb-0">Ada pertanyaan tentang rencana liburanmu? Kirim pesan ke tim Travana.</p>
    </div>
</section>

<!-- 2. Contact information -->
<section class="container section">
    <div class="row g-3 text-center">
        <?php foreach ($contacts as [$icon, $label, $value]): ?>
        <div class="col-lg-3 col-sm-6">
            <div class="card p-4 h-100">
                <div class="why-icon"><?= $icon ?></div>
                <h5><?= $label ?></h5>
                <p class="mb-0 text-break"><?= $value ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <p class="small text-center mt-3 mb-0">Data kontak di atas hanya contoh untuk keperluan proyek.</p>
</section>

<!-- 3. Contact form -->
<section class="bg-white" id="form">
    <div class="container section">
        <form class="mx-auto contact-form" method="post" action="<?= url('actions/contact-process.php') ?>">
            <h2 class="mb-3">Kirim Pesan</h2>
            <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <?= csrfField() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="name">Nama lengkap</label>
                    <input class="form-control" id="name" name="name" maxlength="100" value="<?= e($old['name']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" maxlength="100" value="<?= e($old['email']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="phone">Nomor telepon</label>
                    <input class="form-control" type="tel" id="phone" name="phone" maxlength="20" pattern="[0-9+\- ]{8,20}" value="<?= e($old['phone']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="category">Kategori pertanyaan</label>
                    <select class="form-select" id="category" name="category" required>
                        <option value="">Pilih kategori</option>
                        <?php foreach (CONTACT_CATEGORIES as $value => $label): ?>
                            <option value="<?= $value ?>" <?= $old['category'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="subject">Subjek pesan</label>
                    <input class="form-control" id="subject" name="subject" maxlength="150" value="<?= e($old['subject']) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="message">Isi pesan</label>
                    <textarea class="form-control" id="message" name="message" rows="5" maxlength="2000" required><?= e($old['message']) ?></textarea>
                </div>
                <div class="col-12"><button class="btn btn-travana px-4" type="submit">Send Message</button></div>
            </div>
        </form>
    </div>
</section>

<!-- 4. Location -->
<section class="container section">
    <h2>Our Location</h2>
    <p>Alamat kantor Travana belum tersedia.</p>
    <div class="map-placeholder"><?= uiGlyph('map') ?> Area peta (placeholder)</div>
</section>

<!-- 5. CTA -->
<section class="container pb-5">
    <div class="cta text-center">
        <h2>Sudah Siap Berlibur?</h2>
        <p class="mb-4">Jelajahi pilihan destinasi glamping di Travana.</p>
        <a class="btn btn-sand btn-lg" href="<?= url('public/destinations.php') ?>">Explore Destinations</a>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
