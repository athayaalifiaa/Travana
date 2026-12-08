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
