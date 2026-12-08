<?php
require_once __DIR__ . '/../includes/helpers.php';

$categories = [
    'booking' => 'Booking',
    'payment' => 'Pembayaran',
    'cancel'  => 'Pembatalan & Refund',
    'account' => 'Akun',
];

// [kategori, pertanyaan, jawaban]
$faqs = [
    ['booking', 'Bagaimana cara booking glamping?', 'Pilih destinasi, klik Booking Sekarang, isi tanggal, jumlah pengunjung, tipe kamar, dan data pemesan, lalu periksa ringkasan dan konfirmasi.'],
    ['booking', 'Apakah harus punya akun untuk booking?', 'Ya. Kamu perlu daftar atau login terlebih dahulu.'],
    ['booking', 'Bagaimana jika kamar penuh?', 'Ubah tanggal menginap, jumlah kamar, atau pilih tipe kamar dan destinasi lain.'],
    ['booking', 'Di mana saya melihat kode booking?', 'Buka Dashboard, pilih Riwayat Booking, lalu klik Lihat Detail.'],
    ['payment', 'Metode pembayaran apa yang tersedia?', 'Transfer bank, e-wallet, dan QRIS. Semuanya simulasi, tidak ada uang yang ditransfer.'],
    ['payment', 'Berapa batas waktu pembayaran?', 'Pembayaran harus diselesaikan dalam 60 menit. Lewat dari itu booking otomatis dibatalkan.'],
    ['cancel', 'Bagaimana cara membatalkan booking?', 'Buka menu Pengajuan Pembatalan di dashboard, pilih booking, isi alasan, lalu tunggu keputusan staff. Pembatalan hanya bisa diajukan sebelum tanggal menginap.'],
    ['cancel', 'Berapa refund yang saya dapat?', 'Dengan asuransi, batal lebih dari 3 hari sebelum menginap mendapat refund penuh, dan 3 hari atau kurang mendapat 50%. Tanpa asuransi tidak ada refund.'],
    ['cancel', 'Apa yang terjadi jika pembatalan ditolak?', 'Booking tetap aktif dan bisa digunakan sesuai jadwal.'],
    ['account', 'Bagaimana cara mengubah data profil?', 'Buka Profil Saya, lalu klik Edit Profil.'],
    ['account', 'Bagaimana cara mengubah password?', 'Buka Profil Saya, lalu pilih Ubah Password. Kamu perlu memasukkan password lama.'],
];

$pageTitle  = 'FAQ';
$activePage = 'faq';
include __DIR__ . '/../includes/header.php';
?>
<!-- 2. Hero + search -->
<section class="page-header text-center">
    <div class="container">
        <h1>Frequently Asked Questions</h1>
        <p>Cari jawaban seputar layanan Travana.</p>
        <input class="form-control form-control-lg mx-auto faq-search" type="search" id="faqSearch" placeholder="Cari pertanyaan..." aria-label="Cari pertanyaan">
    </div>
</section>

<section class="container section faq-wrap">
    <!-- 3. Categories -->
    <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
        <button class="btn btn-travana faq-filter" type="button" data-category="" aria-pressed="true">Semua</button>
        <?php foreach ($categories as $key => $label): ?>
            <button class="btn btn-outline-travana faq-filter" type="button" data-category="<?= $key ?>" aria-pressed="false"><?= e($label) ?></button>
        <?php endforeach; ?>
    </div>

    <!-- 4. Accordion -->
    <div class="accordion" id="faqList">
        <?php foreach ($faqs as $i => [$category, $question, $answer]): ?>
        <div class="accordion-item faq-item" data-category="<?= $category ?>">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>" aria-expanded="false" aria-controls="faq<?= $i ?>">
                    <?= e($question) ?>
                </button>
            </h2>
            <div class="accordion-collapse collapse" id="faq<?= $i ?>" data-bs-parent="#faqList">
                <div class="accordion-body"><?= e($answer) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="alert alert-light text-center" id="faqEmpty" hidden>Pertanyaan tidak ditemukan.</div>
</section>

<!-- 5. Still have questions -->
<section class="container pb-5">
    <div class="cta text-center">
        <h2>Still Have Questions?</h2>
        <p class="mb-4">Belum menemukan jawabannya? Kirim pesan ke tim kami.</p>
        <a class="btn btn-sand btn-lg" href="<?= url('public/contact.php') ?>">Contact Us</a>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
