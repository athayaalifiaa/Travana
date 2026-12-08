<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/destinations.php');
}
verifyCsrf();

$allowedFacilities = ['WiFi', 'Toilet pribadi', 'Sarapan', 'Parkir', 'Pemandangan gunung', 'Api unggun', 'Kolam renang', 'Restoran', 'Air panas'];

$id = (int) post('id');
$checked = array_values(array_intersect($allowedFacilities, array_filter((array) ($_POST['facilities'] ?? []), 'is_string')));
$extra   = array_values(array_filter(array_map('trim', explode(',', post('facilities_extra')))));
$old = [
    'name' => post('name'), 'location' => post('location'), 'short_description' => post('short_description'),
    'description' => post('description'), 'address' => post('address'), 'facilities' => $checked,
    'facilities_extra' => implode(', ', $extra), 'checkin_time' => post('checkin_time'),
    'checkout_time' => post('checkout_time'), 'status' => post('status'),
];
$back = "admin/destination-edit.php?id=$id";
$newImage = '';

try {
    $stmt = $pdo->prepare('SELECT id, name, image FROM destinations WHERE id = ?');
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    if (!$current) {
        throw new RuntimeException('Destinasi tidak ditemukan.');
    }
    if ($old['name'] === '' || strlen($old['name']) > 150 || $old['location'] === '' || strlen($old['location']) > 200
        || strlen($old['short_description']) > 255) {
        throw new RuntimeException('Nama dan lokasi wajib diisi (nama maks. 150, lokasi maks. 200, deskripsi singkat maks. 255 karakter).');
    }
    foreach ($extra as $item) {
        if (strlen($item) > 50) {
            throw new RuntimeException('Satu fasilitas lain maksimal 50 karakter.');
        }
    }
    if (!in_array($old['status'], ['active', 'inactive', 'draft'], true)) {
        throw new RuntimeException('Status destinasi tidak valid.');
    }
    $times = [];
    foreach (['checkin_time' => '14:00', 'checkout_time' => '12:00'] as $key => $default) {
        $time = $old[$key] !== '' ? $old[$key] : $default;
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            throw new RuntimeException('Format jam check-in/check-out tidak valid.');
        }
        $times[$key] = $time . ':00';
    }

    $newImage = uploadImage('main_image');

    // Destinasi aktif harus lengkap, sama seperti saat dipublikasikan pertama kali
    if ($old['status'] === 'active') {
        foreach (['description' => 'Full description', 'address' => 'Alamat lengkap'] as $key => $label) {
            if ($old[$key] === '') {
                throw new RuntimeException("$label wajib diisi agar destinasi bisa aktif.");
            }
        }
        if ($newImage === '' && !$current['image']) {
            throw new RuntimeException('Unggah foto utama agar destinasi bisa aktif.');
        }
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM room_types WHERE destination_id = ?');
        $stmt->execute([$id]);
        if (!$stmt->fetchColumn()) {
            throw new RuntimeException('Tambahkan minimal satu jenis kamar (menu Kelola Kamar) agar destinasi bisa aktif.');
        }
    }

    $facilities = implode(', ', array_merge($checked, $extra));
    $pdo->prepare(
        'UPDATE destinations SET name = ?, location = ?, short_description = ?, description = ?, address = ?, facilities = ?,
                checkin_time = ?, checkout_time = ?, status = ?, image = COALESCE(NULLIF(?, \'\'), image) WHERE id = ?'
    )->execute([
        $old['name'], $old['location'], $old['short_description'] ?: null, $old['description'] ?: null, $old['address'] ?: null,
        $facilities, $times['checkin_time'], $times['checkout_time'], $old['status'], $newImage, $id,
    ]);

    // Foto utama lama dihapus hanya kalau berupa unggahan (foto bawaan di assets/images dibiarkan)
    if ($newImage !== '' && $current['image']) {
        $oldFile = __DIR__ . '/../assets/uploads/' . basename($current['image']);
        if (is_file($oldFile)) {
            unlink($oldFile);
        }
    }
    logAction($pdo, 'destination_update', "Destinasi {$old['name']} (ID $id) diperbarui (status {$old['status']})");
    flash('success', 'Destinasi diperbarui.');
    redirect('admin/destinations.php');

} catch (RuntimeException | PDOException $ex) {
    if ($newImage !== '') {
        @unlink(__DIR__ . '/../assets/uploads/' . $newImage);
    }
    if ($ex instanceof PDOException) {
        error_log($ex->getMessage());
        flash('error', 'Data gagal disimpan.');
    } else {
        flash('error', $ex->getMessage());
    }
    flash('old', $old);
    redirect($back);
}
