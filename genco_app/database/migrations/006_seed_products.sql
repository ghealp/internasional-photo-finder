-- Migrasi 006: isi awal katalog add-on dari toko lama (Album & Bingkai Foto + bubble wrap).
-- Sumber: https://www.internasional.co.id/produk-kategori/album-bingkai-foto/ dan
-- https://www.internasional.co.id/produk/extra-bubble-wrap-packing/
-- Berat dan ukuran tidak dicantumkan di situs lama kecuali bubble wrap,
-- jadi dipakai nilai sementara 1000 gram dan 1x1x1 cm. Ubah lewat /admin/products.
-- INSERT IGNORE: aman dijalankan ulang, tidak menimpa perubahan admin.

INSERT IGNORE INTO products
  (sku, name, description, price, weight_gram, length_cm, width_cm, height_cm, is_active, sort_order)
VALUES
  ('ALB-2', 'Album lipat 2 foto studio',
   'Album lipat empat paper matte, anti gores dan anti air. Termasuk 2 foto ukuran 10R beserta file foto.',
   250000, 1000, 1, 1, 1, 1, 1),
  ('ALB-3', 'Album lipat 3 foto studio',
   'Album lipat empat paper matte, anti gores dan anti air. Termasuk 3 foto ukuran 10R beserta file foto.',
   400000, 1000, 1, 1, 1, 1, 2),
  ('ALB-4', 'Album lipat 4 foto Gunadarma',
   'Album lipat empat paper matte, anti gores dan anti air. Termasuk 4 foto ukuran 10R beserta file foto.',
   550000, 1000, 1, 1, 1, 1, 3),
  ('FRM-10R', 'Bingkai Foto ukuran 10R warna Emas',
   'Bingkai foto ukuran 10R warna emas untuk melengkapi momen penting Anda.',
   60000, 1000, 1, 1, 1, 1, 4),
  ('KVS-3040', 'Cetak Foto Kanvas dan Bingkai Frame ukuran 30 x 40',
   'Cetak foto kanvas 30 x 40 cm dengan bingkai frame. Jenis kanvas import premium, finishing gloss. Proses pengerjaan sekitar 3 hari setelah file dan pembayaran diterima.',
   700000, 1000, 1, 1, 1, 1, 5),
  ('KVS-4050', 'Cetak Foto Kanvas dan Bingkai Frame ukuran 40 x 50',
   'Cetak foto kanvas 40 x 50 cm dengan bingkai frame. Jenis kanvas import premium, finishing gloss. Proses pengerjaan sekitar 3 hari setelah file dan pembayaran diterima.',
   1100000, 1000, 1, 1, 1, 1, 6),
  ('KVS-5060', 'Cetak Foto Kanvas dan Bingkai Frame ukuran 50 x 60',
   'Cetak foto kanvas 50 x 60 cm dengan bingkai frame. Jenis kanvas import premium, finishing gloss. Proses pengerjaan sekitar 3 hari setelah file dan pembayaran diterima.',
   1300000, 1000, 1, 1, 1, 1, 7),
  ('KVS-6090', 'Cetak Foto Kanvas dan Bingkai Frame ukuran 60 x 90',
   'Cetak foto kanvas 60 x 90 cm dengan bingkai frame. Jenis kanvas import premium, finishing gloss. Proses pengerjaan sekitar 3 hari setelah file dan pembayaran diterima.',
   2000000, 1000, 1, 1, 1, 1, 8),
  ('BBL-WRAP', 'Extra Bubble Wrap packing',
   'Packing tambahan bubble wrap untuk mengurangi risiko produk rusak saat pengiriman.',
   3000, 100, 1, 1, 1, 1, 9);
