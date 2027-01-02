-- Migrasi 007: berat dan ukuran add-on hasil perkiraan (sementara sampai ada ukur asli).
-- Situs lama tidak mencantumkan berat/ukuran untuk 8 produk ini.
-- Kolom: weight_gram, length_cm, width_cm, height_cm.
-- Extra Bubble Wrap (BBL-WRAP) tidak diubah: 100 g, 1x1x1 cm.

UPDATE products SET weight_gram = 300,  length_cm = 30, width_cm = 25, height_cm = 3 WHERE sku = 'ALB-2';
UPDATE products SET weight_gram = 400,  length_cm = 30, width_cm = 25, height_cm = 4 WHERE sku = 'ALB-3';
UPDATE products SET weight_gram = 500,  length_cm = 30, width_cm = 25, height_cm = 5 WHERE sku = 'ALB-4';
UPDATE products SET weight_gram = 600,  length_cm = 33, width_cm = 28, height_cm = 3 WHERE sku = 'FRM-10R';
UPDATE products SET weight_gram = 2000, length_cm = 45, width_cm = 35, height_cm = 5 WHERE sku = 'KVS-3040';
UPDATE products SET weight_gram = 3000, length_cm = 55, width_cm = 45, height_cm = 6 WHERE sku = 'KVS-4050';
UPDATE products SET weight_gram = 4500, length_cm = 65, width_cm = 55, height_cm = 7 WHERE sku = 'KVS-5060';
UPDATE products SET weight_gram = 8000, length_cm = 95, width_cm = 65, height_cm = 8 WHERE sku = 'KVS-6090';
