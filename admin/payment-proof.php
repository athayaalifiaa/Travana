<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
requireRole('admin');

// Menampilkan bukti pembayaran; file disimpan di storage/ sehingga hanya admin yang bisa membukanya
$stmt = $pdo->prepare("SELECT proof_file FROM payments WHERE id = ? AND payment_type = 'payment'");
$stmt->execute([(int) query('id')]);
$file = basename((string) $stmt->fetchColumn());
$path = __DIR__ . '/../storage/payment-proofs/' . $file;

if ($file === '' || !is_file($path)) {
    http_response_code(404);
    exit('Bukti pembayaran tidak ditemukan.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
    http_response_code(404);
    exit('Bukti pembayaran tidak ditemukan.');
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . $file . '"');
readfile($path);
