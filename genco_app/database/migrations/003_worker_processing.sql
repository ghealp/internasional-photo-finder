-- Migrasi 003: waktu mulai proses indexing per foto (STEPS.md 2.6).
-- Dipakai worker untuk mengembalikan foto processing > 10 menit ke pending.
-- Jalankan sekali setelah schema.sql dan 002_design_fields.sql.

ALTER TABLE photos
  ADD COLUMN processing_started_at DATETIME NULL AFTER index_attempts;
