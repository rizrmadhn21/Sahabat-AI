# Changelog

## 10 Desember 2026

- Phase 2: PHPUnit 10.5.67 dengan 15 feature tests/63 assertions pada SQLite memory; permission khusus identitas Officer; log outcome akses; consent records dan verifikasi wali; demo seeder berpagar environment; halaman privasi dan prosedur backup/restore.
- Memperbarui Guzzle ke 7.17.5 dan PHPUnit ke 10.5.67. Audit Composer masih melaporkan advisori pada Laravel 10 dan Carbon; framework major upgrade belum dilakukan.
- Sanitasi ulang gambar anonim dan tolak PDF/video anonim sampai sanitizer metadata aman tersedia. Matikan simulasi percakapan AI dan nyatakan status nonaktif secara jelas.
- Tambahkan kontrak provider AI yang default nonaktif tanpa integrasi/API key frontend.

- Menambahkan/merapikan fondasi permission RBAC dan cakupan program per institusi.
- Membatasi akses parent terhadap progres melalui permission guardian khusus.
- Menambahkan asesmen keselamatan konselor dan sesi dukungan yang terpisah dari alur Officer.
- Menyediakan manajemen operasional institusi/platform, kuis, konten, misi, kampanye, survei, notifikasi, dan audit terbatas.
- Melengkapi Safe Reporting dengan tiga mode identitas, bukti opsional privat, identitas pelapor yang hanya ditampilkan ke tim kasus berwenang, dan log akses detail/bukti sensitif.
- Menyediakan scope dashboard dan grafik aktivitas berdasarkan data aktual.
- Menambahkan dokumentasi audit, arsitektur, skema, role, proses bisnis, instalasi, akun demo, dan QA.
- AI Care tetap ditunda; dokumentasi menyatakan batas implementasi secara eksplisit.
