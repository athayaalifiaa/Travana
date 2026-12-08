<?php
const MAX_NIGHTS = 30;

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
