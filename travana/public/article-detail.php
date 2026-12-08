<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

$stmt = $pdo->prepare(
    'SELECT a.*, u.name AS author FROM articles a JOIN users u ON u.id = a.author_id WHERE a.slug = ?'
);
$stmt->execute([query('slug')]);
$article = $stmt->fetch();

$activePage = 'articles';
if (!$article) {
    http_response_code(404);
    $pageTitle = 'Tidak ditemukan';
    include __DIR__ . '/../includes/header.php';
    echo '<div class="container section text-center"><h2>Artikel tidak ditemukan</h2>'
       . '<a class="btn btn-travana" href="' . url('public/articles.php') . '">Kembali ke Artikel</a></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$others = $pdo->prepare('SELECT title, slug FROM articles WHERE id <> ? ORDER BY created_at DESC, id DESC LIMIT 3');
$others->execute([$article['id']]);

$pageTitle = $article['title'];
include __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url('public/index.php') ?>">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= url('public/articles.php') ?>">Artikel</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($article['title']) ?></li>
        </ol>
    </nav>
    <div class="row g-4">
        <article class="col-lg-8">
            <h1 class="mb-2"><?= e($article['title']) ?></h1>
            <p class="small"><?= tanggal($article['created_at']) ?> &middot; <?= e($article['author']) ?></p>
            <img class="gallery-main mb-4" src="<?= imageUrl($article['image']) ?>" alt="<?= e($article['title']) ?>">
            <div><?= nl2br(e($article['content'])) ?></div>
        </article>
        <aside class="col-lg-4">
            <div class="card p-4">
                <h5>Artikel lainnya</h5>
                <ul class="mb-0">
                    <?php foreach ($others as $o): ?>
                        <li><a href="<?= url('public/article-detail.php?slug=' . urlencode($o['slug'])) ?>"><?= e($o['title']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </aside>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
