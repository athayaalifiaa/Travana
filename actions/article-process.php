<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('staff', 'admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('staff/articles.php');
}
verifyCsrf();

// Slug unik: tambahkan angka jika sudah dipakai artikel lain
function uniqueSlug(PDO $pdo, string $title, int $exceptId): string
{
    $base = slugify($title);
    $slug = $base;
    for ($n = 2; ; $n++) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM articles WHERE slug = ? AND id <> ?');
        $stmt->execute([$slug, $exceptId]);
        if (!$stmt->fetchColumn()) {
            return $slug;
        }
        $slug = $base . '-' . $n;
    }
}

$do = post('do');

try {
    if ($do === 'save') {
        $id      = (int) post('id');
        $title   = post('title');
        $content = post('content');
        if ($title === '' || strlen($title) > 200 || $content === '') {
            throw new RuntimeException('Judul dan isi artikel wajib diisi.');
        }
        $image = uploadImage('image');
        $slug  = uniqueSlug($pdo, $title, $id);

        if ($id) {
            $pdo->prepare(
                'UPDATE articles SET title = ?, slug = ?, content = ?, image = COALESCE(NULLIF(?, \'\'), image) WHERE id = ?'
            )->execute([$title, $slug, $content, $image, $id]);
            logAction($pdo, 'article_update', "Artikel \"$title\" (ID $id) diperbarui");
        } else {
            $pdo->prepare('INSERT INTO articles (title, slug, content, image, author_id) VALUES (?, ?, ?, ?, ?)')
                ->execute([$title, $slug, $content, $image ?: null, $_SESSION['user_id']]);
            logAction($pdo, 'article_create', "Artikel \"$title\" ditambahkan");
        }
        flash('success', 'Artikel disimpan.');

    } elseif ($do === 'delete') {
        // Aturan sistem: minimal tiga artikel harus tersedia
        if ((int) $pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn() <= 3) {
            throw new RuntimeException('Minimal tiga artikel harus tersedia, artikel tidak bisa dihapus.');
        }
        $id = (int) post('id');
        $pdo->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);
        logAction($pdo, 'article_delete', "Artikel ID $id dihapus");
        flash('success', 'Artikel dihapus.');
    }
} catch (RuntimeException $ex) {
    flash('error', $ex->getMessage());
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    flash('error', 'Artikel gagal disimpan.');
}
redirect('staff/articles.php');
