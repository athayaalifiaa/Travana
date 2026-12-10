<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/icons.php';

function rupiah($amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

// Pakai foto di assets/images atau assets/uploads jika ada, kalau belum ada pakai hero.jpg
function imageUrl(?string $file): string
{
    $file = basename((string) $file);
    foreach (['images', 'uploads'] as $folder) {
        if ($file !== '' && is_file(__DIR__ . '/../assets/' . $folder . '/' . $file)) {
            return url('assets/' . $folder . '/' . rawurlencode($file));
        }
    }
    return url('assets/images/hero.jpg');
}

// Simpan foto unggahan ke assets/uploads. Mengembalikan nama file, '' jika tidak ada
// file, atau melempar RuntimeException jika file tidak valid.
function uploadImage(string $field): string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Foto gagal diunggah atau lebih dari 2 MB.');
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime  = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime])) {
        throw new RuntimeException('Format foto harus JPG, PNG, atau WEBP.');
    }
    $name = bin2hex(random_bytes(8)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../assets/uploads/' . $name)) {
        throw new RuntimeException('Foto gagal disimpan.');
    }
    return $name;
}

// Slug untuk URL artikel
function slugify(string $text): string
{
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-');
    return $slug !== '' ? $slug : 'artikel';
}

function excerpt(?string $text, int $length = 100): string
{
    $text = trim((string) $text);
    return strlen($text) > $length ? substr($text, 0, $length) . '...' : $text;
}

// Ambil parameter GET berupa teks
function query(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function validDate(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function destinationCard(array $d): void
{
    $facilities = array_slice(array_filter(array_map('trim', explode(',', (string) $d['facilities']))), 0, 3);
    ?>
    <div class="card h-100 overflow-hidden">
        <img class="card-photo" src="<?= imageUrl($d['image']) ?>" alt="<?= e($d['name']) ?>">
        <div class="card-body d-flex flex-column">
            <h5><?= e($d['name']) ?></h5>
            <p class="small mb-2"><?= uiGlyph('pin') ?> <?= e($d['location']) ?></p>
            <div class="mb-3">
                <?php foreach ($facilities as $f): ?>
                    <span class="badge badge-facility"><?= e($f) ?></span>
                <?php endforeach; ?>
            </div>
            <p class="fw-semibold mt-auto">Mulai <?= rupiah($d['price']) ?> / malam</p>
            <a class="btn btn-travana" href="<?= url('public/destination-detail.php?id=' . (int) $d['id']) ?>">Lihat Detail</a>
        </div>
    </div>
    <?php
}

function statusBadge(string $status): string
{
    $colors = [
        'pending' => 'warning text-dark', 'confirmed' => 'success', 'completed' => 'secondary',
        'cancelled' => 'danger', 'approved' => 'success', 'rejected' => 'danger',
        'active' => 'success', 'inactive' => 'secondary',
    ];
    return '<span class="badge bg-' . ($colors[$status] ?? 'secondary') . '">' . e($status) . '</span>';
}

function tanggal(string $date): string
{
    return date('d/m/Y', strtotime($date));
}

function bookingTable(array $bookings): void
{
    if (!$bookings) {
        echo '<div class="alert alert-light">Belum ada booking.</div>';
        return;
    }
    echo '<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">'
       . '<thead><tr><th>Kode</th><th>Tanggal</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>';
    foreach ($bookings as $b) {
        echo '<tr><td>' . e($b['booking_code']) . '</td>'
           . '<td>' . tanggal($b['start_date']) . ' - ' . tanggal($b['end_date']) . '</td>'
           . '<td>' . rupiah($b['total_price']) . '</td>'
           . '<td>' . statusBadge($b['status']) . '</td>'
           . '<td><a href="' . url('user/booking-detail.php?code=' . urlencode($b['booking_code'])) . '">Detail</a></td></tr>';
    }
    echo '</tbody></table></div></div>';
}

function statCards(array $stats): void
{
    echo '<div class="row g-3 mb-4">';
    foreach ($stats as $label => $value) {
        echo '<div class="col-sm-6 col-xl-3"><div class="card p-3 h-100"><span class="small">' . e($label)
           . '</span><span class="h3 mb-0">' . e((string) $value) . '</span></div></div>';
    }
    echo '</div>';
}

function logAction(PDO $pdo, string $action, string $description): void
{
    $pdo->prepare('INSERT INTO staff_logs (staff_id, action, description) VALUES (?, ?, ?)')
        ->execute([$_SESSION['user_id'], $action, $description]);
}

// ===== Pembayaran =====
function paymentCode(int $id): string
{
    return 'PAY-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

function paymentMethodLabel(?string $method): string
{
    $labels = ['bank_transfer' => 'Transfer Bank', 'ewallet' => 'E-Wallet', 'qris' => 'QRIS', 'simulasi' => 'Simulasi'];
    return $labels[$method ?? ''] ?? ($method ?: '-');
}

// waiting = menunggu verifikasi admin, paid = terverifikasi
function paymentBadge(string $status): string
{
    $map = [
        'waiting'  => ['Pending',  'warning text-dark'],
        'paid'     => ['Verified', 'success'],
        'rejected' => ['Rejected', 'danger'],
        'pending'  => ['Unpaid',   'secondary'],
        'refunded' => ['Refunded', 'info text-dark'],
    ];
    [$label, $color] = $map[$status] ?? [$status, 'secondary'];
    return '<span class="badge bg-' . $color . '">' . e($label) . '</span>';
}

// Simpan bukti pembayaran ke storage/payment-proofs (tidak bisa dibuka lewat URL langsung).
// Mengembalikan nama file, atau melempar RuntimeException jika file tidak valid.
function uploadPaymentProof(string $field): string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Bukti pembayaran wajib diunggah.');
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Bukti pembayaran gagal diunggah atau lebih dari 2 MB.');
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    $mime  = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime])) {
        throw new RuntimeException('Format bukti harus JPG, PNG, WEBP, atau PDF.');
    }
    $dir = __DIR__ . '/../storage/payment-proofs';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('Folder penyimpanan bukti tidak bisa dibuat.');
    }
    $name = bin2hex(random_bytes(12)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Bukti pembayaran gagal disimpan.');
    }
    return $name;
}

function deletePaymentProof(?string $file): void
{
    $path = __DIR__ . '/../storage/payment-proofs/' . basename((string) $file);
    if ($file && is_file($path)) {
        unlink($path);
    }
}

function logPayment(PDO $pdo, int $paymentId, string $action, ?string $note, ?int $actorId): void
{
    $pdo->prepare('INSERT INTO payment_logs (payment_id, action, note, actor_id) VALUES (?, ?, ?, ?)')
        ->execute([$paymentId, $action, $note, $actorId]);
}

// ===== Ekspor spreadsheet =====
// Tombol unduh .xlsx. $script = 'staff/export.php' atau 'admin/export.php'; $filters ikut diteruskan ke laporan
function exportLink(string $script, string $report, array $filters = []): string
{
    $params = array_filter(
        array_merge(['report' => $report], $filters),
        fn($v) => $v !== '' && $v !== null && $v !== 'all'
    );
    return '<a class="btn btn-sm btn-outline-travana text-nowrap" href="' . e(url($script . '?' . http_build_query($params)))
         . '">' . uiGlyph('download') . ' Export Excel</a>';
}
