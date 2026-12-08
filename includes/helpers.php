<?php
require_once __DIR__ . '/auth.php';

function rupiah($amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

// Pakai foto di assets/images jika ada, kalau belum ada pakai hero.jpg
function imageUrl(?string $file): string
{
    $file = basename((string) $file);
    if ($file === '' || !is_file(__DIR__ . '/../assets/images/' . $file)) {
        $file = 'hero.jpg';
    }
    return url('assets/images/' . rawurlencode($file));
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
            <p class="small mb-2">&#128205; <?= e($d['location']) ?></p>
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
