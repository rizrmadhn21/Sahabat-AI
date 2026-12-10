# Quality Checks

## Menjalankan suite

PHPUnit 10.5.67 digunakan untuk PHP 8.3/Laravel 10. `phpunit.xml` mengunci seluruh tests ke SQLite `:memory:` dan tidak memakai database aplikasi. Jalankan `composer test` atau `vendor/bin/phpunit --testsuite Feature`. `php artisan test` belum tersedia karena Collision tidak dipasang.

Feature suite mencakup login valid/tidak valid/logout dan rotasi session ID, penolakan akun inactive/consent pending, akses kasus tujuh role, anonimitas, identitas rahasia khusus Officer, logging akses diizinkan/ditolak, submit laporan anonim tanpa bukti, sanitasi gambar, validasi file, consent wali, pencegahan bypass consent oleh Admin, dan guard opt-in seeder.

## Pemeriksaan yang dijalankan

- `vendor/bin/phpunit --testsuite Feature`: 15 tests, 63 assertions, lulus pada SQLite memory.
- `php artisan migrate:status`: 14 migrations berstatus Ran.
- `php artisan route:list --except-vendor`: route terdaftar tanpa error.
- Database aktif: 49 tabel inti, 3 tabel tambahan, dan tabel `migrations`.
- `composer validate --no-check-publish`: dependency manifest/lock valid.
- `composer audit --locked`: advisori masih tercatat pada Laravel Framework dan Carbon; lihat `docs/PROJECT_AUDIT.md`.
- `php -l` pada controller dan migration yang diubah: tidak ada kesalahan syntax.
- `node --check public/js/app.js`: berhasil.
- `php artisan view:cache`: berhasil.

## Pemeriksaan manual yang diperlukan

Coverage berikut belum ada: batas kelas Teacher; akses Parent lintas anak; assignment Counselor/Officer lintas institusi; pembatasan catatan konseling untuk Admin/Platform Admin; download bukti seluruh role; tiga mode reporting end-to-end; tracking kode; kuis/skor; ambassador; misi submit/verifikasi; kampanye; case assignment/action/closure; dan mobile. Gunakan data simulasi saja.

Jangan menyatakan aplikasi lolos QA sebelum skenario tersebut memiliki hasil yang tercatat.

