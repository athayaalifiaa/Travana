USE travana_db;

ALTER TABLE users ADD COLUMN IF NOT EXISTS gender ENUM('male','female') NULL;
