<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/destinations.php');
}
verifyCsrf();

const FACILITY_WHITELIST = [
    'WiFi', 'Toilet pribadi', 'Sarapan', 'Parkir', 'Pemandangan gunung',
    'Api unggun', 'Kolam renang', 'Restoran', 'Air panas',
];
const MAX_GALLERY = 6;

// Unggah beberapa foto galeri (input name="gallery[]"). Kalau satu gagal, yang sudah tersimpan dihapus.
function uploadGallery(string $field): array
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) {
        return [];
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $saved = [];
    try {
        foreach ($_FILES[$field]['name'] as $i => $original) {
            $error = $_FILES[$field]['error'][$i];
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if (count($saved) >= MAX_GALLERY) {
                throw new RuntimeException('Maksimal ' . MAX_GALLERY . ' foto galeri.');
            }
            $tmp = $_FILES[$field]['tmp_name'][$i];
            if ($error !== UPLOAD_ERR_OK || $_FILES[$field]['size'][$i] > 2 * 1024 * 1024) {
                throw new RuntimeException('Foto galeri gagal diunggah atau lebih dari 2 MB.');
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
            if (!isset($types[$mime])) {
                throw new RuntimeException('Format foto galeri harus JPG, PNG, atau WEBP.');
            }
            $name = bin2hex(random_bytes(8)) . '.' . $types[$mime];
            if (!move_uploaded_file($tmp, __DIR__ . '/../assets/uploads/' . $name)) {
                throw new RuntimeException('Foto galeri gagal disimpan.');
            }
            $saved[] = $name;
        }
    } catch (RuntimeException $ex) {
        foreach ($saved as $file) {
            @unlink(__DIR__ . '/../assets/uploads/' . $file);
        }
        throw $ex;
    }
    return $saved;
}

$isDraft = post('action') === 'draft';

// Isian dikirim balik ke form kalau ada error
$facilities = array_values(array_intersect(FACILITY_WHITELIST, array_filter((array) ($_POST['facilities'] ?? []), 'is_string')));
$old = [
    'name' => post('name'), 'slug' => post('slug'), 'short_description' => post('short_description'),
    'description' => post('description'), 'location' => post('location'), 'address' => post('address'),
    'acc_name' => post('acc_name'), 'acc_type' => post('acc_type'), 'price_per_night' => post('price_per_night'),
    'max_guests' => post('max_guests'), 'units' => post('units'), 'bed_config' => post('bed_config'),
    'facilities' => $facilities, 'checkin_time' => post('checkin_time'), 'checkout_time' => post('checkout_time'),
    'status' => post('status'),
];
extract($old, EXTR_SKIP);

$saved = []; // file yang sudah terunggah, dihapus lagi kalau penyimpanan gagal

try {
    // ---- Validasi ----
    if ($name === '' || strlen($name) > 150) {
        throw new RuntimeException('Nama destinasi wajib diisi (maksimal 150 karakter).');
    }
    $slug = slugify($slug !== '' ? $slug : $name);
    $stmt = $pdo->prepare('SELECT 1 FROM destinations WHERE slug = ?');
    $stmt->execute([$slug]);
    if ($stmt->fetchColumn()) {
        throw new RuntimeException("Slug \"$slug\" sudah dipakai destinasi lain. Ubah slug atau nama destinasi.");
    }
    if (strlen($short_description) > 255 || strlen($location) > 200 || strlen($bed_config) > 100) {
        throw new RuntimeException('Ada isian yang terlalu panjang.');
    }

    $times = [];
    foreach (['checkin_time' => '14:00', 'checkout_time' => '12:00'] as $key => $default) {
        $time = $old[$key] !== '' ? $old[$key] : $default;
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            throw new RuntimeException('Format jam check-in/check-out tidak valid.');
        }
        $times[$key] = $time . ':00';
    }

    // Akomodasi: wajib saat publish, opsional saat draft (tapi kalau diisi harus valid)
    $hasAccommodation = $acc_name !== '';
    if (!$isDraft) {
        foreach (['short_description' => 'Short description', 'description' => 'Full description', 'location' => 'Lokasi', 'address' => 'Alamat lengkap'] as $key => $label) {
            if ($old[$key] === '') {
                throw new RuntimeException("$label wajib diisi untuk mempublikasikan destinasi.");
            }
        }
        if (!$hasAccommodation) {
            throw new RuntimeException('Isi minimal satu tipe akomodasi untuk mempublikasikan destinasi.');
        }
        if (empty($_FILES['main_image']) || $_FILES['main_image']['error'] === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('Main image wajib diunggah untuk mempublikasikan destinasi.');
        }
    }
    if ($hasAccommodation) {
        if (strlen($acc_name) > 100) {
            throw new RuntimeException('Nama akomodasi maksimal 100 karakter.');
        }
        if (!in_array($acc_type, ['tent', 'cabin', 'villa'], true)) {
            throw new RuntimeException('Tipe akomodasi tidak valid.');
        }
        if (!is_numeric($price_per_night) || $price_per_night < 0) {
            throw new RuntimeException('Harga per malam tidak valid.');
        }
        if (!ctype_digit($max_guests) || $max_guests < 1 || $max_guests > 20) {
            throw new RuntimeException('Maximum guests harus 1 sampai 20.');
        }
        if (!ctype_digit($units) || $units < 1 || $units > 50) {
            throw new RuntimeException('Available units harus 1 sampai 50.');
        }
    }

    if ($isDraft) {
        $status = 'draft';
    } elseif (!in_array($status, ['active', 'inactive'], true)) {
        throw new RuntimeException('Status destinasi tidak valid.');
    }

    // ---- Unggah foto ----
    $mainImage = uploadImage('main_image');
    if ($mainImage !== '') {
        $saved[] = $mainImage;
    }
    $gallery = uploadGallery('gallery');
    array_push($saved, ...$gallery);

    // ---- Simpan ----
    $pdo->beginTransaction();
    $pdo->prepare(
        'INSERT INTO destinations (name, slug, short_description, location, description, facilities, address, image, gallery, checkin_time, checkout_time, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $name, $slug, $short_description ?: null, $location, $description ?: null, implode(', ', $facilities),
        $address ?: null, $mainImage ?: null, $gallery ? implode(',', $gallery) : null,
        $times['checkin_time'], $times['checkout_time'], $status,
    ]);
    $destinationId = (int) $pdo->lastInsertId();

    if ($hasAccommodation) {
        $pdo->prepare(
            'INSERT INTO room_types (destination_id, name, description, capacity, price_per_night, image, accommodation_type, bed_configuration)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $destinationId, $acc_name, $bed_config ?: null, (int) $max_guests, $price_per_night,
            $mainImage ?: null, $acc_type, $bed_config ?: null,
        ]);
        $roomTypeId = (int) $pdo->lastInsertId();

        $prefix = ['tent' => 'T', 'cabin' => 'C', 'villa' => 'V'][$acc_type];
        $insertUnit = $pdo->prepare('INSERT INTO rooms (room_type_id, room_number) VALUES (?, ?)');
        for ($n = 1; $n <= (int) $units; $n++) {
            $insertUnit->execute([$roomTypeId, sprintf('%s-%02d', $prefix, $n)]);
        }
    }

    logAction($pdo, 'destination_create', "Destinasi $name ditambahkan (status $status)");
    $pdo->commit();

    flash('success', $isDraft ? 'Destinasi disimpan sebagai draft.' : 'Destinasi berhasil dipublikasikan.');
    redirect('admin/destinations.php');

} catch (RuntimeException | PDOException $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($saved as $file) {
        @unlink(__DIR__ . '/../assets/uploads/' . $file);
    }
    if ($ex instanceof PDOException) {
        error_log($ex->getMessage());
        $message = 'Data gagal disimpan. Slug mungkin sudah dipakai.';
    } else {
        $message = $ex->getMessage();
    }
    flash('error', $message);
    flash('old', $old);
    redirect('admin/destination-add.php');
}
