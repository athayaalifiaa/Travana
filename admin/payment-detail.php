<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
requireRole('admin');
expireBookings($pdo);

$stmt = $pdo->prepare(
    "SELECT p.*, COALESCE(p.paid_amount, p.amount) AS reported,
            b.booking_code, b.booking_type, b.start_date, b.end_date, b.guests, b.total_price, b.insurance_fee,
            b.status AS booking_status, b.guest_name, b.guest_email, b.guest_phone,
            u.name AS account_name, u.email AS account_email, u.phone AS account_phone,
            v.name AS verifier
     FROM payments p
     JOIN bookings b ON b.id = p.booking_id
     JOIN users u ON u.id = b.user_id
     LEFT JOIN users v ON v.id = p.verified_by
     WHERE p.id = ? AND p.payment_type = 'payment'"
);
$stmt->execute([(int) query('id')]);
$p = $stmt->fetch();
if (!$p || $p['status'] === 'pending') {
    flash('error', 'Transaksi pembayaran tidak ditemukan atau belum dikirim customer.');
    redirect('admin/payments.php');
}

// Destinasi / alat yang dipesan
$stmt = $pdo->prepare(
    "SELECT bd.item_type, bd.quantity, bd.subtotal, r.room_number, rt.name AS room, d.name AS destination, d.location, e.name AS equipment
     FROM booking_details bd
     LEFT JOIN rooms r ON r.id = bd.item_id AND bd.item_type = 'room'
     LEFT JOIN room_types rt ON rt.id = r.room_type_id
     LEFT JOIN destinations d ON d.id = rt.destination_id
     LEFT JOIN equipment e ON e.id = bd.item_id AND bd.item_type = 'equipment'
     WHERE bd.booking_id = ? ORDER BY bd.id"
);
$stmt->execute([$p['booking_id']]);
$items = $stmt->fetchAll();
$glamping = $p['booking_type'] === 'glamping';
$destination = $glamping && $items ? $items[0]['destination'] : 'Sewa Alat Camping';

// Riwayat transaksi untuk booking ini: pengiriman bukti, verifikasi, penolakan, dan refund
$stmt = $pdo->prepare(
    "SELECT l.created_at AS at, l.action, l.note, l.payment_id, u.name AS actor
     FROM payment_logs l JOIN payments x ON x.id = l.payment_id LEFT JOIN users u ON u.id = l.actor_id
     WHERE x.booking_id = ?"
);
$stmt->execute([$p['booking_id']]);
$history = $stmt->fetchAll();
$stmt = $pdo->prepare("SELECT COALESCE(paid_at, created_at) AS at, amount, id FROM payments WHERE booking_id = ? AND payment_type = 'refund'");
$stmt->execute([$p['booking_id']]);
foreach ($stmt->fetchAll() as $r) {
    $history[] = ['at' => $r['at'], 'action' => 'refund', 'note' => 'Refund ' . rupiah($r['amount']), 'payment_id' => $r['id'], 'actor' => null];
}
usort($history, fn($a, $b) => strcmp($b['at'], $a['at']));
$actionLabels = ['submitted' => 'Bukti dikirim customer', 'verified' => 'Pembayaran diverifikasi', 'rejected' => 'Pembayaran ditolak', 'refund' => 'Refund'];

// Pemeriksaan untuk verifikasi
$matches  = abs((float) $p['reported'] - (float) $p['total_price']) <= 0.009;
$hasProof = $p['proof_file'] && is_file(__DIR__ . '/../storage/payment-proofs/' . basename($p['proof_file']));
$isPdf    = $hasProof && strtolower(pathinfo($p['proof_file'], PATHINFO_EXTENSION)) === 'pdf';
$checks = [
    'Identitas pemesan lengkap (nama dan kontak)' => (bool) (($p['guest_name'] ?: $p['account_name']) && ($p['guest_email'] ?: $p['account_email'])),
    'Kode booking valid dan masih menunggu pembayaran' => $p['booking_status'] === 'pending',
    'Metode pembayaran tercatat' => (bool) $p['method'],
    'Bukti pembayaran tersedia' => $hasProof,
    'Nominal sesuai dengan tagihan' => $matches,
];
$canDecide = $p['status'] === 'waiting';
$code = paymentCode((int) $p['id']);

