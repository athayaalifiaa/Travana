<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/destinations.php');
}
verifyCsrf();

$id = (int) post('id');
$do = post('do');

$stmt = $pdo->prepare('SELECT id, name, image FROM destinations WHERE id = ?');
$stmt->execute([$id]);
$d = $stmt->fetch();
if (!$d) {
    flash('error', 'Destinasi tidak ditemukan.');
    redirect('admin/destinations.php');
}

$stmt = $pdo->prepare('SELECT COUNT(*) FROM room_types WHERE destination_id = ?');
$stmt->execute([$id]);
$types = (int) $stmt->fetchColumn();

try {
    if ($do === 'status') {
        $status = post('status');
        if (!in_array($status, ['active', 'inactive'], true)) {
            throw new RuntimeException('Status tidak valid.');
        }
        if ($status === 'active' && !$types) {
            throw new RuntimeException('Destinasi belum punya jenis kamar. Tambahkan dulu di menu Kelola Kamar.');
        }
        $pdo->prepare('UPDATE destinations SET status = ? WHERE id = ?')->execute([$status, $id]);
        logAction($pdo, 'destination_status', "Destinasi {$d['name']} (ID $id) menjadi $status");
        flash('success', 'Status destinasi diperbarui.');

    } elseif ($do === 'delete') {
        // Destinasi yang sudah punya jenis kamar tidak dihapus agar riwayat booking tetap utuh
        if ($types) {
            throw new RuntimeException('Destinasi sudah punya jenis kamar, jadi tidak bisa dihapus. Nonaktifkan saja.');
        }
        $pdo->prepare('DELETE FROM destinations WHERE id = ?')->execute([$id]);
        logAction($pdo, 'destination_delete', "Destinasi {$d['name']} (ID $id) dihapus");
        flash('success', 'Destinasi dihapus.');
    }
} catch (RuntimeException $ex) {
    flash('error', $ex->getMessage());
}
redirect('admin/destinations.php');
