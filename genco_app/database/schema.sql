-- Skema database Graduation Photo Finder (PROJECT.md bagian 8).
-- MySQL/MariaDB, InnoDB, utf8mb4. Jalankan sekali pada database kosong.
-- Perubahan struktur berikutnya lewat database/migrations/NNN_nama.sql.

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  university_name VARCHAR(150) NOT NULL,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(160) NOT NULL UNIQUE,
  event_date DATE NULL,
  drive_folder_id VARCHAR(100) NULL,
  rekognition_collection_id VARCHAR(100) NULL,
  status ENUM('draft','syncing','indexing','active','closed','archived') NOT NULL DEFAULT 'draft',
  sync_requested TINYINT(1) NOT NULL DEFAULT 0,
  last_synced_at DATETIME NULL,
  price_single INT UNSIGNED NOT NULL DEFAULT 0,      -- harga per foto (Rp)
  price_all INT UNSIGNED NULL,                       -- harga paket semua foto cocok (Rp), NULL = tidak ada
  retention_until DATE NULL,                         -- setelah tanggal ini data wajah dihapus
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS photos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  drive_file_id VARCHAR(100) NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  width INT UNSIGNED NULL,
  height INT UNSIGNED NULL,
  thumb_path VARCHAR(255) NULL,                      -- relatif terhadap /thumbs
  index_status ENUM('pending','processing','done','failed') NOT NULL DEFAULT 'pending',
  index_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  faces_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  error_message VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_event_file (event_id, drive_file_id),
  KEY idx_event_status (event_id, index_status),
  CONSTRAINT fk_photos_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS faces (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  photo_id BIGINT UNSIGNED NOT NULL,
  event_id INT UNSIGNED NOT NULL,
  rekognition_face_id VARCHAR(64) NOT NULL,
  confidence DECIMAL(5,2) NULL,
  bbox_json VARCHAR(255) NULL,
  KEY idx_photo (photo_id),
  KEY idx_event (event_id),
  CONSTRAINT fk_faces_photo FOREIGN KEY (photo_id) REFERENCES photos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS consents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  consent_version VARCHAR(20) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS search_sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token CHAR(64) NOT NULL UNIQUE,
  event_id INT UNSIGNED NOT NULL,
  consent_id BIGINT UNSIGNED NULL,
  matched_json MEDIUMTEXT NOT NULL,                  -- [{"photo_id":1,"similarity":97.4}, ...]
  match_count INT UNSIGNED NOT NULL DEFAULT 0,
  ip_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (                              -- katalog add-on
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  description VARCHAR(500) NULL,
  price INT UNSIGNED NOT NULL,
  weight_gram INT UNSIGNED NOT NULL,
  length_cm SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  width_cm SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  height_cm SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS event_products (                        -- harga/ketersediaan add-on per event
  event_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  price_override INT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (event_id, product_id),
  CONSTRAINT fk_ep_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  CONSTRAINT fk_ep_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(40) NOT NULL UNIQUE,            -- dipakai sebagai order_id Midtrans
  public_token CHAR(32) NOT NULL,                    -- untuk halaman status pesanan
  event_id INT UNSIGNED NOT NULL,
  search_session_id BIGINT UNSIGNED NULL,
  buyer_name VARCHAR(120) NOT NULL,
  buyer_email VARCHAR(150) NOT NULL,
  buyer_phone VARCHAR(30) NOT NULL,
  status ENUM('pending_payment','paid','expired','cancelled','failed','refunded') NOT NULL DEFAULT 'pending_payment',
  subtotal INT UNSIGNED NOT NULL DEFAULT 0,          -- foto
  addon_total INT UNSIGNED NOT NULL DEFAULT 0,
  shipping_cost INT UNSIGNED NOT NULL DEFAULT 0,
  grand_total INT UNSIGNED NOT NULL DEFAULT 0,
  needs_shipping TINYINT(1) NOT NULL DEFAULT 0,
  ship_recipient VARCHAR(120) NULL,
  ship_phone VARCHAR(30) NULL,
  ship_address TEXT NULL,
  ship_postal VARCHAR(10) NULL,
  ship_district_id INT UNSIGNED NULL,
  ship_area_label VARCHAR(255) NULL,                 -- "Kecamatan, Kota, Provinsi"
  courier_code VARCHAR(40) NULL,
  courier_service VARCHAR(60) NULL,
  fulfillment_status ENUM('new','processing','shipped','done','cancelled') NOT NULL DEFAULT 'new',
  tracking_number VARCHAR(80) NULL,                  -- diisi manual oleh Mitra
  admin_note TEXT NULL,
  snap_token VARCHAR(100) NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_status (status),
  KEY idx_event (event_id),
  KEY idx_fulfillment (fulfillment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (                           -- baris uang (dikirim ke Midtrans item_details)
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  item_type ENUM('photo','package_all','addon','shipping') NOT NULL,
  product_id INT UNSIGNED NULL,
  name VARCHAR(200) NOT NULL,
  unit_price INT UNSIGNED NOT NULL,
  qty INT UNSIGNED NOT NULL DEFAULT 1,
  line_total INT UNSIGNED NOT NULL,
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_photos (                          -- foto yang dibeli (snapshot saat order dibuat)
  order_id BIGINT UNSIGNED NOT NULL,
  photo_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (order_id, photo_id),
  CONSTRAINT fk_op_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (                              -- log notifikasi Midtrans
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  midtrans_transaction_id VARCHAR(80) NULL,
  payment_type VARCHAR(40) NULL,
  transaction_status VARCHAR(30) NOT NULL,
  fraud_status VARCHAR(30) NULL,
  gross_amount DECIMAL(12,2) NOT NULL,
  signature_valid TINYINT(1) NOT NULL,
  raw_payload MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS download_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  photo_id BIGINT UNSIGNED NOT NULL,
  token CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  max_downloads TINYINT UNSIGNED NOT NULL DEFAULT 5,
  download_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rate_limits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bucket VARCHAR(60) NOT NULL,
  key_hash CHAR(64) NOT NULL,
  hits INT UNSIGNED NOT NULL DEFAULT 1,
  window_start DATETIME NOT NULL,
  UNIQUE KEY uq_bucket_key (bucket, key_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(60) NOT NULL PRIMARY KEY,
  `value` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tambahan kolom/tabel untuk tampilan: lihat DESIGN.md bagian 9 (migrasi 002_design_fields.sql)

-- Isi awal settings (STEPS.md 1.4). Nilai dapat diubah lewat /admin/settings.
INSERT IGNORE INTO settings (`key`, `value`) VALUES
  ('watermark_text', 'Internasional Garment & Graduation Photo'),
  ('consent_version', '1.0'),
  ('consent_text', 'Saya setuju foto selfie saya diproses untuk mencari foto wisuda saya. Selfie tidak disimpan. Data wajah di foto hanya dipakai untuk pencarian dan dihapus setelah masa retensi event berakhir.'),
  ('privacy_url', '/privasi'),
  ('ship_origin_label', 'Pancoran, Jakarta Selatan'),
  ('ship_origin_postal', '12510'),
  ('retention_default_days', '180');
