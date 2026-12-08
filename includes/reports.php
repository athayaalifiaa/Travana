<?php
// Pembuat data laporan untuk ekspor spreadsheet. Setiap fungsi mengembalikan satu sheet:
// ['title' => ..., 'headers' => [...], 'rows' => [...], 'money' => [indeks kolom rupiah]]
// Filter dibaca dari array $opts (biasanya $_GET): q, status, type, date, from, to.
require_once __DIR__ . '/helpers.php';

function reportOpt(array $opts, string $key): string
{
    $value = $opts[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// Potongan SQL untuk rentang tanggal (opsional) pada kolom tanggal tertentu
function reportRange(array $opts, string $column): array
{
    $sql = '';
    $params = [];
    $from = reportOpt($opts, 'from');
    $to   = reportOpt($opts, 'to');
    if ($from !== '' && validDate($from)) {
        $sql .= " AND DATE($column) >= ?";
        $params[] = $from;
    }
    if ($to !== '' && validDate($to)) {
        $sql .= " AND DATE($column) <= ?";
        $params[] = $to;
    }
    return [$sql, $params];
}

function reportRows(PDO $pdo, string $sql, array $params = []): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function reportLike(string $text): string
{
    return '%' . addcslashes($text, '%_\\') . '%';
}

const REPORT_BOOKING_STATUS = ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
const REPORT_PAY_STATUS = [
    'waiting' => 'Menunggu verifikasi', 'paid' => 'Terverifikasi', 'rejected' => 'Ditolak',
    'pending' => 'Belum dibayar', 'refunded' => 'Refund',
];

function reportBookings(PDO $pdo, array $opts): array
{
    $where  = '';
    $params = [];
    $type   = reportOpt($opts, 'type');
    if (in_array($type, ['glamping', 'equipment'], true)) {
        $where .= ' AND b.booking_type = ?';
        $params[] = $type;
    }
    $status = reportOpt($opts, 'status');
    if (isset(REPORT_BOOKING_STATUS[$status])) {
        $where .= ' AND b.status = ?';
        $params[] = $status;
    }
    $q = reportOpt($opts, 'q');
    if ($q !== '') {
        $like = reportLike($q);
        $where .= ' AND (b.booking_code LIKE ? OR u.name LIKE ? OR b.guest_name LIKE ?
                    OR EXISTS (SELECT 1 FROM booking_details bd2
                               JOIN rooms r2 ON r2.id = bd2.item_id
                               JOIN room_types rt2 ON rt2.id = r2.room_type_id
                               JOIN destinations d2 ON d2.id = rt2.destination_id
                               WHERE bd2.booking_id = b.id AND bd2.item_type = \'room\' AND d2.name LIKE ?))';
        array_push($params, $like, $like, $like, $like);
    }
    $date = reportOpt($opts, 'date');
    if ($date !== '' && validDate($date)) {
        $where .= ' AND DATE(b.created_at) = ?';
        $params[] = $date;
    }
    [$rangeSql, $rangeParams] = reportRange($opts, 'b.created_at');
    $where .= $rangeSql;
    array_push($params, ...$rangeParams);

    $rows = reportRows($pdo,
        "SELECT b.booking_code, b.booking_type, u.name AS account_name,
                COALESCE(NULLIF(b.guest_name, ''), u.name) AS customer,
                COALESCE(NULLIF(b.guest_email, ''), u.email) AS email,
                COALESCE(NULLIF(b.guest_phone, ''), u.phone) AS phone,
                b.start_date, b.end_date, b.guests, b.insurance_fee, b.total_price, b.status, b.created_at,
                (SELECT GROUP_CONCAT(
                            CASE bd.item_type
                                WHEN 'room' THEN CONCAT(d.name, ' - ', rt.name, ' ', r.room_number)
                                ELSE CONCAT(eq.name, ' x', bd.quantity)
                            END SEPARATOR '; ')
                 FROM booking_details bd
                 LEFT JOIN rooms r ON bd.item_type = 'room' AND r.id = bd.item_id
                 LEFT JOIN room_types rt ON rt.id = r.room_type_id
                 LEFT JOIN destinations d ON d.id = rt.destination_id
                 LEFT JOIN equipment eq ON bd.item_type = 'equipment' AND eq.id = bd.item_id
                 WHERE bd.booking_id = b.id) AS items,
                (SELECT p.status FROM payments p WHERE p.booking_id = b.id AND p.payment_type = 'payment' ORDER BY p.id LIMIT 1) AS pay_status
         FROM bookings b JOIN users u ON u.id = b.user_id
         WHERE 1 = 1 $where ORDER BY b.id DESC", $params);

    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            $r['booking_code'], $r['booking_type'] === 'glamping' ? 'Glamping' : 'Sewa alat', $r['customer'], $r['account_name'],
            $r['email'], $r['phone'], $r['items'], $r['start_date'], $r['end_date'], (int) $r['guests'],
            (float) $r['insurance_fee'], (float) $r['total_price'],
            REPORT_BOOKING_STATUS[$r['status']] ?? $r['status'], REPORT_PAY_STATUS[$r['pay_status'] ?? 'pending'] ?? '-', $r['created_at'],
        ];
    }
    return [
        'title'   => 'Booking',
        'headers' => ['Kode Booking', 'Jenis', 'Nama Penyewa', 'Akun', 'Email', 'No. HP', 'Item / Destinasi', 'Check-in', 'Check-out',
                      'Jumlah Tamu', 'Biaya Asuransi', 'Total', 'Status Booking', 'Status Bayar', 'Dibuat'],
        'rows'    => $out,
        'money'   => [10, 11],
    ];
}

function reportPayments(PDO $pdo, array $opts): array
{
    $where  = '';
    $params = [];
    $map = ['pending' => 'waiting', 'verified' => 'paid', 'rejected' => 'rejected'];
    $status = reportOpt($opts, 'status');
    if (isset($map[$status])) {
        $where .= ' AND p.status = ?';
        $params[] = $map[$status];
    }
    $q = reportOpt($opts, 'q');
    if ($q !== '') {
        $like = reportLike($q);
        $where .= ' AND (b.booking_code LIKE ? OR u.name LIKE ? OR b.guest_name LIKE ?';
        array_push($params, $like, $like, $like);
        if (preg_match('/^(?:pay-?)?0*(\d+)$/i', $q, $m)) {
            $where .= ' OR p.id = ?';
            $params[] = (int) $m[1];
        }
        $where .= ')';
    }
    [$rangeSql, $rangeParams] = reportRange($opts, 'COALESCE(p.paid_at, p.created_at)');
    $where .= $rangeSql;
    array_push($params, ...$rangeParams);

    $rows = reportRows($pdo,
        "SELECT p.id, b.booking_code, COALESCE(NULLIF(b.guest_name, ''), u.name) AS customer,
                COALESCE((SELECT d.name FROM booking_details bd
                          JOIN rooms r ON r.id = bd.item_id
                          JOIN room_types rt ON rt.id = r.room_type_id
                          JOIN destinations d ON d.id = rt.destination_id
                          WHERE bd.booking_id = b.id AND bd.item_type = 'room' ORDER BY bd.id LIMIT 1), 'Sewa Alat Camping') AS destination,
                p.method, COALESCE(p.paid_amount, p.amount) AS amount, p.paid_at, p.status,
                v.name AS verifier, p.verified_at, p.reject_reason
         FROM payments p
         JOIN bookings b ON b.id = p.booking_id
         JOIN users u ON u.id = b.user_id
         LEFT JOIN users v ON v.id = p.verified_by
         WHERE p.payment_type = 'payment' AND p.status IN ('waiting', 'paid', 'rejected') $where
         ORDER BY p.id DESC", $params);

    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            paymentCode((int) $r['id']), $r['booking_code'], $r['customer'], $r['destination'], paymentMethodLabel($r['method']),
            (float) $r['amount'], $r['paid_at'], REPORT_PAY_STATUS[$r['status']] ?? $r['status'],
            $r['verifier'], $r['verified_at'], $r['reject_reason'],
        ];
    }
    return [
        'title'   => 'Pembayaran',
        'headers' => ['Payment ID', 'Kode Booking', 'Customer', 'Destinasi', 'Metode', 'Jumlah', 'Tanggal Bayar', 'Status',
                      'Diverifikasi Oleh', 'Waktu Verifikasi', 'Alasan Penolakan'],
        'rows'    => $out,
        'money'   => [5],
    ];
}

function reportRefunds(PDO $pdo, array $opts): array
{
    [$rangeSql, $rangeParams] = reportRange($opts, 'COALESCE(p.paid_at, p.created_at)');
    $rows = reportRows($pdo,
        "SELECT p.id, b.booking_code, COALESCE(NULLIF(b.guest_name, ''), u.name) AS customer, p.amount, p.paid_at
         FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN users u ON u.id = b.user_id
         WHERE p.payment_type = 'refund' $rangeSql ORDER BY p.id DESC", $rangeParams);
    $out = [];
    foreach ($rows as $r) {
        $out[] = [paymentCode((int) $r['id']), $r['booking_code'], $r['customer'], (float) $r['amount'], $r['paid_at']];
    }
    return ['title' => 'Refund', 'headers' => ['ID', 'Kode Booking', 'Customer', 'Jumlah Refund (dicatat)', 'Tanggal'], 'rows' => $out, 'money' => [3]];
}

function reportUsers(PDO $pdo, array $opts): array
{
    $where  = '';
    $params = [];
    if (in_array(reportOpt($opts, 'role'), ['user', 'staff', 'admin'], true)) {
        $where .= ' AND role = ?';
        $params[] = reportOpt($opts, 'role');
    }
    if (in_array(reportOpt($opts, 'status'), ['active', 'inactive'], true)) {
        $where .= ' AND status = ?';
        $params[] = reportOpt($opts, 'status');
    }
    if (reportOpt($opts, 'q') !== '') {
        $like = reportLike(reportOpt($opts, 'q'));
        $where .= ' AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    // Password sengaja tidak ikut diekspor
    $rows = reportRows($pdo, "SELECT id, name, email, phone, role, status, created_at FROM users WHERE 1 = 1 $where ORDER BY role, name", $params);
    $out = [];
    foreach ($rows as $r) {
        $out[] = [(int) $r['id'], $r['name'], $r['email'], $r['phone'], $r['role'], $r['status'] === 'active' ? 'Aktif' : 'Nonaktif', $r['created_at']];
    }
    return ['title' => 'Akun', 'headers' => ['ID', 'Nama', 'Email', 'No. HP', 'Role', 'Status', 'Bergabung'], 'rows' => $out];
}

function reportCancellations(PDO $pdo, array $opts): array
{
    $where  = '';
    $params = [];
    if (in_array(reportOpt($opts, 'status'), ['pending', 'approved', 'rejected'], true)) {
        $where .= ' AND c.status = ?';
        $params[] = reportOpt($opts, 'status');
    }
    [$rangeSql, $rangeParams] = reportRange($opts, 'c.created_at');
    $where .= $rangeSql;
    array_push($params, ...$rangeParams);

    $rows = reportRows($pdo,
        "SELECT b.booking_code, u.name, c.reason, c.status, c.refund_amount, c.staff_note, s.name AS staff_name, c.created_at
         FROM cancellations c
         JOIN bookings b ON b.id = c.booking_id
         JOIN users u ON u.id = c.user_id
         LEFT JOIN users s ON s.id = c.processed_by
         WHERE 1 = 1 $where ORDER BY c.id DESC", $params);
    $labels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
    $out = [];
    foreach ($rows as $r) {
        $out[] = [$r['booking_code'], $r['name'], $r['reason'], $labels[$r['status']] ?? $r['status'],
                  (float) $r['refund_amount'], $r['staff_note'], $r['staff_name'], $r['created_at']];
    }
    return [
        'title'   => 'Pembatalan',
        'headers' => ['Kode Booking', 'Pemohon', 'Alasan', 'Status', 'Refund (dicatat)', 'Catatan Staff', 'Diproses Oleh', 'Diajukan'],
        'rows'    => $out,
        'money'   => [4],
    ];
}

function reportHandovers(PDO $pdo, array $opts): array
{
    [$rangeSql, $rangeParams] = reportRange($opts, 'h.handover_date');
    $rows = reportRows($pdo,
        "SELECT h.handover_date, b.booking_code, h.handover_type, h.item_condition, h.compensation, s.name AS staff_name, h.notes
         FROM handovers h
         JOIN bookings b ON b.id = h.booking_id
         LEFT JOIN users s ON s.id = h.staff_id
         WHERE h.handover_date IS NOT NULL $rangeSql ORDER BY h.id DESC", $rangeParams);
    $conditions = ['good' => 'Baik', 'damaged' => 'Rusak', 'lost' => 'Hilang'];
    $out = [];
    foreach ($rows as $r) {
        $out[] = [$r['handover_date'], $r['booking_code'], $r['handover_type'] === 'return' ? 'Pengembalian' : 'Pengambilan',
                  $conditions[$r['item_condition']] ?? $r['item_condition'], (float) $r['compensation'], $r['staff_name'], $r['notes']];
    }
    return [
        'title'   => 'Serah Terima',
        'headers' => ['Waktu', 'Kode Booking', 'Jenis', 'Kondisi', 'Ganti Rugi', 'Staff', 'Catatan'],
        'rows'    => $out,
        'money'   => [4],
    ];
}

function reportEquipment(PDO $pdo, array $opts): array
{
    $rows = reportRows($pdo,
        "SELECT e.name, c.name AS category, e.price_per_day, e.total_stock, e.`condition`, e.status,
                (SELECT COALESCE(SUM(bd.quantity), 0) FROM booking_details bd
                 JOIN bookings b ON b.id = bd.booking_id
                 WHERE bd.item_type = 'equipment' AND bd.item_id = e.id AND b.status IN ('pending', 'confirmed')
                   AND b.start_date <= CURDATE() AND b.end_date > CURDATE()) AS in_use
         FROM equipment e JOIN categories c ON c.id = e.category_id ORDER BY c.name, e.name");
    $conditions = ['good' => 'Baik', 'damaged' => 'Rusak', 'lost' => 'Hilang'];
    $out = [];
    foreach ($rows as $r) {
        $out[] = [$r['name'], $r['category'], (float) $r['price_per_day'], (int) $r['total_stock'], (int) $r['in_use'],
                  max(0, (int) $r['total_stock'] - (int) $r['in_use']), $conditions[$r['condition']] ?? $r['condition'],
                  $r['status'] === 'active' ? 'Aktif' : 'Nonaktif'];
    }
    return [
        'title'   => 'Alat Camping',
        'headers' => ['Nama Alat', 'Kategori', 'Tarif / Hari', 'Stok Total', 'Sedang Disewa (hari ini)', 'Stok Tersedia', 'Kondisi', 'Status'],
        'rows'    => $out,
        'money'   => [2],
    ];
}

function reportRooms(PDO $pdo, array $opts): array
{
    $rows = reportRows($pdo,
        "SELECT d.name AS destination, rt.name AS room_type, rt.capacity, rt.price_per_night, r.room_number, r.status
         FROM rooms r
         JOIN room_types rt ON rt.id = r.room_type_id
         JOIN destinations d ON d.id = rt.destination_id
         ORDER BY d.name, rt.name, r.room_number");
    $labels = ['available' => 'Tersedia', 'maintenance' => 'Perawatan', 'inactive' => 'Nonaktif'];
    $out = [];
    foreach ($rows as $r) {
        $out[] = [$r['destination'], $r['room_type'], (int) $r['capacity'], (float) $r['price_per_night'], $r['room_number'], $labels[$r['status']] ?? $r['status']];
    }
    return [
        'title'   => 'Unit Kamar',
        'headers' => ['Destinasi', 'Jenis Kamar', 'Kapasitas', 'Tarif / Malam', 'No. Unit', 'Status Unit'],
        'rows'    => $out,
        'money'   => [3],
    ];
}

function reportDestinations(PDO $pdo, array $opts): array
{
    $rows = reportRows($pdo,
        "SELECT d.name, d.location, d.status, d.rating,
                (SELECT MIN(price_per_night) FROM room_types WHERE destination_id = d.id) AS price,
                (SELECT COUNT(*) FROM room_types WHERE destination_id = d.id) AS types,
                (SELECT COUNT(*) FROM rooms r JOIN room_types rt ON rt.id = r.room_type_id WHERE rt.destination_id = d.id) AS units
         FROM destinations d ORDER BY d.name");
    $out = [];
    foreach ($rows as $r) {
        $out[] = [$r['name'], $r['location'], ucfirst($r['status']), $r['price'] !== null ? (float) $r['price'] : null,
                  (int) $r['types'], (int) $r['units'], $r['rating'] !== null ? (float) $r['rating'] : null];
    }
    return [
        'title'   => 'Destinasi',
        'headers' => ['Nama', 'Lokasi', 'Status', 'Harga Mulai / Malam', 'Jenis Kamar', 'Jumlah Unit', 'Rating'],
        'rows'    => $out,
        'money'   => [3],
    ];
}

function reportLogs(PDO $pdo, array $opts): array
{
    $where  = '';
    $params = [];
    if ((int) reportOpt($opts, 'staff') > 0) {
        $where .= ' AND l.staff_id = ?';
        $params[] = (int) reportOpt($opts, 'staff');
    }
    if (reportOpt($opts, 'q') !== '') {
        $like = reportLike(reportOpt($opts, 'q'));
        $where .= ' AND (l.action LIKE ? OR l.description LIKE ?)';
        array_push($params, $like, $like);
    }
    [$rangeSql, $rangeParams] = reportRange($opts, 'l.created_at');
    $where .= $rangeSql;
    array_push($params, ...$rangeParams);

    $rows = reportRows($pdo,
        "SELECT l.created_at, u.name, u.role, l.action, l.description
         FROM staff_logs l JOIN users u ON u.id = l.staff_id WHERE 1 = 1 $where ORDER BY l.id DESC", $params);
    $out = [];
    foreach ($rows as $r) {
        $out[] = [$r['created_at'], $r['name'], $r['role'], $r['action'], $r['description']];
    }
    return ['title' => 'Audit Staff', 'headers' => ['Waktu', 'Nama', 'Role', 'Aksi', 'Keterangan'], 'rows' => $out];
}

function reportMessages(PDO $pdo, array $opts): array
{
    $where  = '';
    $params = [];
    if (reportOpt($opts, 'category') !== '') {
        $where .= ' AND category = ?';
        $params[] = reportOpt($opts, 'category');
    }
    if (reportOpt($opts, 'q') !== '') {
        $like = reportLike(reportOpt($opts, 'q'));
        $where .= ' AND (name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }
    [$rangeSql, $rangeParams] = reportRange($opts, 'created_at');
    $where .= $rangeSql;
    array_push($params, ...$rangeParams);

    $rows = reportRows($pdo, "SELECT created_at, name, email, phone, category, subject, message FROM contact_messages WHERE 1 = 1 $where ORDER BY id DESC", $params);
    $out = [];
    foreach ($rows as $r) {
        $out[] = [$r['created_at'], $r['name'], $r['email'], $r['phone'], $r['category'], $r['subject'], $r['message']];
    }
    return ['title' => 'Pesan Masuk', 'headers' => ['Waktu', 'Nama', 'Email', 'No. HP', 'Kategori', 'Subjek', 'Pesan'], 'rows' => $out];
}

// Ringkasan angka kunci (sheet pertama pada laporan lengkap)
function reportSummary(PDO $pdo, array $opts): array
{
    $one = function (string $sql) use ($pdo) {
        return $pdo->query($sql)->fetchColumn();
    };
    $paid   = (float) $one("SELECT COALESCE(SUM(COALESCE(paid_amount, amount)), 0) FROM payments WHERE payment_type = 'payment' AND status = 'paid'");
    $refund = (float) $one("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_type = 'refund' AND status = 'refunded'");
    $rows = [
        ['Dibuat pada', date('d/m/Y H:i')],
        ['Booking glamping', (int) $one("SELECT COUNT(*) FROM bookings WHERE booking_type = 'glamping'")],
        ['Booking sewa alat', (int) $one("SELECT COUNT(*) FROM bookings WHERE booking_type = 'equipment'")],
    ];
    foreach (REPORT_BOOKING_STATUS as $key => $label) {
        $rows[] = ["Booking $label", (int) $one("SELECT COUNT(*) FROM bookings WHERE status = '$key'")];
    }
    $rows[] = ['Pembayaran menunggu verifikasi', (int) $one("SELECT COUNT(*) FROM payments WHERE payment_type = 'payment' AND status = 'waiting'")];
    $rows[] = ['Pembatalan menunggu', (int) $one("SELECT COUNT(*) FROM cancellations WHERE status = 'pending'")];
    $rows[] = ['Pendapatan terverifikasi (Rp)', $paid];
    $rows[] = ['Refund dicatat (Rp)', $refund];
    $rows[] = ['Pendapatan bersih (Rp)', $paid - $refund];
    $rows[] = ['Destinasi aktif', (int) $one("SELECT COUNT(*) FROM destinations WHERE status = 'active'")];
    $rows[] = ['Akun customer', (int) $one("SELECT COUNT(*) FROM users WHERE role = 'user'")];
    return ['title' => 'Ringkasan', 'headers' => ['Metrik', 'Nilai'], 'rows' => $rows, 'money' => []];
}

// Daftar laporan: kunci => [label, fungsi, boleh diakses staff]
function reportCatalog(): array
{
    return [
        'bookings'     => ['Booking & transaksi',      'reportBookings',      true],
        'payments'     => ['Pembayaran',               'reportPayments',      false],
        'refunds'      => ['Refund',                   'reportRefunds',       false],
        'cancellations'=> ['Pembatalan',               'reportCancellations', true],
        'handovers'    => ['Serah terima',             'reportHandovers',     true],
        'equipment'    => ['Alat camping & stok',      'reportEquipment',     true],
        'rooms'        => ['Unit kamar',               'reportRooms',         true],
        'destinations' => ['Destinasi',                'reportDestinations',  false],
        'users'        => ['Akun (admin, staff, user)', 'reportUsers',        false],
        'logs'         => ['Audit staff',              'reportLogs',          false],
        'messages'     => ['Pesan masuk',              'reportMessages',      false],
    ];
}

// Satu sheet berdasarkan kunci, atau null kalau kunci tidak dikenal
function buildReport(PDO $pdo, string $key, array $opts): ?array
{
    $catalog = reportCatalog();
    return isset($catalog[$key]) ? call_user_func($catalog[$key][1], $pdo, $opts) : null;
}

// Workbook berisi semua sheet
function buildFullWorkbook(PDO $pdo, array $opts): array
{
    $sheets = [reportSummary($pdo, $opts)];
    foreach (reportCatalog() as $key => $info) {
        $sheets[] = call_user_func($info[1], $pdo, $opts);
    }
    return $sheets;
}
