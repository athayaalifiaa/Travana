<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/reports.php';
requireRole('admin');

$catalog = reportCatalog();
// Laporan yang bisa dibatasi rentang tanggal
$ranged = ['bookings', 'payments', 'refunds', 'cancellations', 'handovers', 'logs', 'messages'];

$pageTitle = 'Laporan & Export'; $activePage = 'reports'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<p>Unduh data Travana sebagai spreadsheet (.xlsx). File bisa dibuka di Excel dan diimpor ke Google Sheets lewat <strong>File &rarr; Import &rarr; Upload</strong>.</p>

<form class="card p-4 mb-4" method="get" action="<?= url('admin/export.php') ?>">
    <h5>Buat spreadsheet</h5>
    <div class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="report">Laporan</label>
            <select class="form-select" id="report" name="report" required>
                <option value="full">Laporan lengkap (semua sheet dalam satu file)</option>
                <?php foreach ($catalog as $key => [$label]): ?>
                    <option value="<?= e($key) ?>"><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="from">Dari tanggal (opsional)</label>
            <input class="form-control" type="date" id="from" name="from" max="<?= date('Y-m-d') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="to">Sampai tanggal (opsional)</label>
            <input class="form-control" type="date" id="to" name="to" max="<?= date('Y-m-d') ?>">
        </div>
        <div class="col-md-2 d-grid">
            <button class="btn btn-travana" type="submit">Unduh .xlsx</button>
        </div>
    </div>
    <p class="small mt-3 mb-0">Rentang tanggal berlaku untuk: <?= e(implode(', ', array_map(fn($k) => mb_strtolower($catalog[$k][0]), $ranged))) ?>.
        Laporan lain selalu berisi data terkini.</p>
</form>

<div class="row g-3">
    <?php foreach ($catalog as $key => [$label]): ?>
    <div class="col-md-6 col-xl-4">
        <div class="card p-3 h-100 d-flex flex-column justify-content-between gap-2">
            <h6 class="mb-0"><?= e($label) ?></h6>
            <div><?= exportLink('admin/export.php', $key) ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
