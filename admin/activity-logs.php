<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

$staffId = (int) query('staff');
$search  = query('q');
$from    = validDate(query('from')) ? query('from') : '';
$to      = validDate(query('to')) ? query('to') : '';
$page    = max(1, (int) query('page'));
$perPage = 25;

$where  = [];
$params = [];
if ($staffId > 0) {
    $where[] = 'l.staff_id = ?';
    $params[] = $staffId;
}
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(l.action LIKE ? OR l.description LIKE ?)';
    array_push($params, $like, $like);
}
if ($from !== '') {
    $where[] = 'DATE(l.created_at) >= ?';
    $params[] = $from;
}
if ($to !== '') {
    $where[] = 'DATE(l.created_at) <= ?';
    $params[] = $to;
}
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM staff_logs l' . $sqlWhere);
$stmt->execute($params);
$totalRows = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($totalRows / $perPage));
$page  = min($page, $pages);

$stmt = $pdo->prepare(
    'SELECT l.*, u.name, u.role FROM staff_logs l JOIN users u ON u.id = l.staff_id' . $sqlWhere
    . " ORDER BY l.id DESC LIMIT $perPage OFFSET " . ($page - 1) * $perPage
);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$people = $pdo->query("SELECT id, name, role FROM users WHERE role IN ('staff', 'admin') ORDER BY name")->fetchAll();

function logsLink(array $override): string
{
    $params = array_filter(
        array_merge(['staff' => query('staff'), 'q' => query('q'), 'from' => query('from'), 'to' => query('to'), 'page' => query('page')], $override),
        fn($v, $k) => $v !== '' && $v !== null && $v !== '0' && !($k === 'page' && ($v === 1 || $v === '1')),
        ARRAY_FILTER_USE_BOTH
    );
    return '?' . http_build_query($params);
}

$pageTitle = 'Audit Staff'; $activePage = 'logs'; $layout = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<form class="card p-3 mb-3" method="get">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1" for="staff">Pelaku</label>
            <select class="form-select" id="staff" name="staff">
                <option value="0">Semua staff &amp; admin</option>
                <?php foreach ($people as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= $staffId === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?> (<?= e($p['role']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1" for="q">Aksi / keterangan</label>
            <input class="form-control" type="search" id="q" name="q" value="<?= e($search) ?>" maxlength="100" placeholder="Contoh: booking, export">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1" for="from">Dari</label>
            <input class="form-control" type="date" id="from" name="from" value="<?= e($from) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1" for="to">Sampai</label>
            <input class="form-control" type="date" id="to" name="to" value="<?= e($to) ?>">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-travana" type="submit">Filter</button>
            <?php if ($where): ?><a class="btn btn-sand" href="activity-logs.php">Reset</a><?php endif; ?>
        </div>
    </div>
    <div class="mt-3"><?= exportLink('admin/export.php', 'logs', ['staff' => $staffId ?: '', 'q' => $search, 'from' => $from, 'to' => $to]) ?></div>
</form>

<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Waktu</th><th>Nama</th><th>Role</th><th>Aksi</th><th>Keterangan</th></tr></thead>
    <tbody>
    <?php foreach ($logs as $l): ?>
        <tr><td class="text-nowrap"><?= e($l['created_at']) ?></td><td><?= e($l['name']) ?></td><td><?= e($l['role']) ?></td><td><?= e($l['action']) ?></td><td><?= e($l['description']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$logs): ?><tr><td colspan="5" class="text-center py-4">Tidak ada catatan yang cocok.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>

<?php if ($pages > 1): ?>
<nav class="mt-3" aria-label="Halaman">
    <ul class="pagination justify-content-center flex-wrap mb-0">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e(logsLink(['page' => $i])) ?>"><?= $i ?></a></li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
<p class="small mt-3 mb-0">Menampilkan <?= count($logs) ?> dari <?= $totalRows ?> catatan.</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
