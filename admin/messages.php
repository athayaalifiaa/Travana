<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

$search   = query('q');
$category = query('category');
$page     = max(1, (int) query('page'));
$perPage  = 15;

$categories = $pdo->query('SELECT DISTINCT category FROM contact_messages ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($category, $categories, true)) {
    $category = '';
}

$where  = [];
$params = [];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}
if ($category !== '') {
    $where[] = 'category = ?';
    $params[] = $category;
}
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM contact_messages' . $sqlWhere);
$stmt->execute($params);
$totalRows = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($totalRows / $perPage));
$page  = min($page, $pages);

$stmt = $pdo->prepare('SELECT * FROM contact_messages' . $sqlWhere . " ORDER BY id DESC LIMIT $perPage OFFSET " . ($page - 1) * $perPage);
$stmt->execute($params);
$messages = $stmt->fetchAll();

function messagesLink(array $override): string
{
    $params = array_filter(
        array_merge(['q' => query('q'), 'category' => query('category'), 'page' => query('page')], $override),
        fn($v, $k) => $v !== '' && $v !== null && !($k === 'page' && ($v === 1 || $v === '1')),
        ARRAY_FILTER_USE_BOTH
    );
    return '?' . http_build_query($params);
}

$pageTitle = 'Pesan Masuk'; $activePage = 'messages'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<p>Pesan dari formulir Hubungi Kami di halaman publik.</p>
<form class="card p-3 mb-3" method="get">
    <div class="row g-2 align-items-center">
        <div class="col-md">
            <input class="form-control" type="search" name="q" value="<?= e($search) ?>" maxlength="100"
                   placeholder="Cari nama, email, subjek, atau isi pesan" aria-label="Cari pesan">
        </div>
        <div class="col-md-auto">
            <select class="form-select" name="category" aria-label="Filter kategori">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $c): ?><option <?= $category === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-auto d-flex gap-2">
            <button class="btn btn-travana" type="submit">Cari</button>
            <?php if ($search !== '' || $category !== ''): ?><a class="btn btn-sand" href="messages.php">Reset</a><?php endif; ?>
            <?= exportLink('admin/export.php', 'messages', ['q' => $search, 'category' => $category]) ?>
        </div>
    </div>
</form>

<?php foreach ($messages as $m): ?>
<div class="card p-3 mb-3">
    <div class="d-flex justify-content-between flex-wrap gap-2">
        <h5 class="mb-1"><?= e($m['subject']) ?> <span class="badge badge-facility"><?= e($m['category']) ?></span></h5>
        <span class="small"><?= e(date('d/m/Y H:i', strtotime($m['created_at']))) ?></span>
    </div>
    <p class="small mb-2">
        <?= e($m['name']) ?> &middot; <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a> &middot; <?= e($m['phone']) ?>
    </p>
    <p class="mb-0" style="white-space: pre-line"><?= e($m['message']) ?></p>
</div>
<?php endforeach; ?>
<?php if (!$messages): ?><div class="alert alert-light"><?= $search !== '' || $category !== '' ? 'Tidak ada pesan yang cocok.' : 'Belum ada pesan masuk.' ?></div><?php endif; ?>

<?php if ($pages > 1): ?>
<nav class="mt-3" aria-label="Halaman">
    <ul class="pagination justify-content-center flex-wrap mb-0">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e(messagesLink(['page' => $i])) ?>"><?= $i ?></a></li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
<p class="small mt-3 mb-0">Menampilkan <?= count($messages) ?> dari <?= $totalRows ?> pesan.</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
