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

// Pencarian, filter role/status, dan halaman
$search  = query('q');
$role    = in_array(query('role'), ['user', 'staff', 'admin'], true) ? query('role') : '';
$state   = in_array(query('status'), ['active', 'inactive'], true) ? query('status') : '';
$page    = max(1, (int) query('page'));
$perPage = 15;

$where  = [];
$params = [];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    array_push($params, $like, $like, $like);
}
if ($role !== '') {
    $where[] = 'role = ?';
    $params[] = $role;
}
if ($state !== '') {
    $where[] = 'status = ?';
    $params[] = $state;
}
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM users' . $sqlWhere);
$stmt->execute($params);
$totalRows = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($totalRows / $perPage));
$page  = min($page, $pages);

$stmt = $pdo->prepare('SELECT id, name, email, phone, role, status, created_at FROM users' . $sqlWhere
    . " ORDER BY FIELD(role, 'admin', 'staff', 'user'), name LIMIT $perPage OFFSET " . ($page - 1) * $perPage);
$stmt->execute($params);
$users = $stmt->fetchAll();

function usersLink(array $override): string
{
    $params = array_filter(
        array_merge(['q' => query('q'), 'role' => query('role'), 'status' => query('status'), 'page' => query('page')], $override),
        fn($v, $k) => $v !== '' && $v !== null && !($k === 'page' && ($v === 1 || $v === '1')),
        ARRAY_FILTER_USE_BOTH
    );
    return '?' . http_build_query($params);
}

$pageTitle = 'Kelola Akun'; $activePage = 'users'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<form class="card p-4 mb-4" id="form" method="post" action="<?= url('actions/user-process.php') ?>">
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
<form class="card p-3 mb-3" method="get">
    <div class="row g-2 align-items-center">
        <div class="col-md">
            <input class="form-control" type="search" name="q" value="<?= e($search) ?>" maxlength="100"
                   placeholder="Cari nama, email, atau no. HP" aria-label="Cari akun">
        </div>
        <div class="col-md-auto">
            <select class="form-select" name="role" aria-label="Filter role">
                <option value="">Semua role</option>
                <?php foreach (['admin', 'staff', 'user'] as $r): ?><option <?= $role === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-auto">
            <select class="form-select" name="status" aria-label="Filter status">
                <option value="">Semua status</option>
                <?php foreach (['active', 'inactive'] as $s): ?><option <?= $state === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-auto d-flex gap-2">
            <button class="btn btn-travana" type="submit">Cari</button>
            <?php if ($search !== '' || $role !== '' || $state !== ''): ?><a class="btn btn-sand" href="users.php">Reset</a><?php endif; ?>
            <?= exportLink('admin/export.php', 'users', ['q' => $search, 'role' => $role, 'status' => $state]) ?>
        </div>
    </div>
</form>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Nama</th><th>Email</th><th>No. HP</th><th>Role</th><th>Status</th><th>Bergabung</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td><td><?= e($u['role']) ?></td><td><?= statusBadge($u['status']) ?></td>
            <td class="text-nowrap"><?= tanggal($u['created_at']) ?></td>
            <td><a href="<?= e(usersLink(['edit' => (int) $u['id']])) ?>#form">Ubah</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="7" class="text-center py-4">Tidak ada akun yang cocok.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<?php if ($pages > 1): ?>
<nav class="mt-3" aria-label="Halaman">
    <ul class="pagination justify-content-center mb-0">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e(usersLink(['page' => $i])) ?>"><?= $i ?></a></li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
<p class="small mt-3 mb-0">Menampilkan <?= count($users) ?> dari <?= $totalRows ?> akun.</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
