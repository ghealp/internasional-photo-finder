-- Migrasi 002: kolom dan tabel tambahan untuk tampilan (DESIGN.md bagian 9).
-- Jalankan sekali setelah schema.sql. MySQL/MariaDB, InnoDB, utf8mb4.

ALTER TABLE events
  ADD COLUMN venue VARCHAR(150) NULL AFTER event_date,
  ADD COLUMN cover_image VARCHAR(255) NULL AFTER venue,
  ADD COLUMN logo_path VARCHAR(255) NULL AFTER cover_image;

ALTER TABLE products
  ADD COLUMN image_path VARCHAR(255) NULL AFTER description;

CREATE TABLE newsletter_subscribers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  ip_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
