<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/export.php';
require_once __DIR__ . '/../includes/reports.php';
requireRole('staff', 'admin');

// Staff hanya boleh mengunduh laporan operasional (kolom ketiga katalog = true)
$key = query('report');
$catalog = reportCatalog();
if (!isset($catalog[$key]) || !$catalog[$key][2]) {
    flash('error', 'Laporan tidak tersedia.');
    redirect('staff/dashboard.php');
}

$sheet = buildReport($pdo, $key, $_GET);
logAction($pdo, 'export', 'Mengunduh spreadsheet ' . $catalog[$key][0] . ' (' . count($sheet['rows']) . ' baris)');
exportSheets('travana-' . $key . '-' . date('Ymd-His'), [$sheet]);
