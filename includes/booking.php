<?php
const MAX_NIGHTS = 30;
const PAYMENT_MINUTES = 60;

// Booking yang lewat batas bayar dibatalkan agar kamarnya kosong kembali
function expireBookings(PDO $pdo): void
{
    $pdo->prepare(
        "UPDATE bookings SET status = 'cancelled'
         WHERE status = 'pending' AND id IN (
             SELECT booking_id FROM payments
             WHERE payment_type = 'payment' AND status = 'pending' AND expires_at < ?
         )"
    )->execute([date('Y-m-d H:i:s')]);
}

// Mengembalikan pesan kesalahan, atau '' jika data valid
function validateStay(string $checkin, string $checkout, int $guests, int $qty): string
{
    if (!validDate($checkin) || !validDate($checkout)) {
        return 'Tanggal belum diisi dengan benar.';
    }
    if ($checkin < date('Y-m-d')) {
        return 'Check-in tidak boleh tanggal yang sudah lewat.';
    }
    if ($checkout <= $checkin) {
        return 'Check-out harus setelah check-in.';
    }
    if (nights($checkin, $checkout) > MAX_NIGHTS) {
        return 'Lama menginap maksimal ' . MAX_NIGHTS . ' malam.';
    }
    if ($guests < 1 || $qty < 1) {
        return 'Jumlah pengunjung dan kamar minimal 1.';
    }
    return '';
}

function nights(string $checkin, string $checkout): int
{
    return (int) (new DateTime($checkin))->diff(new DateTime($checkout))->days;
}

// ID kamar yang kosong pada rentang tanggal
function availableRooms(PDO $pdo, int $roomTypeId, string $checkin, string $checkout): array
{
    expireBookings($pdo);
    $stmt = $pdo->prepare(
        "SELECT r.id FROM rooms r
         WHERE r.room_type_id = ? AND r.status = 'available'
           AND NOT EXISTS (
               SELECT 1 FROM booking_details bd
               JOIN bookings b ON b.id = bd.booking_id
               WHERE bd.item_type = 'room' AND bd.item_id = r.id
                 AND b.status IN ('pending', 'confirmed')
                 AND b.start_date < ? AND b.end_date > ?
           )
         ORDER BY r.id"
    );
    $stmt->execute([$roomTypeId, $checkout, $checkin]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Aturan refund: asuransi > 3 hari = 100%, <= 3 hari = 50%, tanpa asuransi = 0
function refundAmount(array $booking, bool $paid, string $requestDate): float
{
    if (!$paid || empty($booking['insurance_id'])) {
        return 0;
    }
    $days = (int) (new DateTime($requestDate))->diff(new DateTime($booking['start_date']))->format('%r%a');
    return (float) $booking['total_price'] * ($days > 3 ? 1 : 0.5);
}

// Validasi periode sewa alat. Mengembalikan pesan kesalahan, atau '' jika valid
function validateRental(string $start, string $end, int $qty): string
{
    if (!validDate($start) || !validDate($end)) {
        return 'Tanggal sewa belum diisi dengan benar.';
    }
    if ($start < date('Y-m-d')) {
        return 'Tanggal mulai tidak boleh tanggal yang sudah lewat.';
    }
    if ($end <= $start) {
        return 'Tanggal selesai harus setelah tanggal mulai.';
    }
    if (nights($start, $end) > MAX_NIGHTS) {
        return 'Lama sewa maksimal ' . MAX_NIGHTS . ' hari.';
    }
    if ($qty < 1) {
        return 'Jumlah unit minimal 1.';
    }
    return '';
}

// SQL sisa stok alat pada rentang tanggal: stok total dikurangi unit pada booking
// pending/confirmed yang tanggalnya bertabrakan. Parameter: (end, start).
const EQUIPMENT_AVAILABLE_SQL =
    "GREATEST(0, e.total_stock - COALESCE((
        SELECT SUM(bd.quantity) FROM booking_details bd
        JOIN bookings b ON b.id = bd.booking_id
        WHERE bd.item_type = 'equipment' AND bd.item_id = e.id
          AND b.status IN ('pending', 'confirmed')
          AND b.start_date < ? AND b.end_date > ?
    ), 0))";

function availableStock(PDO $pdo, int $equipmentId, string $start, string $end): int
{
    expireBookings($pdo);
    $stmt = $pdo->prepare(
        'SELECT ' . EQUIPMENT_AVAILABLE_SQL . " FROM equipment e
         WHERE e.id = ? AND e.status = 'active' AND e.`condition` = 'good'"
    );
    $stmt->execute([$end, $start, $equipmentId]);
    return (int) $stmt->fetchColumn();
}
