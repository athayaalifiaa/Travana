<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('public/equipment.php');
}
verifyCsrf();

$id    = (int) post('id');
$start = post('start');
$end   = post('end');
$qty   = (int) post('qty');
$name  = post('name');
$email = post('email');
$phone = post('phone');

function backToCheckout(string $message): void
{
    global $id, $start, $end, $qty, $name, $email, $phone;
    flash('error', $message);
    flash('old', ['name' => $name, 'email' => $email, 'phone' => $phone]);
    redirect('user/equipment-checkout.php?' . http_build_query(['id' => $id, 'start' => $start, 'end' => $end, 'qty' => $qty]));
}

if ($error = validateRental($start, $end, $qty)) {
    backToCheckout($error);
}
if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 100 || !preg_match('/^[0-9+\- ]{8,20}$/', $phone)) {
    backToCheckout('Data penyewa belum lengkap atau tidak valid.');
}

try {
    $pdo->beginTransaction();

    // Kunci baris alat agar dua pemesanan bersamaan tidak melebihi stok
    $stmt = $pdo->prepare("SELECT id, price_per_day, total_stock, `condition` FROM equipment WHERE id = ? AND status = 'active' FOR UPDATE");
    $stmt->execute([$id]);
    $item = $stmt->fetch();

    if (!$item || $item['condition'] !== 'good') {
        $pdo->rollBack();
        backToCheckout('Alat tidak dapat disewa.');
    }

    expireBookings($pdo);
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(bd.quantity), 0) FROM booking_details bd
         JOIN bookings b ON b.id = bd.booking_id
         WHERE bd.item_type = 'equipment' AND bd.item_id = ?
           AND b.status IN ('pending', 'confirmed') AND b.start_date < ? AND b.end_date > ?"
    );
    $stmt->execute([$id, $end, $start]);
    $left = (int) $item['total_stock'] - (int) $stmt->fetchColumn();

    if ($qty > $left) {
        $pdo->rollBack();
        backToCheckout($left > 0 ? "Hanya tersisa $left unit pada tanggal tersebut." : 'Stok habis pada tanggal tersebut.');
    }

    // Harga selalu dihitung di server
    $price = (float) $item['price_per_day'];
    $sub   = $price * nights($start, $end) * $qty;
    $code  = 'TRV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

    $pdo->prepare(
        "INSERT INTO bookings (user_id, booking_code, booking_type, start_date, end_date, insurance_id,
                               insurance_fee, total_price, status, guests, guest_name, guest_email, guest_phone)
         VALUES (?, ?, 'equipment', ?, ?, NULL, 0, ?, 'pending', 1, ?, ?, ?)"
    )->execute([$_SESSION['user_id'], $code, $start, $end, $sub, $name, $email, $phone]);
    $bookingId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        "INSERT INTO booking_details (booking_id, item_type, item_id, quantity, price, subtotal)
         VALUES (?, 'equipment', ?, ?, ?, ?)"
    )->execute([$bookingId, $id, $qty, $price, $sub]);

    $pdo->prepare('INSERT INTO payments (booking_id, amount, expires_at) VALUES (?, ?, ?)')
        ->execute([$bookingId, $sub, date('Y-m-d H:i:s', time() + PAYMENT_MINUTES * 60)]);
    $pdo->commit();
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($ex->getMessage());
    backToCheckout('Pemesanan gagal disimpan. Coba lagi.');
}

redirect('user/payment.php?code=' . urlencode($code));
