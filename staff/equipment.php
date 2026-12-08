<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('staff', 'admin');

$edit = ['id' => 0, 'category_id' => 0, 'name' => '', 'description' => '', 'price_per_day' => '', 'total_stock' => '',
         'condition' => 'good', 'status' => 'active', 'image' => ''];
if ((int) query('edit')) {
    $stmt = $pdo->prepare('SELECT * FROM equipment WHERE id = ?');
    $stmt->execute([(int) query('edit')]);
    $edit = $stmt->fetch() ?: $edit;
}

$categories = $pdo->query('SELECT id, name, (SELECT COUNT(*) FROM equipment WHERE category_id = categories.id) AS total FROM categories ORDER BY name')->fetchAll();

$search = query('q');
$like   = '%' . addcslashes($search, '%_\\') . '%';
$stmt = $pdo->prepare(
    "SELECT e.*, c.name AS category,
            (SELECT COALESCE(SUM(bd.quantity), 0) FROM booking_details bd JOIN bookings b ON b.id = bd.booking_id
             WHERE bd.item_type = 'equipment' AND bd.item_id = e.id AND b.status IN ('pending', 'confirmed')
               AND b.start_date <= CURDATE() AND b.end_date > CURDATE()) AS in_use,
            (SELECT COUNT(*) FROM booking_details bd WHERE bd.item_type = 'equipment' AND bd.item_id = e.id) AS used_count
     FROM equipment e JOIN categories c ON c.id = e.category_id
     WHERE (? = '' OR e.name LIKE ? OR c.name LIKE ?)
     ORDER BY c.name, e.name"
);
$stmt->execute([$search, $like, $like]);
$items = $stmt->fetchAll();
$conditionLabels = ['good' => 'Baik', 'damaged' => 'Rusak', 'lost' => 'Hilang'];

$pageTitle = 'Kelola Alat'; $activePage = 'equipment'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<form class="card p-4 mb-4" method="post" action="<?= url('actions/equipment-process.php') ?>" enctype="multipart/form-data">
    <?= csrfField() ?>
    <input type="hidden" name="do" value="save">
    <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
    <h5><?= $edit['id'] ? 'Ubah alat' : 'Tambah alat' ?></h5>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label" for="name">Nama alat</label>
            <input class="form-control" id="name" name="name" maxlength="150" value="<?= e($edit['name']) ?>" required></div>
        <div class="col-md-3"><label class="form-label" for="category_id">Kategori</label>
            <select class="form-select" id="category_id" name="category_id" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) $edit['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-2"><label class="form-label" for="price_per_day">Tarif / hari</label>
            <input class="form-control" type="number" min="0" step="1000" id="price_per_day" name="price_per_day" value="<?= e((string) $edit['price_per_day']) ?>" required></div>
        <div class="col-md-3"><label class="form-label" for="total_stock">Stok total</label>
            <input class="form-control" type="number" min="0" id="total_stock" name="total_stock" value="<?= e((string) $edit['total_stock']) ?>" required></div>
        <div class="col-md-3"><label class="form-label" for="condition">Kondisi</label>
            <select class="form-select" id="condition" name="condition">
                <?php foreach (['good' => 'Baik', 'damaged' => 'Rusak', 'lost' => 'Hilang'] as $v => $l): ?>
                    <option value="<?= $v ?>" <?= $edit['condition'] === $v ? 'selected' : '' ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-3"><label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <?php foreach (['active', 'inactive'] as $v): ?>
                    <option <?= $edit['status'] === $v ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-6"><label class="form-label" for="image">Foto (JPG/PNG/WEBP, maks 2 MB)</label>
            <input class="form-control" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"></div>
        <div class="col-12"><label class="form-label" for="description">Deskripsi</label>
            <textarea class="form-control" id="description" name="description" rows="2"><?= e($edit['description']) ?></textarea></div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-travana" type="submit">Simpan</button>
            <?php if ($edit['id']): ?><a class="btn btn-outline-travana" href="equipment.php">Batal</a><?php endif; ?>
        </div>
    </div>
</form>

<form class="card p-3 mb-4 d-flex flex-row flex-wrap gap-2 align-items-end" method="post" action="<?= url('actions/equipment-process.php') ?>">
    <?= csrfField() ?>
    <input type="hidden" name="do" value="category">
    <div class="flex-grow-1"><label class="form-label" for="category_name">Kategori baru</label>
        <input class="form-control" id="category_name" name="category_name" maxlength="100" placeholder="Contoh: Hammock" required></div>
    <button class="btn btn-travana" type="submit">Tambah Kategori</button>
</form>

<div class="card p-3 mb-4">
    <h6 class="mb-2">Kategori</h6>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($categories as $c): ?>
        <form class="d-inline-flex align-items-center gap-1 badge badge-facility fs-6 py-2" method="post" action="<?= url('actions/equipment-process.php') ?>">
            <?= csrfField() ?>
            <input type="hidden" name="do" value="category_delete">
            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <span><?= e($c['name']) ?> (<?= (int) $c['total'] ?>)</span>
            <?php if (!(int) $c['total']): ?>
                <button class="btn-close btn-sm" type="submit" aria-label="Hapus kategori <?= e($c['name']) ?>" data-confirm="Hapus kategori ini?"></button>
            <?php endif; ?>
        </form>
        <?php endforeach; ?>
    </div>
    <p class="small mb-0 mt-2">Kategori hanya bisa dihapus kalau belum punya alat.</p>
</div>

<form class="d-flex flex-wrap gap-2 mb-3" method="get">
    <input class="form-control w-auto flex-grow-1" type="search" name="q" value="<?= e($search) ?>" maxlength="100"
           placeholder="Cari nama alat atau kategori" aria-label="Cari alat">
    <button class="btn btn-travana" type="submit">Cari</button>
    <?php if ($search !== ''): ?><a class="btn btn-sand" href="equipment.php">Reset</a><?php endif; ?>
    <?= exportLink('staff/export.php', 'equipment') ?>
</form>

<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Alat</th><th>Kategori</th><th>Tarif / hari</th><th>Stok</th><th>Disewa hari ini</th><th>Kondisi</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($items as $i): ?>
        <tr>
            <td><?= e($i['name']) ?></td><td><?= e($i['category']) ?></td>
            <td><?= rupiah($i['price_per_day']) ?></td><td><?= (int) $i['total_stock'] ?></td>
            <td><?= (int) $i['in_use'] ?></td>
            <td><?= e($conditionLabels[$i['condition']] ?? $i['condition']) ?></td><td><?= statusBadge($i['status']) ?></td>
            <td class="text-nowrap">
                <a href="?edit=<?= (int) $i['id'] ?>">Ubah</a>
                <form class="d-inline" method="post" action="<?= url('actions/equipment-process.php') ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="do" value="toggle">
                    <input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                    <button class="btn btn-link p-0 ms-2" type="submit" data-confirm="Ubah status alat ini?">
                        <?= $i['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                </form>
                <?php if (!(int) $i['used_count']): ?>
                <form class="d-inline" method="post" action="<?= url('actions/equipment-process.php') ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="do" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                    <button class="btn btn-link text-danger p-0 ms-2" type="submit" data-confirm="Hapus alat ini permanen?">Hapus</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="8" class="text-center py-4">Tidak ada alat yang cocok.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
