# Laporan Uji 2.8 — Indexing Wajah di Staging

Tanggal uji: 29 Desember 2026 (WIB)
Lingkungan: staging `https://staging.internasional.co.id`
Region AWS: `ap-southeast-2` (Sydney), akun 277416466790

## Ringkasan hasil

| Uji | Event | Foto | Selesai | Gagal | Wajah terindeks | Rata-rata waktu per foto |
|---|---|---|---|---|---|---|
| Uji 50 foto | ID 4 `Uji 50 Foto` | 50 | 50 | 0 | — | ±1,94 dtk |
| Uji 500 foto | ID 5 `Uji 500 Foto` | 500 | 500 | 0 | 625 | ±1,85 dtk (span) / ±2,28 dtk (wall) |

Catatan: rencana awal 1.000 foto. Atas permintaan Mitra, uji dihentikan di 364 foto dan event ID 5 dipangkas menjadi 500 foto (`foto-0001..0500.jpg` dari folder Drive `Genco Uji 1000`).

## Detail uji 500 foto

- Folder Drive: `Genco Uji 1000` (ID `1rky_9o8ngnf6kFkb3yff0QsJNVf8gQDU`), 1.000 file terunggah, dibagikan sebagai Viewer ke `genco-drive-reader@internasional.iam.gserviceaccount.com`.
- Indeks berjalan 22:27:08–22:46:09 WIB (cron tiap menit, batas 50 dtk per run).
- Selesai 500, gagal 0, status event `active`.
- Wajah: 625 dari 500 foto (rata-rata 1,25 wajah per foto).
- Kecepatan per run cron: ±24–28 foto per menit.
- Waktu per foto (span antar-foto dalam satu menit): rata-rata 1,85 dtk. Wall time termasuk jeda antar-run: 2,28 dtk per foto.
- Log: `storage/logs/app-2026-12-29.log`, tidak ada error beruntun.
- Thumbnail ber-watermark muncul untuk foto yang selesai.

## Verifikasi AWS

Dicek lewat AWS CloudShell (region `ap-southeast-2`):

```
aws rekognition describe-collection --collection-id genco-event-5 --region ap-southeast-2
```

Hasil:
- `FaceCount`: **625** (sama dengan jumlah wajah di database)
- `FaceModelVersion`: `7.0`
- `CollectionARN`: `arn:aws:rekognition:ap-southeast-2:277416466790:collection/genco-event-5`
- `CreationTimestamp`: 2026-12-29T15:27:07.819Z (= 22:27:07 WIB)
- `UserCount`: 0

Catatan: console Amazon Rekognition yang baru tidak punya menu "Face collections". Daftar collection dan isinya hanya bisa dicek lewat API/CLI (CloudShell, AWS CLI, atau SDK).

## Biaya awal (Cost Explorer, dicek 1 Januari 2027)

Pemakaian Amazon Rekognition per hari:

| Tanggal | Pemakaian | Biaya (UnblendedCost) |
|---|---|---|
| 2026-12-28 | 0 | USD 0,00 |
| 2026-12-29 | 560,19 | USD 0,00 |
| 2026-12-30 | 22,35 | USD 0,00 |
| 2026-12-31 | 0 | USD 0,00 |
| 2027-01-01 | 0 | USD 0,00 |

Biaya yang tercatat masih **USD 0,00** (kemungkinan tertutup free tier atau data Cost Explorer belum final). Cek ulang Billing/Cost Explorer 1–2 hari lagi untuk angka final.

## Langkah berikutnya

1. Cek ulang biaya Rekognition di Cost Explorer setelah 24–48 jam.
2. Lanjut ke Fase 3: halaman mahasiswa, selfie, dan galeri (`STEPS.md` 3.1–3.7).
