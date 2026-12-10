# SAHABAT AI — Laravel 10

Aplikasi memakai Laravel 10, Blade, session authentication, dan database MySQL `sahabat_ai_db` yang sudah ada. Skema database lama dipakai langsung; Laravel tidak menjalankan migrasi yang membuat ulang tabel.

## Menjalankan secara lokal

1. Pastikan PHP 8.1+ dan MySQL aktif di Laragon.
2. Pasang dependensi Laravel 10, lalu jalankan `composer install` di folder proyek.
3. Salin `.env.example` menjadi `.env`, lalu sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
4. Jalankan `php artisan key:generate` satu kali. Jangan mengganti `APP_KEY` setelah laporan terenkripsi dibuat.
5. Jalankan `php artisan serve --host=127.0.0.1 --port=8000`, lalu buka `http://127.0.0.1:8000`.

Composer memasang dan mengunci `laravel/framework v10.50.5`. Sesuai persetujuan untuk memakai Laravel 10, `config.audit.block-insecure` dinonaktifkan agar Composer mengizinkan versi yang ditandai advisori. Karena itu, gunakan instalasi ini untuk pengembangan lokal; jangan menganggap pemblokiran advisori sebagai tanda bahwa dependensi bebas kerentanan. Audit Composer memerlukan koneksi Packagist.

Untuk virtual host Laragon, arahkan document root ke folder `public/`. Folder proyek utama sengaja tidak dilayani web server.

Masuk memakai akun yang sudah tersedia di tabel `users`; akun siswa perlu status aktif, persetujuan `GRANTED`, dan penugasan role pada `user_roles`.

## Data awal SAHABAT AI

Database sudah berisi katalog awal: 30 modul belajar, 10 misi, lima kategori laporan, lima kompetensi, dan tiga tingkat duta. Skrip idempoten [database/seed_demo_content.sql](database/seed_demo_content.sql) menambahkan baris konten tersebut tanpa mengubah akun atau data kasus.

Materi dan kuis SAHABAT Learn diisi melalui `php artisan sahabat:seed-learning`. Perintah ini aman dijalankan ulang; ia menyiapkan materi sesuai jenjang untuk setiap modul aktif beserta kuis pilihan ganda dan umpan baliknya. Progres hanya tercatat tuntas setelah nilai kuis memenuhi ambang lulus 75%. Untuk database yang sudah ada, jalankan migrasi tambahan dengan `php artisan migrate --force` setelah mencadangkan database; migrasi proyek menambahkan foto profil dan catatan tinjauan misi tanpa membuat ulang tabel.

## Modul terhubung

- Profil, jenjang, institusi, dan role dibaca dari tabel yang tersedia.
- Progres belajar, percobaan kuis, komitmen duta, kredensial digital, dan pengajuan misi disimpan di tabel SAHABAT AI terkait. Kuis wajib terkunci berurutan; refleksi misi ditinjau pendamping sebelum disetujui.
- Laporan disimpan pada `bullying_reports`; kronologi, waktu, lokasi, dan peran pelapor dienkripsi dengan Laravel `Crypt` memakai `APP_KEY`. Metadata sensitif tanggal dan lokasi tidak disimpan terbuka di kolom terpisah.
- Kode pelacakan laporan menggunakan token acak; halaman hanya mengembalikan status.
- Insight menampilkan angka agregat institusi sesuai role.
- Fitur AI ditunda; layar AI Care yang ada belum terhubung ke layanan AI.

Jangan jalankan `php artisan migrate:fresh` pada database ini. Proyek memakai skema yang telah ada. Laravel menyimpan session dan cache dalam folder `storage/`; pastikan folder tersebut dapat ditulis PHP.

Peran diberi ruang kerja dan navigasi terpisah: siswa, guru/dosen, orang tua/wali, konselor, petugas kasus, admin institusi, dan admin platform. Antrean kasus hanya tersedia bagi konselor serta petugas kasus; rincian kasus dibatasi per institusi, assignment petugas, dan setiap perubahan status dicatat pada case_actions.

## Dokumentasi proyek

Audit, arsitektur, skema database, role/permission, proses bisnis, instalasi, status akun demo, QA, dan changelog tersedia di folder [docs](docs/PROJECT_AUDIT.md).

Safe Reporting mendukung mode identitas diketahui, rahasia, atau anonim. Bukti opsional disimpan pada disk privat dan akses detail/bukti dicatat pada data_access_logs.

