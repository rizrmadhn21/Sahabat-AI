# Quality Checks

## Kondisi suite

Repository belum memiliki folder `tests/`, konfigurasi PHPUnit, maupun dependency PHPUnit di `composer.json`. Perintah `php artisan test` dicoba, tetapi Laravel melaporkan command `test` tidak tersedia. Karena itu, belum ada test suite otomatis untuk diklaim lulus. Pengujian isolasi request lintas tujuh role masih menjadi pekerjaan.

## Pemeriksaan yang dijalankan

- `php artisan migrate:status`: 12 migrasi berstatus Ran.
- `php artisan route:list --except-vendor`: 53 route terdaftar.
- Query read-only `SHOW TABLES`: seluruh 49 tabel domain inti dan tabel tambahan tersedia (52 tabel termasuk `migrations`).
- `php -l` pada controller dan migration yang diubah: tidak ada kesalahan syntax.
- `node --check public/js/app.js`: berhasil.
- `php artisan view:cache`: berhasil.

## Pemeriksaan manual yang diperlukan

Uji login/logout dan akun nonaktif; penolakan permission; batas kelas Teacher; relasi/consent Parent; assignment Counselor; batas institusi dan assignment Officer; isolasi Admin; larangan catatan konseling bagi admin/Platform Admin; tiga mode pelaporan; tracking anonim; upload tipe file sah/tidak sah dan unduh bukti sesuai kewenangan; kelulusan kuis; alur misi/kampanye; dan mobile.

Jangan menyatakan aplikasi lolos QA sebelum skenario tersebut memiliki hasil yang tercatat.

