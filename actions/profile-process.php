<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('user/profile.php');
}
verifyCsrf();

$name    = post('name');
$email   = strtolower(post('email'));
$gender  = post('gender');
$confirm = (string) ($_POST['password_confirm'] ?? '');
$remove  = post('remove_photo') === '1';
$phone   = post('phone');
$address = post('address');
$birth   = post('birth_date');
$current = (string) ($_POST['current_password'] ?? '');
$new     = (string) ($_POST['password'] ?? '');
$file    = $_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE];

$stmt = $pdo->prepare('SELECT password, photo, email FROM users WHERE id = ?');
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
} elseif ($new !== $confirm) {
    $error = 'Konfirmasi password baru tidak sama.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    $error = 'Format email tidak valid.';
} elseif (!in_array($gender, ['', 'male', 'female'], true)) {
    $error = 'Jenis kelamin tidak valid.';
} elseif (($new !== '' || $email !== strtolower($user['email'])) && !password_verify($current, $user['password'])) {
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

if (!$error) {
    $check = $pdo->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
    $check->execute([$email, $_SESSION['user_id']]);
    if ($check->fetch()) {
        $error = 'Email sudah dipakai akun lain.';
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
} elseif (!$error && $remove && $photo) {
    $path = __DIR__ . '/../assets/uploads/' . basename($photo);
    if (is_file($path)) {
        unlink($path);
    }
    $photo = null;
}

if ($error) {
    flash('error', $error);
    flash('old', ['name' => $name, 'email' => $email, 'phone' => $phone, 'address' => $address,
                  'birth_date' => $birth, 'gender' => $gender]);
    redirect('user/edit-profile.php');
}

$pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ?, gender = ?, address = ?, birth_date = ?, photo = ? WHERE id = ?')
    ->execute([$name, $email, $phone, $gender ?: null, $address ?: null, $birth ?: null, $photo, $_SESSION['user_id']]);
if ($new !== '') {
    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
}
$_SESSION['name'] = $name;
flash('success', 'Profil diperbarui.');
redirect('user/profile.php');
