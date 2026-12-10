<?php
// Bagian beranda: "Sehari di Travana" (cerita yang bisa dibuka) dan tiket cara reservasi.
//
// Cara kerja efek sorot: tiap foto digambar di dalam SVG. Saat band dibuka, lapisan gelap ("dim") menutupi
// seluruh foto kecuali lingkaran-lingkaran lembut ("spots") di atas rumah/tenda dan pohon. Koordinat spot
// memakai piksel foto asli [x tengah, y tengah, radius x, radius y], jadi tetap pas di layar berukuran apa pun.
// 'focus' = titik foto yang diutamakan tetap terlihat saat foto terpotong (layar sempit).
// 'pos'   = posisi kartu cerita ('bl' kiri bawah, 'tc' atas tengah), dipilih supaya tidak menutupi sorotan.
$img = fn(string $f): string => url('assets/images/' . $f);
$day = [
    [
        'time' => '05.30', 'title' => 'Bangun bersama matahari', 'photo' => 'bromo.jpg', 'pos' => 'bl',
        'tint' => 'linear-gradient(rgba(246,170,110,.35), rgba(50,35,45,.6))', 'dim' => '#1a1220', 'focus' => [900, 500],
        'spots' => [[810, 510, 110, 100], [985, 430, 72, 65], [1065, 535, 140, 105], [1180, 415, 120, 70], [1060, 345, 38, 62], [1290, 275, 48, 82]],
        'story' => 'Alarm pagi ini bukan dari ponsel, tapi dingin yang menyelinap lewat sela tenda. Kamu membuka resleting pintu pelan-pelan, dan di luar kabut masih menggantung di antara pepohonan. Dari dek sebelah, seseorang sudah menyeduh kopi. Langit di ujung bukit berubah dari ungu ke jingga, dan kamu sadar tidak ada satu pun notifikasi yang kamu rindukan.',
    ],
    [
        'time' => '10.00', 'title' => 'Jelajah sekitar', 'photo' => 'pinus.jpg', 'pos' => 'bl',
        'tint' => 'linear-gradient(rgba(255,255,255,.05), rgba(20,50,35,.55))', 'dim' => '#0d1c14', 'focus' => [1000, 380],
        'spots' => [[778, 310, 70, 55], [920, 360, 100, 70], [925, 255, 70, 38], [1135, 285, 115, 60], [1190, 440, 165, 95], [1005, 150, 85, 150], [1210, 90, 95, 100], [840, 215, 35, 50]],
        'story' => 'Setelah sarapan hangat di dek, kamu menyusuri jalan setapak yang tadi pagi hanya terlihat dari kejauhan. Pinus berdesir, burung bersahutan, dan setiap tikungan menyimpan sudut foto yang tidak sempat kamu rencanakan. Kamu kembali dengan sepatu berdebu dan kepala yang jauh lebih ringan.',
    ],
    [
        'time' => '16.30', 'title' => 'Menunggu senja', 'photo' => 'lembah.jpg', 'pos' => 'bl',
        'tint' => 'linear-gradient(rgba(201,100,60,.4), rgba(40,20,40,.65))', 'dim' => '#26121f', 'focus' => [1300, 420],
        'spots' => [[1300, 380, 100, 85], [1140, 365, 70, 55], [1060, 340, 55, 35], [1380, 290, 185, 55], [1290, 240, 40, 40], [1480, 215, 35, 40]],
        'story' => 'Menjelang sore, kamu duduk di tepi air. Danau memantulkan langit yang pelan-pelan berubah keemasan, sama seperti kabut tadi pagi, hanya saja kali ini lebih hangat. Kamu tidak banyak bicara. Orang-orang yang tadi pagi hanya kamu sapa dari jauh kini duduk di sebelahmu, ikut menunggu matahari tenggelam.',
    ],
    [
        'time' => '20.00', 'title' => 'Cerita di bawah bintang', 'photo' => 'lake.jpg', 'pos' => 'tc',
        'tint' => 'linear-gradient(rgba(10,18,50,.6), rgba(5,10,28,.84))', 'dim' => '#060c1d', 'focus' => [1000, 560],
        'spots' => [[447, 505, 95, 65], [775, 575, 75, 60], [985, 510, 85, 50], [1245, 515, 105, 100]],
        'story' => 'Malam turun. Lampu-lampu kecil menyala di sepanjang dek, api unggun berderak, dan obrolan dengan orang yang baru kamu kenal tadi pagi terasa seperti sudah berlangsung bertahun-tahun. Di atas kepala, bintang lebih banyak dari yang pernah kamu hitung. Besok pagi kamu akan terbangun lagi oleh dingin yang sama, dan kali ini kamu menantikannya.',
    ],
];
$steps = [
    ['Pilih',     'Tentukan destinasi, tanggal, dan jumlah tamu.'],
    ['Pesan',     'Login, pilih kamar dan asuransi, lalu dapatkan kode booking.'],
    ['Bayar',     'Bayar (simulasi) dan unggah bukti sebelum batas waktu.'],
    ['Berangkat', 'Setelah dikonfirmasi, tunjukkan QR booking saat tiba.'],
];
?>
<style>
/* Sehari di Travana */
.day-intro { padding: 3.5rem 0 2rem; text-align: center; background: rgba(255,255,255,.38); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); max-width: none; }
.day-intro h2 { letter-spacing: .18em; text-transform: uppercase; font-size: clamp(1.6rem, 4vw, 2.4rem); }

