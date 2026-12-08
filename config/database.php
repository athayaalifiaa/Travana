<?php
$db_host = 'localhost';
$db_name = 'travana_db';
$db_user = 'root';
$db_pass = '';   // bawaan XAMPP: kosong

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    die('Koneksi database gagal. Pastikan MySQL di XAMPP sudah menyala dan travana_db sudah diimpor.');
}
