USE travana_db;

-- Alasan penolakan reservasi oleh admin (status booking yang ditolak = cancelled)
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS reject_reason VARCHAR(255) NULL;
