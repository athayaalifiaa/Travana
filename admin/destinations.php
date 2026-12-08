<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

// Link lama dari dashboard (?action=add) diarahkan ke form
if (query('action') === 'add') {
    redirect('admin/destination-add.php');
}

$search = query('q');
$like   = '%' . addcslashes($search, '%_\\') . '%';
$stmt = $pdo->prepare(
    'SELECT d.id, d.name, d.location, d.status, d.rating,
            (SELECT MIN(price_per_night) FROM room_types WHERE destination_id = d.id) AS price,
            (SELECT COUNT(*) FROM room_types WHERE destination_id = d.id) AS types
     FROM destinations d
     WHERE (? = \'\' OR d.name LIKE ? OR d.location LIKE ?)
     ORDER BY d.id DESC'
);
$stmt->execute([$search, $like, $like]);
$destinations = $stmt->fetchAll();
$badge = ['active' => 'success', 'inactive' => 'secondary', 'draft' => 'warning'];

$pageTitle = 'Manage Destinations'; $activePage = 'destinations'; $layout = 'dashboard'; $customTopbar = true;
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h3 mb-0">Manage Destinations</h1>
    <div class="d-flex flex-wrap gap-2">
        <?= exportLink('admin/export.php', 'destinations') ?>
        <a class="btn btn-travana" href="<?= url('admin/destination-add.php') ?>">Add New Destination</a>
    </div>
</div>

<form class="d-flex flex-wrap gap-2 mb-3" method="get">
    <input class="form-control w-auto flex-grow-1" type="search" name="q" value="<?= e($search) ?>" maxlength="100"
           placeholder="Cari nama atau lokasi destinasi" aria-label="Cari destinasi">
    <button class="btn btn-travana" type="submit">Cari</button>
    <?php if ($search !== ''): ?><a class="btn btn-sand" href="destinations.php">Reset</a><?php endif; ?>
</form>

<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Nama</th><th>Lokasi</th><th>Harga mulai</th><th>Tipe</th><th>Rating</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($destinations as $d): ?>
        <tr>
            <td><?= e($d['name']) ?></td>
            <td><?= e($d['location']) ?></td>
            <td><?= $d['price'] !== null ? rupiah($d['price']) : '-' ?></td>
            <td><?= (int) $d['types'] ?></td>
            <td><?= $d['rating'] !== null ? e((string) $d['rating']) : '-' ?></td>
            <td><span class="badge text-bg-<?= $badge[$d['status']] ?? 'secondary' ?>"><?= e(ucfirst($d['status'])) ?></span></td>
            <td class="text-nowrap">
                <a href="<?= url('admin/destination-edit.php?id=' . (int) $d['id']) ?>">Edit</a>
                <form class="d-inline" method="post" action="<?= url('admin/destination-status.php') ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                    <input type="hidden" name="do" value="status">
                    <input type="hidden" name="status" value="<?= $d['status'] === 'active' ? 'inactive' : 'active' ?>">
                    <button class="btn btn-link p-0 ms-2" type="submit" data-confirm="Ubah status destinasi ini?">
                        <?= $d['status'] === 'active' ? 'Nonaktifkan' : ($d['status'] === 'draft' ? 'Publish' : 'Aktifkan') ?></button>
                </form>
                <?php if (!(int) $d['types']): ?>
                <form class="d-inline" method="post" action="<?= url('admin/destination-status.php') ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                    <input type="hidden" name="do" value="delete">
                    <button class="btn btn-link text-danger p-0 ms-2" type="submit" data-confirm="Hapus destinasi ini permanen?">Hapus</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$destinations): ?><tr><td colspan="7" class="text-center py-4"><?= $search !== '' ? 'Tidak ada destinasi yang cocok.' : 'Belum ada destinasi.' ?></td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
