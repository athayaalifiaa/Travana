<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

$edit = ['id' => 0, 'name' => '', 'email' => '', 'phone' => '', 'role' => 'user', 'status' => 'active'];
if ((int) query('edit')) {
    $stmt = $pdo->prepare('SELECT id, name, email, phone, role, status FROM users WHERE id = ?');
    $stmt->execute([(int) query('edit')]);
    $edit = $stmt->fetch() ?: $edit;
}
$users = $pdo->query('SELECT id, name, email, role, status FROM users ORDER BY role, name')->fetchAll();

$pageTitle = 'Kelola Akun'; $activePage = 'users'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<form class="card p-4 mb-4" method="post" action="<?= url('actions/user-process.php') ?>">
    <?= csrfField() ?>
    <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
    <h5><?= $edit['id'] ? 'Ubah akun' : 'Tambah akun' ?></h5>
    <div class="row g-3">
        <div class="col-md-4"><input class="form-control" name="name" placeholder="Nama" maxlength="100" value="<?= e($edit['name']) ?>" required></div>
        <div class="col-md-4"><input class="form-control" type="email" name="email" placeholder="Email" maxlength="100" value="<?= e($edit['email']) ?>" required></div>
        <div class="col-md-4"><input class="form-control" name="phone" placeholder="No. HP" maxlength="20" value="<?= e($edit['phone']) ?>"></div>
        <div class="col-md-4"><input class="form-control" type="password" name="password" minlength="8" autocomplete="new-password"
            placeholder="<?= $edit['id'] ? 'Password baru (opsional)' : 'Password' ?>" <?= $edit['id'] ? '' : 'required' ?>></div>
        <div class="col-md-3"><select class="form-select" name="role">
            <?php foreach (['user', 'staff', 'admin'] as $role): ?>
                <option <?= $edit['role'] === $role ? 'selected' : '' ?>><?= $role ?></option>
            <?php endforeach; ?>
        </select></div>
        <div class="col-md-3"><select class="form-select" name="status">
            <?php foreach (['active', 'inactive'] as $status): ?>
                <option <?= $edit['status'] === $status ? 'selected' : '' ?>><?= $status ?></option>
            <?php endforeach; ?>
        </select></div>
        <div class="col-md-2"><button class="btn btn-travana w-100" type="submit">Simpan</button></div>
    </div>
</form>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['role']) ?></td><td><?= statusBadge($u['status']) ?></td>
            <td><a href="?edit=<?= (int) $u['id'] ?>">Ubah</a></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