$pageTitle = 'Payment Detail'; $activePage = 'payments'; $layout = 'dashboard'; $customTopbar = true;
include __DIR__ . '/../includes/header.php';
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= url('admin/admin-dashboard.php') ?>">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= url('admin/payments.php') ?>">Payments</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($code) ?></li>
    </ol>
</nav>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Payment <?= e($code) ?></h1>
        <p class="mb-0">Periksa data pembayaran sebelum memverifikasi atau menolak.</p>
    </div>
    <span class="fs-6"><?= paymentBadge($p['status']) ?></span>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="card p-4 mb-3">
            <h5>Identitas Pemesan</h5>
            <p class="mb-1"><strong><?= e($p['guest_name'] ?: $p['account_name']) ?></strong></p>
            <p class="mb-1 text-break"><?= e($p['guest_email'] ?: $p['account_email']) ?></p>
            <p class="mb-1"><?= e($p['guest_phone'] ?: $p['account_phone'] ?: '-') ?></p>
            <?php if ($p['guest_name'] && $p['guest_name'] !== $p['account_name']): ?>
                <p class="small mb-0">Akun pemesan: <?= e($p['account_name']) ?> (<?= e($p['account_email']) ?>)</p>
            <?php endif; ?>
        </section>

        <section class="card p-4 mb-3">
            <h5>Booking</h5>
            <p class="mb-1">Kode booking: <strong><?= e($p['booking_code']) ?></strong></p>
            <p class="mb-1">Destinasi: <?= e($destination) ?></p>
            <?php foreach ($items as $item): ?>
                <p class="mb-1 small">
                    <?= $item['item_type'] === 'room' ? e($item['room']) . ' (' . e($item['room_number']) . ')' : e($item['equipment']) . ' x' . (int) $item['quantity'] ?>
                    &middot; <?= rupiah($item['subtotal']) ?>
                </p>
            <?php endforeach; ?>
            <p class="mb-1"><?= tanggal($p['start_date']) ?> - <?= tanggal($p['end_date']) ?> (<?= nights($p['start_date'], $p['end_date']) ?> <?= $glamping ? 'malam' : 'hari' ?>)</p>
            <p class="mb-0">Status booking: <?= statusBadge($p['booking_status']) ?></p>
        </section>

        <section class="card p-4 mb-3">
            <h5>Pembayaran</h5>
            <div class="row g-2">
                <div class="col-sm-6"><span class="small d-block">Metode</span><?= e(paymentMethodLabel($p['method'])) ?></div>
                <div class="col-sm-6"><span class="small d-block">Tanggal pembayaran</span><?= $p['paid_at'] ? e(date('d/m/Y H:i', strtotime($p['paid_at']))) : '-' ?></div>
                <div class="col-sm-6"><span class="small d-block">Nominal dibayarkan</span><strong><?= rupiah($p['reported']) ?></strong></div>
                <div class="col-sm-6"><span class="small d-block">Total tagihan<?= $p['insurance_fee'] > 0 ? ' (termasuk asuransi)' : '' ?></span><strong><?= rupiah($p['total_price']) ?></strong></div>
            </div>
            <?php if (!$matches): ?>
                <div class="alert alert-warning mt-3 mb-0">Nominal berbeda <?= rupiah(abs($p['reported'] - $p['total_price'])) ?> dari tagihan (<?= $p['reported'] > $p['total_price'] ? 'lebih' : 'kurang' ?> bayar).</div>
            <?php endif; ?>
        </section>

        <section class="card p-4 mb-3">
            <h5>Bukti Pembayaran</h5>
            <?php if (!$hasProof): ?>
                <div class="alert alert-light border mb-0">Tidak ada file bukti pembayaran (mis. pembayaran lama sebelum fitur verifikasi).</div>
            <?php elseif ($isPdf): ?>
                <iframe class="w-100 border rounded mb-2" style="height:480px" src="<?= url('admin/payment-proof.php?id=' . (int) $p['id']) ?>" title="Bukti pembayaran"></iframe>
                <a class="btn btn-sand btn-sm" href="<?= url('admin/payment-proof.php?id=' . (int) $p['id']) ?>" target="_blank" rel="noopener">Buka di tab baru</a>
            <?php else: ?>
                <a href="<?= url('admin/payment-proof.php?id=' . (int) $p['id']) ?>" target="_blank" rel="noopener">
                    <img class="img-fluid rounded border" style="max-height:480px;object-fit:contain" src="<?= url('admin/payment-proof.php?id=' . (int) $p['id']) ?>" alt="Bukti transfer <?= e($code) ?>">
                </a>
                <p class="small mt-2 mb-0">Klik gambar untuk memperbesar.</p>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="card p-4 mb-3">
            <h5>Pemeriksaan</h5>
            <?php foreach ($checks as $label => $ok): ?>
                <p class="mb-1 <?= $ok ? '' : 'text-danger' ?>"><?= $ok ? '&#10003;' : '&#10007;' ?> <?= e($label) ?></p>
            <?php endforeach; ?>
        </section>

        <?php if ($canDecide): ?>
        <section class="card p-4 mb-3">
            <h5>Verify Payment</h5>
            <form method="post" action="<?= url('actions/payment-verification.php') ?>">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <input type="hidden" name="decision" value="verify">
                <?php if (!$matches): ?>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="accept_mismatch" value="1" id="acceptMismatch" required>
                        <label class="form-check-label small" for="acceptMismatch">Saya sudah memeriksa dan tetap memverifikasi walau nominal berbeda dari tagihan.</label>
                    </div>
                <?php endif; ?>
                <button class="btn btn-travana w-100" type="submit" <?= $p['booking_status'] !== 'pending' ? 'disabled' : '' ?>
                        data-confirm="Verifikasi pembayaran <?= e($code) ?>? Booking tetap perlu dikonfirmasi di Manage Bookings.">Verify Payment</button>
            </form>
        </section>

        <section class="card p-4 mb-3">
            <h5>Reject Payment</h5>
            <form method="post" action="<?= url('actions/payment-verification.php') ?>">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <input type="hidden" name="decision" value="reject">
                <label class="form-label small" for="reason">Alasan penolakan (dilihat customer)</label>
                <textarea class="form-control mb-3" id="reason" name="reason" rows="3" minlength="5" maxlength="255" required
                          placeholder="Contoh: bukti transfer tidak terbaca / nominal tidak sesuai"></textarea>
                <button class="btn btn-outline-danger w-100" type="submit" data-confirm="Tolak pembayaran <?= e($code) ?>?">Reject Payment</button>
            </form>
        </section>
        <?php else: ?>
        <section class="card p-4 mb-3">
            <h5>Hasil Verifikasi</h5>
            <p class="mb-1"><?= paymentBadge($p['status']) ?></p>
            <?php if ($p['verified_at']): ?>
                <p class="small mb-1">Oleh <?= e($p['verifier'] ?: '-') ?> &middot; <?= e(date('d/m/Y H:i', strtotime($p['verified_at']))) ?></p>
            <?php endif; ?>
            <?php if ($p['status'] === 'rejected'): ?>
                <p class="mb-0">Alasan: <?= e($p['reject_reason'] ?: '-') ?></p>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <section class="card p-4">
            <h5>Riwayat Transaksi</h5>
            <?php foreach ($history as $h): ?>
                <div class="border-start border-3 ps-3 mb-3">
                    <strong><?= e($actionLabels[$h['action']] ?? $h['action']) ?></strong>
                    <span class="small d-block"><?= e(date('d/m/Y H:i', strtotime($h['at']))) ?> &middot; <?= e(paymentCode((int) $h['payment_id'])) ?><?= $h['actor'] ? ' &middot; ' . e($h['actor']) : '' ?></span>
                    <?php if ($h['note']): ?><span class="small d-block"><?= e($h['note']) ?></span><?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php if (!$history): ?><p class="small mb-0">Belum ada riwayat.</p><?php endif; ?>
        </section>
    </div>
</div>
<div class="mt-4"><a class="btn btn-outline-travana" href="<?= url('admin/payments.php') ?>">Kembali ke Payments</a></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
