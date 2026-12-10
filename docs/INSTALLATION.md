# Instalasi Lokal (Laragon)

## Kebutuhan

- Windows dengan Laragon, PHP 8.1+, MySQL, Composer, dan Node.js hanya bila ingin memeriksa JavaScript.
- Database `sahabat_ai_db` yang berisi skema SAHABAT AI.

## Menjalankan

1. Buka terminal di folder project.
2. Jalankan `composer install` bila dependency belum tersedia.
3. Salin `.env.example` menjadi `.env`, lalu isi koneksi database lokal. Jangan membagikan `.env`.
4. Jalankan `php artisan key:generate` hanya untuk instalasi baru. Jangan mengganti key setelah data terenkripsi dibuat.
5. Pastikan database sudah dicadangkan, lalu jalankan `php artisan migrate --force` untuk migrasi tambahan yang belum berjalan.
6. Opsional: jalankan `php artisan sahabat:seed-learning` untuk menyiapkan pembelajaran/kuis.
7. Jalankan `php artisan serve --host=127.0.0.1 --port=8000` dan buka `http://127.0.0.1:8000`.

Untuk Laragon virtual host, document root harus mengarah ke `public/`. Jangan menjalankan `migrate:fresh`. AI Care belum memerlukan API key karena integrasi AI ditunda.

Untuk QA, jalankan `composer test`; test memakai SQLite memory, bukan database aktif. Akun demo hanya dapat dibuat dengan seeder berpagar environment (lihat `docs/DEMO_ACCOUNTS.md`). Backup dan restore belum otomatis; ikuti `docs/BACKUP_RESTORE.md`.

## Operasional

Pastikan `storage/` dan `bootstrap/cache` dapat ditulis PHP. Untuk deployment gunakan HTTPS, secret manager/environment yang aman, backup database terenkripsi, kebijakan retensi, dan monitoring error. Jangan deploy konfigurasi debug lokal.
