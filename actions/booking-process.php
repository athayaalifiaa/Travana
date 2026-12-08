<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('public/destinations.php');
}
verifyCsrf();

$id       = (int) post('id');
$typeId   = (int) post('room_type');
$checkin  = post('checkin');
$checkout = post('checkout');
$guests   = (int) post('guests');
$qty      = (int) post('qty');
$name     = post('name');
$email    = post('email');
$phone    = post('phone');
$insId    = (int) post('insurance');

function back(string $message): void
{
    global $id, $typeId, $checkin, $checkout, $guests, $qty, $name, $email, $phone, $insId;
    flash('error', $message);
    flash('old', ['name' => $name, 'email' => $email, 'phone' => $phone, 'insurance' => $insId]);
    redirect('user/checkout.php?' . http_build_query([
        'id' => $id, 'room_type' => $typeId, 'checkin' => $checkin,
        'checkout' => $checkout, 'guests' => $guests, 'qty' => $qty,
    ]));
}

if ($error = validateStay($checkin, $checkout, $guests, $qty)) {
    back($error);
}
if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 100 || !preg_match('/^[0-9+\- ]{8,20}$/', $phone)) {
    back('Data pemesan belum lengkap atau tidak valid.');
}

try {
    $pdo->beginTransaction();

    // Kunci baris kamar agar tidak terjadi double booking
    $lock = $pdo->prepare('SELECT id FROM rooms WHERE room_type_id = ? FOR UPDATE');
    $lock->execute([$typeId]);
    $lock->fetchAll();

    $stmt = $pdo->prepare(
        "SELECT rt.capacity, rt.price_per_night FROM room_types rt
         JOIN destinations d ON d.id = rt.destination_id
         WHERE rt.id = ? AND d.id = ? AND d.status = 'active'"
    );
    $stmt->execute([$typeId, $id]);
    $room = $stmt->fetch();

    $free = $room ? availableRooms($pdo, $typeId, $checkin, $checkout) : [];
    if (!$room || $guests > $room['capacity'] * $qty || $qty > count($free)) {
        $pdo->rollBack();
        back('Kamar tidak tersedia untuk pilihan tersebut.');
    }

    // Harga selalu dihitung di server
    $fee = 0;
    $insurance = null;
    if ($insId > 0) {
        $stmt = $pdo->prepare("SELECT id, price FROM insurance WHERE id = ? AND status = 'active'");
        $stmt->execute([$insId]);
        if ($row = $stmt->fetch()) {
            $insurance = (int) $row['id'];
            $fee = (float) $row['price'];
        }
    }
    $price    = (float) $room['price_per_night'];
    $perRoom  = $price * nights($checkin, $checkout);
    $total    = $perRoom * $qty + $fee;
    $code     = 'TRV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

    $pdo->prepare(
        "INSERT INTO bookings (user_id, booking_code, booking_type, start_date, end_date, insurance_id,
                               insurance_fee, total_price, status, guests, guest_name, guest_email, guest_phone)
         VALUES (?, ?, 'glamping', ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?)"
    )->execute([$_SESSION['user_id'], $code, $checkin, $checkout, $insurance, $fee, $total, $guests, $name, $email, $phone]);
    $bookingId = (int) $pdo->lastInsertId();

    $detail = $pdo->prepare(
        "INSERT INTO booking_details (booking_id, item_type, item_id, quantity, price, subtotal)
         VALUES (?, 'room', ?, 1, ?, ?)"
    );
    foreach (array_slice($free, 0, $qty) as $roomId) {
        $detail->execute([$bookingId, $roomId, $price, $perRoom]);
    }

    $pdo->prepare('INSERT INTO payments (booking_id, amount, expires_at) VALUES (?, ?, ?)')
        ->execute([$bookingId, $total, date('Y-m-d H:i:s', time() + PAYMENT_MINUTES * 60)]);
    $pdo->commit();
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($ex->getMessage());
    back('Booking gagal disimpan. Pastikan update_booking.sql dan update_payment.sql sudah diimpor, lalu coba lagi.');
}

redirect('user/payment.php?code=' . urlencode($code));
