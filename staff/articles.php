<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('staff', 'admin');

$edit = ['id' => 0, 'title' => '', 'content' => '', 'image' => ''];
if ((int) query('edit')) {
    $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = ?');
    $stmt->execute([(int) query('edit')]);
    $edit = $stmt->fetch() ?: $edit;
}
$articles = $pdo->query(
    'SELECT a.id, a.title, a.created_at, u.name AS author FROM articles a JOIN users u ON u.id = a.author_id ORDER BY a.id DESC'
)->fetchAll();

$pageTitle = 'Kelola Artikel'; $activePage = 'articles'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<form class="card p-4 mb-4" method="post" action="<?= url('actions/article-process.php') ?>" enctype="multipart/form-data">
    <?= csrfField() ?>
    <input type="hidden" name="do" value="save">
    <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
    <h5><?= $edit['id'] ? 'Ubah artikel' : 'Tambah artikel' ?></h5>
    <label class="form-label" for="title">Judul</label>
    <input class="form-control mb-2" id="title" name="title" maxlength="200" value="<?= e($edit['title']) ?>" required>
    <label class="form-label" for="content">Isi artikel</label>
    <textarea class="form-control mb-2" id="content" name="content" rows="8" required><?= e($edit['content']) ?></textarea>
    <label class="form-label" for="image">Foto sampul (JPG/PNG/WEBP, maks 2 MB)</label>
    <input class="form-control mb-3" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
    <div class="d-flex gap-2">
        <button class="btn btn-travana" type="submit">Simpan</button>
        <?php if ($edit['id']): ?><a class="btn btn-outline-travana" href="articles.php">Batal</a><?php endif; ?>
    </div>
</form>

<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Judul</th><th>Penulis</th><th>Tanggal</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($articles as $a): ?>
        <tr>
            <td><?= e($a['title']) ?></td><td><?= e($a['author']) ?></td><td><?= tanggal($a['created_at']) ?></td>
            <td class="text-nowrap">
                <a href="?edit=<?= (int) $a['id'] ?>">Ubah</a>
                <form class="d-inline" method="post" action="<?= url('actions/article-process.php') ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="do" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <button class="btn btn-link text-danger p-0 ms-2" type="submit" data-confirm="Hapus artikel ini?">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
