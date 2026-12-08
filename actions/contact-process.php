<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/contact.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('public/contact.php');
}
verifyCsrf();

$data = [];
foreach (['name', 'email', 'phone', 'subject', 'category', 'message'] as $field) {
    $data[$field] = post($field);
}

if ($data['name'] === '' || strlen($data['name']) > 100
    || !filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100
    || !preg_match('/^[0-9+\- ]{8,20}$/', $data['phone'])
    || $data['subject'] === '' || strlen($data['subject']) > 150
    || !isset(CONTACT_CATEGORIES[$data['category']])
    || $data['message'] === '' || strlen($data['message']) > 2000) {
    flash('error', 'Data belum lengkap atau tidak valid.');
    flash('old', $data);
    redirect('public/contact.php#form');
}

try {
    $pdo->prepare('INSERT INTO contact_messages (name, email, phone, subject, category, message) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute(array_values($data));
    flash('success', 'Pesan kamu sudah terkirim. Terima kasih!');
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    flash('error', 'Pesan gagal disimpan. Pastikan update_contact.sql sudah diimpor.');
    flash('old', $data);
}
redirect('public/contact.php#form');
