# Audit Proyek SAHABAT AI

Tanggal audit: 10 Desember 2026. Audit dilakukan pada source Laravel dan koneksi MySQL yang dikonfigurasi di `.env`; nilai rahasia environment tidak dicatat.

## Ringkasan kondisi

- Framework: Laravel 10.50.5, PHP minimal 8.1, Blade, JavaScript vanilla, dan MySQL.
- Aplikasi terhubung ke `sahabat_ai_db`. Perintah `php artisan migrate:status` menunjukkan migration additive sampai Phase 2 telah berjalan.
- Database berisi 49 tabel domain inti, tambahan `case_safety_assessments`, `data_access_logs`, `consent_records`, serta tabel `migrations`.
- `routes/web.php` mendaftarkan route login, dashboard, belajar/kuis, misi, kampanye, laporan, penanganan kasus, dukungan konselor, eskalasi, dan administrasi.
- Implementasi memakai autentikasi session Laravel, password di kolom `password_hash`, middleware permission, serta permission yang terhubung lewat `user_roles`, `roles`, dan `role_permissions`.
- PHPUnit 10.5.67 dan feature tests tersedia; konfigurasi test memakai SQLite `:memory:`. `php artisan test` tidak tersedia karena Collision belum dipasang; gunakan `composer test`.

## Modul yang berjalan di backend

Pembelajaran dan kuis menyimpan enrollment, jawaban, nilai, dan kelulusan ke database. Modul wajib dikunci berurutan. Misi dan partisipasi kampanye memiliki endpoint. Duta menyimpan komitmen, asesmen, status, dan kredensial. Safe Reporting mengenkripsi payload narasi dan detail kejadian dengan `APP_KEY`; mode anonim menyimpan `reporter_user_id` sebagai `NULL`. Kasus memiliki antrean, penugasan, tindakan, rujukan, asesmen keselamatan, sesi pendampingan, dan unduhan bukti terbatas. Dashboard serta grafik membaca hitungan aktual dengan cakupan role.

## Database aktual dibanding rancangan

Semua 49 tabel inti tercatat: core/user management (9), LMS (10), generative AI (3), ambassador (7), misi/kampanye (4), laporan/kasus (7), AI Care (3), survei (4), notifikasi/audit (2). Tabel `case_safety_assessments` dan `data_access_logs` adalah tambahan.

Riwayat status kasus berada di `case_actions`; consent kini memiliki tabel append-only tersendiri, sementara status ringkas pada `users` dipertahankan. `data_access_logs` mencatat detail kasus, identitas, bukti, dan upaya yang ditolak beserta role/outcome. Bukti privat; gambar anonim di-encode ulang dan PDF/video anonim ditolak sampai sanitasi metadata tersedia.

## Temuan dan risiko tersisa

- AI Care belum terhubung ke model AI; integrasi AI sebelumnya ditunda atas arahan pengguna. Yang tersedia adalah alur eskalasi terbatas, bukan chatbot siap pakai.
- Pembuatan dan pengelolaan admin belum mencakup setiap fitur yang diminta spesifikasi (misalnya backup terkelola dan integrasi eksternal). Jangan menganggap seluruh Definition of Done tercapai.
- Test suite terakhir: 15 tests dan 63 assertions lulus. Cakupan scope kelas/assignment lintas institusi, unduh bukti sukses, serta business process LMS/misi/kampanye masih perlu ditambah.
- Grafik aktivitas menggunakan data aktual 7 hari, tetapi bila tabel tidak memiliki timestamp yang sesuai hitungan akan kosong; tampilan nol tidak berarti ada aktivitas.
- `db:show` memerlukan Doctrine DBAL. Pemeriksaan tabel dilakukan melalui `SHOW TABLES` pada koneksi aktif tanpa perubahan data.
- Koneksi lokal memakai konfigurasi `.env`. Pastikan kredensial, APP_KEY, HTTPS, backup, dan pengaturan session aman sebelum deployment.
- Seeder demo berada di `database/seeders/DemoAccountsSeeder.php`; belum dijalankan di database aplikasi aktif. Ia memerlukan opt-in environment dan hanya untuk fixture lokal/testing.
- Restore uji belum dilakukan. Prosedur ada di `docs/BACKUP_RESTORE.md`; backup otomatis belum dikonfigurasi.
- Antivirus/malware scanning untuk PDF/video non-anonim belum tersedia di environment dan belum dikonfigurasi.
- `composer audit --locked` masih melaporkan 40 advisori pada `laravel/framework` dan `nesbot/carbon`. Mitigasi dependency dalam major yang sama telah diterapkan jika tersedia, tetapi beberapa perbaikan memerlukan framework major baru. Project belum layak disebut production-ready sampai versi framework disepakati dan risiko tersebut ditutup.

## Rencana pengembangan

Lanjutkan dengan pengujian scope yang belum tercakup dan validasi seluruh alur melalui fixture sintetis. Integrasi AI tetap nonaktif sampai provider, kebijakan keselamatan, dan persetujuan konfigurasi tersedia.

