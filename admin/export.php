<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/export.php';
require_once __DIR__ . '/../includes/reports.php';
requireRole('admin');

$key = query('report');
$catalog = reportCatalog();

// "full" = satu file berisi semua sheet (ringkasan + tiap laporan)
if ($key === 'full') {
    $sheets = buildFullWorkbook($pdo, $_GET);
    logAction($pdo, 'export', 'Mengunduh laporan lengkap (' . count($sheets) . ' sheet)');
    exportSheets('travana-laporan-lengkap-' . date('Ymd-His'), $sheets);
}

if (!isset($catalog[$key])) {
    flash('error', 'Laporan tidak dikenal.');
    redirect('admin/reports.php');
}

$sheet = buildReport($pdo, $key, $_GET);
logAction($pdo, 'export', 'Mengunduh spreadsheet ' . $catalog[$key][0] . ' (' . count($sheet['rows']) . ' baris)');
exportSheets('travana-' . $key . '-' . date('Ymd-His'), [$sheet]);
