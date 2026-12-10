<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

$q = query('q');
$sql = 'SELECT a.id, a.title, a.slug, a.content, a.image, a.created_at, u.name AS author
        FROM articles a JOIN users u ON u.id = a.author_id';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE a.title LIKE ? OR a.content LIKE ?';
    $params = ["%$q%", "%$q%"];
}
$stmt = $pdo->prepare($sql . ' ORDER BY a.created_at DESC, a.id DESC');
$stmt->execute($params);
$articles = $stmt->fetchAll();

$pageTitle  = 'Artikel';
$activePage = 'articles';
include __DIR__ . '/../includes/header.php';
?>
<section class="page-header" style="--header-image: url('<?= imageUrl('tenda-bukit.jpg') ?>')">
    <div class="container">
        <h1>Artikel</h1>
        <p class="mb-0">Tips dan panduan camping dan glamping.</p>
    </div>
</section>
<div class="container py-4">
    <form class="row g-2 mb-4" method="get">
        <div class="col-md-6"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari artikel" aria-label="Cari artikel"></div>
        <div class="col-auto"><button class="btn btn-travana" type="submit">Cari</button></div>
    </form>

    <?php if (!$articles): ?><div class="alert alert-light">Artikel tidak ditemukan.</div><?php endif; ?>
    <div class="row g-4">
        <?php foreach ($articles as $a): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 overflow-hidden">
                <img class="card-photo" src="<?= imageUrl($a['image']) ?>" alt="<?= e($a['title']) ?>">
                <div class="card-body d-flex flex-column">
                    <p class="small mb-1"><?= tanggal($a['created_at']) ?> &middot; <?= e($a['author']) ?></p>
                    <h5><?= e($a['title']) ?></h5>
                    <p class="small"><?= e(excerpt(strip_tags($a['content']), 120)) ?></p>
                    <a class="btn btn-travana mt-auto" href="<?= url('public/article-detail.php?slug=' . urlencode($a['slug'])) ?>">Baca selengkapnya</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
