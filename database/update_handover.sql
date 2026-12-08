USE travana_db;

-- Nilai ganti rugi untuk alat/kamar yang dikembalikan rusak atau hilang
ALTER TABLE handovers ADD COLUMN IF NOT EXISTS compensation DECIMAL(12,2) NOT NULL DEFAULT 0;
