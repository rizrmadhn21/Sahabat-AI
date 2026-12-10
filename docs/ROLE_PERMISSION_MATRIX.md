# Matriks Role dan Permission

Pemeriksaan permission menggunakan kode role dan grant aktif database. Middleware route adalah batas server-side; menu frontend hanya membantu navigasi dan bukan kontrol keamanan.

| Role | Cakupan utama | Batas data penting |
| --- | --- | --- |
| Student | LMS, kuis, duta, misi, kampanye, lapor, profil | Progres sendiri; tidak mengelola kasus atau melihat laporan lain |
| Teacher | Kelas tanggung jawab, monitoring belajar, misi sesuai izin, lapor | Tidak membaca catatan konseling; kelas dibatasi tanggung jawab |
| Counselor | Kasus assignment aktif, asesmen keselamatan, sesi rahasia, rujukan | Assignment aktif; detail kasus tidak mengembalikan identitas pelapor; catatan dibatasi counselor |
| Officer | Antrean dan kasus institusi sesuai cakupan, assignment, tindakan/status, bukti | Identitas mode rahasia/diketahui memerlukan `reporter.identity.view` yang dibatasi ke CASE_OFFICER; identitas anonim tidak tersedia |
| Parent | Anak terhubung dengan consent, progres yang diizinkan, laporan | Relasi guardian terverifikasi; tidak melihat anak lain atau catatan privat otomatis |
| Admin institusi | Pengguna, kelas, konten/program, statistik institusi, audit terbatas | Institusi sendiri; statistik kasus agregat, bukan isi sensitif |
| Platform Admin | Pengaturan role/permission serta data global operasional | Tidak memiliki jalur rutin ke catatan konseling/percakapan AI Care |

## Grant permission yang aktif pada database saat audit

| Role | Permission |
| --- | --- |
| Student | `learning.view`, `learning.take`, `ambassador.join`, `mission.submit`, `report.create`, `campaign.view` |
| Teacher | `learning.view`, `class.monitor`, `mission.review`, `report.create`, `campaign.view`, `analytics.class` |
| Counselor | `learning.view`, `report.create`, `report.review`, `case.assigned.view`, `support.manage`, `referral.manage`, `ai.escalation.view`, `analytics.case`, `campaign.view` |
| Officer | `learning.view`, `report.create`, `report.review`, `reporter.identity.view`, `case.manage`, `case.assign`, `case.assigned.view`, `referral.manage`, `analytics.case`, `campaign.view` |
| Parent | `guardian.progress.view`, `report.create`, `campaign.view` |
| Admin institusi | `dashboard.view`, `user.manage`, `role.manage`, `class.manage`, `learning.manage`, `content.review`, `mission.manage`, `mission.review`, `campaign.manage`, `campaign.view`, `report.analytics`, `analytics.institution`, `survey.manage`, `notification.manage`, `audit.view` |
| Platform Admin | `user.manage`, `role.manage`, `platform.manage`, `analytics.global`, `audit.view`, `content.review`, `security.monitor` |

Nilai `LECTURER` masih diterima sebagai alias `user_type` untuk data guru lama; tabel role aktif berisi tujuh aktor dan alias ini tidak menjadi role kedelapan.

`reporter.identity.view` adalah permission khusus. Migrasi memastikan grant hanya berada pada role CASE_OFFICER, dan controller tetap memeriksa `user_type` serta menolak akun yang juga memiliki role Counselor. Platform Admin tidak memiliki akses rutin terhadap identitas pelapor.

## Grant aktif dan endpoint

Gunakan `php artisan`/database untuk memeriksa `role_permissions` aktual; grant dikonfigurasi melalui migrasi `2026_12_10_090000_expand_rbac_permissions.php` dan rekonsiliasi lanjutan. Endpoint `api/cases*` memakai permission reporting/case lalu memeriksa lagi role, institution, dan assignment. Endpoint konseling memiliki pemeriksaan counselor dan assignment eksplisit. Route management memakai permission untuk operasi pengguna, role, kelas, konten, misi, kampanye, survei, notifikasi, dan platform.

Setiap perubahan matriks harus ditinjau agar tidak memberikan izin lewat role lain secara tidak sengaja. Jangan mengandalkan penyembunyian menu.