.day-band {
    --stage-h: 360px;
    position: relative; overflow: hidden; color: #fff; cursor: pointer; background: #0f1a15;
    border-bottom: 1px solid rgba(255,255,255,.18); -webkit-tap-highlight-color: transparent;
}
@media (min-width: 768px) { .day-band { --stage-h: clamp(440px, 64vh, 620px); --card-x: max(1.25rem, calc(50% - 570px + .75rem)); } }
.day-band:focus-visible { outline: 3px solid var(--sand); outline-offset: -6px; }

/* Panggung foto: tinggi tetap, jadi buka-tutup tidak menggeser tata letak di desktop */
.day-stage { position: absolute; left: 0; right: 0; top: 0; height: var(--stage-h); overflow: hidden; background: #0f1a15; }
.day-svg {
    position: absolute; inset: 0; width: 100%; height: 100%; display: block; transform-origin: 70% 50%;
    transition: transform 1.8s var(--ease, cubic-bezier(.22,1,.36,1)); will-change: transform;
}
.day-band.open .day-svg { transform: scale(1.045); }
.day-tint { position: absolute; inset: 0; background: var(--tint); transition: opacity 1s var(--ease, ease); pointer-events: none; }
.day-band.open .day-tint { opacity: 0; }
.day-dim { opacity: 0; transition: opacity 1s var(--ease, ease); }
.day-band.open .day-dim { opacity: .84; }
.day-spot {
    opacity: 0; transform: scale(.2); transform-box: fill-box; transform-origin: center;
    transition: transform 1.3s var(--ease, cubic-bezier(.22,1,.36,1)), opacity .9s ease;
}
.day-band.open .day-spot { opacity: 1; transform: scale(1); transition-delay: var(--d, 0s); }
@media (hover: hover) {
    .day-band:not(.open):hover .day-svg { transform: scale(1.025); }
    .day-band:not(.open):hover .day-spot { opacity: .55; transform: scale(.45); }
    .day-band:not(.open):hover .day-dim { opacity: .3; }
}

/* Waktu, judul, tombol */
.day-head { position: relative; z-index: 3; height: var(--stage-h); padding-top: 1.75rem; }
@media (min-width: 768px) { .day-head { padding-top: 2.5rem; } }
.day-time { font-family: 'Playfair Display', serif; font-size: clamp(3rem, 9vw, 6rem); line-height: 1; text-shadow: 0 2px 18px rgba(0,0,0,.5); }
.day-title { color: #fff !important; text-transform: uppercase; letter-spacing: .14em; font-size: clamp(1rem, 2.5vw, 1.35rem); text-shadow: 0 1px 10px rgba(0,0,0,.55); margin-top: .35rem; }
.day-hint { display: inline-flex; align-items: center; gap: .5rem; margin-top: 1rem; padding: .35rem .9rem; border: 1px solid rgba(255,255,255,.7); border-radius: 50rem; font-size: .85rem; background: rgba(0,0,0,.28); transition: background-color .35s, transform .35s var(--ease, ease); }
.day-hint::after { content: '+'; font-size: 1.1rem; line-height: 1; transition: transform .5s var(--ease, ease); }
.day-band:hover .day-hint { background: rgba(0,0,0,.45); transform: translateX(4px); }
.day-band.open .day-hint::after { transform: rotate(45deg); }
.day-hint .t-close, .day-band.open .day-hint .t-open { display: none; }
.day-band.open .day-hint .t-close { display: inline; }

/* Kartu cerita: di HP muncul di bawah foto (tinggi dianimasikan lewat grid), di desktop melayang di atas foto */
.day-story { position: relative; z-index: 4; display: grid; grid-template-rows: 0fr; transition: grid-template-rows .9s var(--ease, ease); cursor: default; background: #0f1a15; }
.day-band.open .day-story { grid-template-rows: 1fr; }
.day-story-in { overflow: hidden; min-height: 0; }
.day-story p {
    margin: 0; padding: 1.25rem 1.5rem 1.75rem; line-height: 1.8; font-size: .97rem;
    opacity: 0; transform: translate3d(0, 14px, 0); transition: opacity .5s ease, transform .9s var(--ease, ease);
}
.day-band.open .day-story p { opacity: 1; transform: none; transition-delay: .25s; }
@media (min-width: 768px) {
    .day-story {
        position: absolute; display: block; bottom: 1.75rem; left: var(--card-x); width: min(520px, 46%);
        background: rgba(6,11,9,.7); border-left: 3px solid var(--sand); border-radius: 0 .9rem .9rem 0;
        opacity: 0; visibility: hidden; pointer-events: none; transform: translate3d(0, 22px, 0);
        transition: opacity .6s ease, transform 1s var(--ease, ease), visibility 0s .6s;
    }
    .day-story[data-pos="tc"] { bottom: auto; top: 1.5rem; left: max(1.25rem, 40%); width: min(500px, 44%); }
    .day-story-in { overflow: visible; }
    .day-story p { opacity: 1; transform: none; transition: none; }
    .day-band.open .day-story { opacity: 1; visibility: visible; pointer-events: auto; transform: none; transition: opacity .7s ease .3s, transform 1s var(--ease, ease) .3s, visibility 0s; }
}
.day-more { text-align: center; padding: 2rem 0 0; }

/* Cara reservasi */
.ticket-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
.ticket { background: #fff; border: 2px solid var(--forest); border-radius: 12px; overflow: hidden; }
.ticket:hover { transform: translateY(-6px); box-shadow: 0 12px 24px rgba(37,63,53,.18); }
.ticket-head { background: var(--forest); color: #fff; padding: .75rem 1rem; display: flex; justify-content: space-between; }
.ticket-body { padding: 1rem; border-top: 3px dashed var(--sand); }
@media (max-width: 991px) { .ticket-row { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 575px) { .ticket-row { grid-template-columns: 1fr; } }
@media (prefers-reduced-motion: reduce) {
    .day-svg, .day-tint, .day-dim, .day-spot, .day-story, .day-story p, .day-hint { transition: none !important; }
}
</style>

<section aria-labelledby="day-heading">
    <div class="container day-intro">
        <h2 id="day-heading">Sehari di Travana</h2>
        <p class="mb-0">Satu hari, empat babak. Ketuk setiap waktu untuk membaca ceritanya dan melihat sudut penginapannya.</p>
    </div>
    <?php foreach ($day as $i => $d):
        [$w, $h] = @getimagesize(__DIR__ . '/../assets/images/' . $d['photo']) ?: [1344, 756];
    ?>
    <div class="day-band" role="button" tabindex="0" aria-expanded="false" aria-controls="story-<?= $i ?>"
         aria-label="Pukul <?= $d['time'] ?>, <?= $d['title'] ?>. Ketuk untuk membaca cerita."
         style="--tint: <?= $d['tint'] ?>">
        <div class="day-stage" aria-hidden="true">
            <svg class="day-svg" viewBox="0 0 <?= $w ?> <?= $h ?>" preserveAspectRatio="xMidYMid slice"
                 data-w="<?= $w ?>" data-h="<?= $h ?>" data-fx="<?= $d['focus'][0] ?>" data-fy="<?= $d['focus'][1] ?>">
                <defs>
                    <radialGradient id="hole-<?= $i ?>">
                        <stop offset="0" stop-color="#000"/>
                        <stop offset=".58" stop-color="#000"/>
                        <stop offset="1" stop-color="#000" stop-opacity="0"/>
                    </radialGradient>
                    <mask id="mask-<?= $i ?>" maskUnits="userSpaceOnUse" x="0" y="0" width="<?= $w ?>" height="<?= $h ?>">
                        <rect width="<?= $w ?>" height="<?= $h ?>" fill="#fff"/>
                        <?php foreach ($d['spots'] as $n => [$cx, $cy, $rx, $ry]): ?>
                        <ellipse class="day-spot" cx="<?= $cx ?>" cy="<?= $cy ?>" rx="<?= round($rx * 1.25) ?>" ry="<?= round($ry * 1.25) ?>"
                                 fill="url(#hole-<?= $i ?>)" style="--d: <?= number_format(0.15 + $n * 0.09, 2) ?>s"/>
                        <?php endforeach; ?>
                    </mask>
                </defs>
                <image href="<?= $img($d['photo']) ?>" width="<?= $w ?>" height="<?= $h ?>" preserveAspectRatio="none"/>
                <rect class="day-dim" width="<?= $w ?>" height="<?= $h ?>" fill="<?= $d['dim'] ?>" mask="url(#mask-<?= $i ?>)"/>
            </svg>
            <div class="day-tint"></div>
        </div>
        <div class="container day-head">
            <div class="day-time"><?= $d['time'] ?></div>
            <div class="day-title"><?= $d['title'] ?></div>
            <span class="day-hint"><span class="t-open">Baca ceritanya</span><span class="t-close">Tutup cerita</span></span>
        </div>
        <div class="day-story" id="story-<?= $i ?>" data-pos="<?= $d['pos'] ?>"><div class="day-story-in"><p><?= $d['story'] ?></p></div></div>
    </div>
    <?php endforeach; ?>
    <div class="container day-more">
        <a class="btn btn-travana" href="<?= url('public/destinations.php') ?>">Mulai ceritamu sendiri</a>
    </div>
</section>

<section class="container section" aria-labelledby="ticket-heading">
    <h2 class="mb-4" id="ticket-heading">Cara reservasi</h2>
    <div class="ticket-row">
        <?php foreach ($steps as $i => [$name, $text]): ?>
        <div class="ticket">
            <div class="ticket-head"><strong><?= $name ?></strong><span>Langkah <?= $i + 1 ?></span></div>
            <div class="ticket-body"><?= $text ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<script>
(function () {
    var bands = Array.prototype.slice.call(document.querySelectorAll('.day-band'));

    // Foto dan sorotan ada di satu SVG yang sama, jadi cukup atur viewBox supaya bagian penting foto
    // (rumah, pohon) selalu terlihat, di layar lebar maupun HP.
    function fit(band) {
        var svg = band.querySelector('.day-svg'), stage = band.querySelector('.day-stage');
        var w = stage.clientWidth, h = stage.clientHeight;
        if (!w || !h) return;
        var W = +svg.dataset.w, H = +svg.dataset.h, fx = +svg.dataset.fx, fy = +svg.dataset.fy;
        var s = Math.max(w / W, h / H), vw = w / s, vh = h / s;
        var small = w < 768, ax = small ? 0.5 : 0.62, ay = small ? 0.55 : 0.48;
        var x = Math.min(Math.max(fx - ax * vw, 0), W - vw);
        var y = Math.min(Math.max(fy - ay * vh, 0), H - vh);
        svg.setAttribute('viewBox', [x, y, vw, vh].map(function (n) { return n.toFixed(1); }).join(' '));
    }
    var pending = false;
    function fitAll() {
        if (pending) return;
        pending = true;
        requestAnimationFrame(function () { pending = false; bands.forEach(fit); });
    }
    fitAll();
    if ('ResizeObserver' in window) {
        var ro = new ResizeObserver(fitAll);
        bands.forEach(function (b) { ro.observe(b.querySelector('.day-stage')); });
    } else {
        window.addEventListener('resize', fitAll);
    }

    function setOpen(band, open) {
        band.classList.toggle('open', open);
        band.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    function toggle(band) {
        var open = !band.classList.contains('open');
        bands.forEach(function (b) { setOpen(b, false); });
        setOpen(band, open);
        if (open) {
            // Di HP, cerita muncul di bawah foto: pastikan terlihat penuh
            setTimeout(function () {
                var r = band.getBoundingClientRect();
                if (r.bottom > window.innerHeight) window.scrollBy({ top: r.bottom - window.innerHeight + 16, behavior: 'smooth' });
                else if (r.top < 72) window.scrollBy({ top: r.top - 84, behavior: 'smooth' });
            }, 420);
        }
    }
    bands.forEach(function (band) {
        band.addEventListener('click', function (e) {
            if (e.target.closest('.day-story')) return; // membaca/menyalin teks tidak menutup cerita
            toggle(band);
        });
        band.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(band); }
            if (e.key === 'Escape') setOpen(band, false);
        });
    });
})();
</script>
