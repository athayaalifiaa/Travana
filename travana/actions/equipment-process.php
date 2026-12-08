<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('staff', 'admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('staff/equipment.php');
}
verifyCsrf();

$do = post('do');

try {
    if ($do === 'category') {
        $name = post('category_name');
        if ($name === '' || strlen($name) > 100) {
            throw new RuntimeException('Nama kategori tidak valid.');
        }
        $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
        logAction($pdo, 'category_create', "Kategori $name ditambahkan");
        flash('success', 'Kategori ditambahkan.');

    } elseif ($do === 'toggle') {
        $id = (int) post('id');
        $pdo->prepare("UPDATE equipment SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?")->execute([$id]);
        logAction($pdo, 'equipment_toggle', "Status alat ID $id diubah");
        flash('success', 'Status alat diperbarui.');

    } elseif ($do === 'save') {
        $id        = (int) post('id');
        $name      = post('name');
        $category  = (int) post('category_id');
        $price     = post('price_per_day');
        $stock     = post('total_stock');
        $condition = post('condition');
        $status    = post('status');

        if ($name === '' || strlen($name) > 150 || !is_numeric($price) || $price < 0
            || !ctype_digit($stock) || !in_array($condition, ['good', 'damaged', 'lost'], true)
            || !in_array($status, ['active', 'inactive'], true)) {
            throw new RuntimeException('Data alat belum lengkap atau tidak valid.');
        }
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
        $stmt->execute([$category]);
        if (!$stmt->fetchColumn()) {
            throw new RuntimeException('Kategori tidak ditemukan.');
        }
        $image = uploadImage('image');

        if ($id) {
            $pdo->prepare(
                'UPDATE equipment SET category_id = ?, name = ?, description = ?, price_per_day = ?, total_stock = ?,
                        `condition` = ?, status = ?, image = COALESCE(NULLIF(?, \'\'), image) WHERE id = ?'
            )->execute([$category, $name, post('description'), $price, (int) $stock, $condition, $status, $image, $id]);
            logAction($pdo, 'equipment_update', "Alat $name (ID $id) diperbarui");
        } else {
            $pdo->prepare(
                'INSERT INTO equipment (category_id, name, description, price_per_day, total_stock, `condition`, status, image)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$category, $name, post('description'), $price, (int) $stock, $condition, $status, $image ?: null]);
            logAction($pdo, 'equipment_create', "Alat $name ditambahkan");
        }
        flash('success', 'Data alat disimpan.');
    }
} catch (RuntimeException $ex) {
    flash('error', $ex->getMessage());
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    flash('error', 'Data gagal disimpan. Nama kategori mungkin sudah ada.');
}
redirect('staff/equipment.php');
