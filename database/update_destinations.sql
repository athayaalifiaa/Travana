USE travana_db;

-- Kolom yang dipakai form "Add New Destination" dan halaman edit destinasi admin
ALTER TABLE destinations
  ADD COLUMN IF NOT EXISTS slug VARCHAR(200) NULL,
  ADD COLUMN IF NOT EXISTS short_description VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS gallery TEXT NULL,
  ADD COLUMN IF NOT EXISTS checkin_time TIME NOT NULL DEFAULT '14:00:00',
  ADD COLUMN IF NOT EXISTS checkout_time TIME NOT NULL DEFAULT '12:00:00',
  MODIFY COLUMN status ENUM('active','inactive','draft') NOT NULL DEFAULT 'active';

-- Destinasi lama diberi slug dari namanya
UPDATE destinations
SET slug = TRIM(BOTH '-' FROM LOWER(REPLACE(REPLACE(name, ' ', '-'), '''', '')))
WHERE slug IS NULL OR slug = '';

ALTER TABLE destinations ADD UNIQUE INDEX IF NOT EXISTS uq_destinations_slug (slug);

ALTER TABLE room_types
  ADD COLUMN IF NOT EXISTS accommodation_type ENUM('tent','cabin','villa') NULL,
  ADD COLUMN IF NOT EXISTS bed_configuration VARCHAR(100) NULL;
