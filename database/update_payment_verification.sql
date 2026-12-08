USE travana_db;

-- Status baru: waiting = bukti sudah dikirim, menunggu verifikasi admin; rejected = ditolak admin
-- (paid = terverifikasi). pending tetap berarti customer belum membayar.
ALTER TABLE payments
  MODIFY COLUMN status ENUM('pending','waiting','paid','rejected','refunded') NOT NULL DEFAULT 'pending',
  ADD COLUMN IF NOT EXISTS paid_amount DECIMAL(12,2) NULL,
  ADD COLUMN IF NOT EXISTS proof_file VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS reject_reason VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS verified_by INT NULL,
  ADD COLUMN IF NOT EXISTS verified_at DATETIME NULL;

-- Riwayat transaksi: setiap pengiriman bukti, verifikasi, dan penolakan dicatat di sini
CREATE TABLE IF NOT EXISTS payment_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  payment_id INT NOT NULL,
  action ENUM('submitted','verified','rejected') NOT NULL,
  note VARCHAR(255) NULL,
  actor_id INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (payment_id),
  FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
  FOREIGN KEY (actor_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Pembayaran lama yang sudah berstatus paid dianggap terverifikasi
INSERT INTO payment_logs (payment_id, action, note, created_at)
SELECT p.id, 'verified', 'Data awal (sebelum fitur verifikasi)', COALESCE(p.paid_at, p.created_at)
FROM payments p
WHERE p.payment_type = 'payment' AND p.status = 'paid'
  AND NOT EXISTS (SELECT 1 FROM payment_logs l WHERE l.payment_id = p.id);
