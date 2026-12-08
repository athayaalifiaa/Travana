<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('staff', 'admin');

$edit = ['id' => 0, 'destination_id' => 0, 'name' => '', 'description' => '', 'capacity' => '', 'price_per_night' => '', 'image' => ''];
if ((int) query('edit')) {
    $stmt = $pdo->prepare('SELECT * FROM room_types WHERE id = ?');
    $stmt->execute([(int) query('edit')]);
    $edit = $stmt->fetch() ?: $edit;
}

$destinations = $pdo->query("SELECT id, name FROM destinations WHERE status = 'active' ORDER BY name")->fetchAll();
$types = $pdo->query(
    'SELECT rt.*, d.name AS destination FROM room_types rt JOIN destinations d ON d.id = rt.destination_id ORDER BY d.name, rt.name'
)->fetchAll();
$units = $pdo->query('SELECT * FROM rooms ORDER BY room_type_id, room_number')->fetchAll();
$byType = [];
foreach ($units as $u) {
    $byType[$u['room_type_id']][] = $u;
}

$pageTitle = 'Kelola Kamar'; $activePage = 'rooms'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<form class="card p-4 mb-4" method="post" action="<?= url('actions/room-process.php') ?>" enctype="multipart/form-data">
    <?= csrfField() ?>
    <input type="hidden" name="do" value="save_type">
    <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
    <h5><?= $edit['id'] ? 'Ubah jenis kamar' : 'Tambah jenis kamar' ?></h5>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label" for="destination_id">Destinasi</label>
            <select class="form-select" id="destination_id" name="destination_id" required>
                <?php foreach ($destinations as $d): ?>
                    <option value="<?= (int) $d['id'] ?>" <?= (int) $edit['destination_id'] === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-4"><label class="form-label" for="name">Nama jenis kamar</label>
            <input class="form-control" id="name" name="name" maxlength="100" value="<?= e($edit['name']) ?>" required></div>
        <div class="col-md-2"><label class="form-label" for="capacity">Kapasitas</label>
            <input class="form-control" type="number" min="1" max="20" id="capacity" name="capacity" value="<?= e((string) $edit['capacity']) ?>" required></div>
        <div class="col-md-2"><label class="form-label" for="price_per_night">Tarif / malam</label>
            <input class="form-control" type="number" min="0" step="10000" id="price_per_night" name="price_per_night" value="<?= e((string) $edit['price_per_night']) ?>" required></div>
        <div class="col-md-6"><label class="form-label" for="image">Foto (JPG/PNG/WEBP, maks 2 MB)</label>
            <input class="form-control" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"></div>
        <div class="col-md-6"><label class="form-label" for="description">Deskripsi</label>
            <input class="form-control" id="description" name="description" value="<?= e($edit['description']) ?>"></div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-travana" type="submit">Simpan</button>
            <?php if ($edit['id']): ?><a class="btn btn-outline-travana" href="rooms.php">Batal</a><?php endif; ?>
        </div>
    </div>
</form>

<div class="d-flex justify-content-end mb-3"><?= exportLink('staff/export.php', 'rooms') ?></div>
<?php foreach ($types as $t): ?>
<div class="card p-3 mb-3">
    <div class="d-flex justify-content-between flex-wrap gap-2">
        <div>
            <h5 class="mb-0"><?= e($t['name']) ?></h5>
            <span class="small"><?= e($t['destination']) ?> &middot; <?= (int) $t['capacity'] ?> tamu &middot; <?= rupiah($t['price_per_night']) ?> / malam</span>
        </div>
        <div><a href="?edit=<?= (int) $t['id'] ?>">Ubah jenis</a></div>
    </div>
    <div class="mt-3">
        <?php foreach ($byType[$t['id']] ?? [] as $u): ?>
        <form class="d-inline-flex gap-1 me-3 mb-2 align-items-center" method="post" action="<?= url('actions/room-process.php') ?>">
            <?= csrfField() ?>
            <input type="hidden" name="do" value="unit_status">
            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <strong><?= e($u['room_number']) ?></strong>
            <select class="form-select form-select-sm w-auto" name="status" onchange="this.form.submit()" aria-label="Status kamar <?= e($u['room_number']) ?>">
                <?php foreach (['available', 'maintenance', 'inactive'] as $s): ?>
                    <option <?= $u['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <form class="d-inline me-3" method="post" action="<?= url('actions/room-process.php') ?>">
            <?= csrfField() ?>
            <input type="hidden" name="do" value="delete_unit">
            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <button class="btn btn-link text-danger p-0 small" type="submit" data-confirm="Hapus unit <?= e($u['room_number']) ?>?" aria-label="Hapus unit <?= e($u['room_number']) ?>">&times;</button>
        </form>
        <?php endforeach; ?>
    </div>
    <form class="d-flex gap-2 mt-2" method="post" action="<?= url('actions/room-process.php') ?>">
        <?= csrfField() ?>
        <input type="hidden" name="do" value="add_unit">
        <input type="hidden" name="room_type_id" value="<?= (int) $t['id'] ?>">
        <input class="form-control w-auto" name="room_number" maxlength="20" placeholder="Nomor unit baru" aria-label="Nomor unit baru" required>
        <button class="btn btn-sand" type="submit">Tambah Unit</button>
    </form>
</div>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
