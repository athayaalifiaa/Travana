<?php
// Tema bersama halaman publik: foto latar tetap + kaca bening + banner judul foto
$bg = url('assets/images/lembah.jpg');
?>
<style>
html { background: #E4E8D8; }
body.layout-public { background: transparent !important; background-image: none !important; }
body.layout-public::before {
    content: ''; position: fixed; inset: 0; z-index: -1;
    background: linear-gradient(rgba(238,240,228,.35), rgba(238,240,228,.6)), url("<?= $bg ?>") center / cover no-repeat;
}
.layout-public .bg-white { padding-bottom: 0; background: rgba(255,255,255,.38) !important; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); }
.layout-public .search-box, .layout-public .card, .layout-public .accordion-item, .layout-public .map-placeholder {
    background: rgba(255,255,255,.74) !important; backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,.6);
}
.layout-public .accordion { --bs-accordion-bg: transparent; }
.layout-public .accordion-button { background: transparent; }
.layout-public .accordion-button:not(.collapsed) { background: rgba(215,201,169,.85); }
.layout-public .faq-filter, .layout-public .btn-outline-travana { backdrop-filter: blur(6px); }

/* Banner judul halaman: foto + lapisan hijau, judul kapital */
.layout-public .page-header {
    background: linear-gradient(rgba(25,45,37,.72), rgba(25,45,37,.5)), var(--header-image, url("<?= $bg ?>")) center 60% / cover no-repeat;
    padding: 4rem 0;
}
.layout-public .page-header h1 { text-transform: uppercase; letter-spacing: .16em; font-size: clamp(1.6rem, 4vw, 2.4rem); text-shadow: 0 2px 14px rgba(0,0,0,.4); }
.layout-public .page-header p { color: rgba(255,255,255,.92); }

/* Banner ajakan di bawah halaman */
.layout-public .cta { --cta-image: url("<?= $bg ?>"); padding: 6rem 1.5rem !important; border-radius: 1.5rem; }
</style>
