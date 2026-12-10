<?php
// Ikon garis SVG buatan sendiri (pengganti emoji). Semua digambar di grid 24x24.
const UI_ICON_PATHS = [
    'tent'     => '<path d="M3.5 21 14 3M20.5 21 10 3M15.5 21 12 15l-3.5 6M2 21h20"/>',
    'calendar' => '<rect x="3" y="4.5" width="18" height="17" rx="2.5"/><path d="M8 2.5v4M16 2.5v4M3 10h18M10 16l2 2 4-4"/>',
    'receipt'  => '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
    'shield'   => '<path d="M12 21.5s8-3.8 8-10V5l-8-2.5L4 5v6.5c0 6.2 8 10 8 10z"/><path d="m8.8 12 2.3 2.3 4.2-4.6"/>',
    'leaf'     => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.5 19 2c1 2 2 4.2 2 8 0 5.5-4.8 10-10 10z"/><path d="M2 21c0-3 1.9-5.4 5.1-6C9.5 14.5 12 13 13 12"/>',
    'home'     => '<path d="M3 10.5 12 3l9 7.5V21H3z"/><path d="M9.5 21v-6h5v6"/>',
    'eye'      => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'users'    => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
    'mail'     => '<rect x="2.5" y="4.5" width="19" height="15" rx="2.5"/><path d="m3 7 9 6.5L21 7"/>',
    'phone'    => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
    'building' => '<path d="M4 21V4.5A1.5 1.5 0 0 1 5.5 3h8A1.5 1.5 0 0 1 15 4.5V21M15 10h3.5a1.5 1.5 0 0 1 1.5 1.5V21M2 21h20M8 7.5h3M8 11.5h3M8 15.5h3"/>',
    'clock'    => '<circle cx="12" cy="12" r="9.5"/><path d="M12 6.5V12l3.5 2"/>',
    'pin'      => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
    'map'      => '<path d="m3 6.5 6-2.5 6 2.5 6-2.5v13.5l-6 2.5-6-2.5-6 2.5z"/><path d="M9 4v13.5M15 6.5V20"/>',
    'bell'     => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/>',
    'download' => '<path d="M12 3v12m0 0-4.5-4.5M12 15l4.5-4.5M4 20h16"/>',
];

// Ikon besar: garis hijau di dalam lingkaran pasir (dipakai di bagian "Kenapa Memilih", kontak, nilai)
function uiIcon(string $name, int $size = 64): string
{
    $paths = UI_ICON_PATHS[$name] ?? '';
    return '<span class="ui-icon" aria-hidden="true"><svg viewBox="0 0 64 64" width="' . $size . '" height="' . $size . '"'
         . ' fill="none" stroke="#253F35" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">'
         . '<circle cx="32" cy="32" r="30" fill="#D7C9A9" stroke="none"/>'
         . '<g transform="translate(16 16) scale(1.333)" stroke-width="1.8">' . $paths . '</g></svg></span>';
}

// Ikon kecil sebaris dengan teks (mengikuti warna dan ukuran font)
function uiGlyph(string $name): string
{
    $paths = UI_ICON_PATHS[$name] ?? '';
    return '<svg class="ui-glyph" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor"'
         . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"'
         . ' style="vertical-align:-.15em">' . $paths . '</svg>';
}
