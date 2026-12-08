<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('staff', 'admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('staff/rooms.php');
}
verifyCsrf();

$do = post('do');

try {
    if ($do === 'save_type') {
        $id    = (int) post('id');
        $dest  = (int) post('destination_id');
        $name  = post('name');
        $cap   = post('capacity');
        $price = post('price_per_night');
        if ($name === '' || strlen($name) > 100 || !ctype_digit($cap) || $cap < 1 || $cap > 20
            || !is_numeric($price) || $price < 0) {
            throw new RuntimeException('Data jenis kamar belum lengkap atau tidak valid.');
        }
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM destinations WHERE id = ?');
        $stmt->execute([$dest]);
        if (!$stmt->fetchColumn()) {
            throw new RuntimeException('Destinasi tidak ditemukan.');
        }
        $image = uploadImage('image');
        if ($id) {
            $pdo->prepare(
                'UPDATE room_types SET destination_id = ?, name = ?, description = ?, capacity = ?, price_per_night = ?,
                        image = COALESCE(NULLIF(?, \'\'), image) WHERE id = ?'
            )->execute([$dest, $name, post('description'), (int) $cap, $price, $image, $id]);
            logAction($pdo, 'room_type_update', "Jenis kamar $name (ID $id) diperbarui");
        } else {
            $pdo->prepare(
                'INSERT INTO room_types (destination_id, name, description, capacity, price_per_night, image)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$dest, $name, post('description'), (int) $cap, $price, $image ?: null]);
            logAction($pdo, 'room_type_create', "Jenis kamar $name ditambahkan");
        }
        flash('success', 'Jenis kamar disimpan.');

    } elseif ($do === 'add_unit') {
        $typeId = (int) post('room_type_id');
        $number = post('room_number');
        if ($number === '' || strlen($number) > 20) {
            throw new RuntimeException('Nomor unit tidak valid.');
        }
        $pdo->prepare('INSERT INTO rooms (room_type_id, room_number) VALUES (?, ?)')->execute([$typeId, $number]);
        logAction($pdo, 'room_create', "Unit $number ditambahkan ke jenis kamar ID $typeId");
        flash('success', 'Unit kamar ditambahkan.');

    } elseif ($do === 'delete_unit') {
        // Unit yang pernah dipesan tidak boleh dihapus; ubah statusnya jadi inactive
        $id = (int) post('id');
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM booking_details WHERE item_type = 'room' AND item_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn()) {
            throw new RuntimeException('Unit ini sudah pernah dipesan, jadi tidak bisa dihapus. Ubah statusnya jadi inactive.');
        }
        $stmt = $pdo->prepare('SELECT room_number FROM rooms WHERE id = ?');
        $stmt->execute([$id]);
        $number = $stmt->fetchColumn();
        if ($number === false) {
            throw new RuntimeException('Unit tidak ditemukan.');
        }
        $pdo->prepare('DELETE FROM rooms WHERE id = ?')->execute([$id]);
        logAction($pdo, 'room_delete', "Unit $number (ID $id) dihapus");
        flash('success', 'Unit kamar dihapus.');

    } elseif ($do === 'unit_status') {
        $id     = (int) post('id');
        $status = post('status');
        if (!in_array($status, ['available', 'maintenance', 'inactive'], true)) {
            throw new RuntimeException('Status tidak valid.');
        }
        $pdo->prepare('UPDATE rooms SET status = ? WHERE id = ?')->execute([$status, $id]);
        logAction($pdo, 'room_status', "Status kamar ID $id menjadi $status");
        flash('success', 'Status kamar diperbarui.');
    }
} catch (RuntimeException $ex) {
    flash('error', $ex->getMessage());
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    flash('error', 'Data gagal disimpan. Nomor unit mungkin sudah dipakai.');
}
redirect('staff/rooms.php');
