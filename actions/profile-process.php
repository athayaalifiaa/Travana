<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('user/profile.php');
}
verifyCsrf();

$name    = post('name');
$phone   = post('phone');
$address = post('address');
$birth   = post('birth_date');
$current = (string) ($_POST['current_password'] ?? '');
$new     = (string) ($_POST['password'] ?? '');
$file    = $_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE];

$stmt = $pdo->prepare('SELECT password, photo FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$error = '';
$extension = '';
if ($name === '' || strlen($name) > 100) {
    $error = 'Nama wajib diisi.';
} elseif (!preg_match('/^[0-9+\- ]{8,20}$/', $phone)) {
    $error = 'No. HP tidak valid.';
} elseif (strlen($address) > 255) {
    $error = 'Alamat terlalu panjang.';
} elseif ($birth !== '' && (!validDate($birth) || $birth > date('Y-m-d'))) {
    $error = 'Tanggal lahir tidak valid.';
} elseif ($new !== '' && strlen($new) < 8) {
    $error = 'Password baru minimal 8 karakter.';
} elseif ($new !== '' && !password_verify($current, $user['password'])) {
    $error = 'Password saat ini salah.';
} elseif ($file['error'] !== UPLOAD_ERR_NO_FILE) {
    // Jenis file diperiksa dari isinya, bukan dari nama file
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $info  = $file['error'] === UPLOAD_ERR_OK ? @getimagesize($file['tmp_name']) : false;
    if (!$info || !isset($types[$info[2]]) || $file['size'] > 2 * 1024 * 1024) {
        $error = 'Foto harus JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.';
    } else {
        $extension = $types[$info[2]];
    }
}

$photo = $user['photo'];
if (!$error && $extension) {
    $folder = __DIR__ . '/../assets/uploads/';
    $newName = 'profil-' . bin2hex(random_bytes(8)) . '.' . $extension;
    if (move_uploaded_file($file['tmp_name'], $folder . $newName)) {
        if ($photo && is_file($folder . basename($photo))) {
            unlink($folder . basename($photo));
        }
        $photo = $newName;
    } else {
        $error = 'Foto gagal diunggah.';
    }
}

if ($error) {
    flash('error', $error);
    redirect('user/profile.php?edit=1');
}

$pdo->prepare('UPDATE users SET name = ?, phone = ?, address = ?, birth_date = ?, photo = ? WHERE id = ?')
    ->execute([$name, $phone, $address ?: null, $birth ?: null, $photo, $_SESSION['user_id']]);
if ($new !== '') {
    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
}
$_SESSION['name'] = $name;
flash('success', 'Profil diperbarui.');
redirect('user/profile.php');
