# Audit Proyek SAHABAT AI

Tanggal audit: 10 Desember 2026. Audit dilakukan pada source Laravel dan koneksi MySQL yang dikonfigurasi di `.env`; nilai rahasia environment tidak dicatat.

## Ringkasan kondisi

- Framework: Laravel 10.50.5, PHP minimal 8.1, Blade, JavaScript vanilla, dan MySQL.
- Aplikasi terhubung ke `sahabat_ai_db`. Perintah `php artisan migrate:status` menunjukkan 12 migrasi proyek sudah berjalan.
- Terdapat 49 tabel domain rancangan inti di database aktif (ditambah tabel `migrations`). Tabel tambahan `case_safety_assessments` dan `data_access_logs` juga sudah tersedia.
- `routes/web.php` mendaftarkan 53 route, termasuk login, dashboard, belajar/kuis, misi, kampanye, laporan, penanganan kasus, dukungan konselor, eskalasi, dan administrasi.
- Implementasi memakai autentikasi session Laravel, password di kolom `password_hash`, middleware permission, serta permission yang terhubung lewat `user_roles`, `roles`, dan `role_permissions`.
- Folder `tests/` dan konfigurasi PHPUnit belum tersedia; `php artisan test` tidak tersedia. Pemeriksaan `db:show` juga belum dapat dipakai karena Doctrine DBAL tidak terpasang.

## Modul yang berjalan di backend

Pembelajaran dan kuis menyimpan enrollment, jawaban, nilai, dan kelulusan ke database. Modul wajib dikunci berurutan. Misi dan partisipasi kampanye memiliki endpoint. Duta menyimpan komitmen, asesmen, status, dan kredensial. Safe Reporting mengenkripsi payload narasi dan detail kejadian dengan `APP_KEY`; mode anonim menyimpan `reporter_user_id` sebagai `NULL`. Kasus memiliki antrean, penugasan, tindakan, rujukan, asesmen keselamatan, sesi pendampingan, dan unduhan bukti terbatas. Dashboard serta grafik membaca hitungan aktual dengan cakupan role.

## Database aktual dibanding rancangan

Semua 49 tabel inti tercatat: core/user management (9), LMS (10), generative AI (3), ambassador (7), misi/kampanye (4), laporan/kasus (7), AI Care (3), survei (4), notifikasi/audit (2). Tabel `case_safety_assessments` dan `data_access_logs` adalah tambahan.

Tabel rekomendasi `case_status_histories` dan `consent_records` belum ada. Perubahan status dan aktivitas administratif dicatat dalam `case_actions`/`audit_logs`; consent masih berada di kolom `users`. Akses sensitif detail laporan dan unduh bukti mulai dicatat di `data_access_logs`. Bukti opsional disimpan privat; mode anonim tidak menyimpan user ID atau nama file asli.

## Temuan dan risiko tersisa

- AI Care belum terhubung ke model AI; integrasi AI sebelumnya ditunda atas arahan pengguna. Yang tersedia adalah alur eskalasi terbatas, bukan chatbot siap pakai.
- Pembuatan dan pengelolaan admin belum mencakup setiap fitur yang diminta spesifikasi (misalnya backup terkelola dan integrasi eksternal). Jangan menganggap seluruh Definition of Done tercapai.
- Belum ada suite otomatis; cakupan lintas role perlu ditambah, khususnya parent-child, scope kelas, scope assignment, dan perlindungan anonimitas.
- Grafik aktivitas menggunakan data aktual 7 hari, tetapi bila tabel tidak memiliki timestamp yang sesuai hitungan akan kosong; tampilan nol tidak berarti ada aktivitas.
- `db:show` memerlukan Doctrine DBAL. Pemeriksaan tabel dilakukan melalui `SHOW TABLES` pada koneksi aktif tanpa perubahan data.
- Koneksi lokal memakai konfigurasi `.env`. Pastikan kredensial, APP_KEY, HTTPS, backup, dan pengaturan session aman sebelum deployment.

## Rencana pengembangan

Lanjutkan dengan test otomatis setelah dependency pengujian tersedia, tambahkan pencatatan persetujuan terpisah melalui migrasi yang aman, lalu validasi semua alur melalui akun development tujuh role. Integrasi AI tetap menunggu keputusan pengguna.

