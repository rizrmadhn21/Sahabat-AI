# Arsitektur Sistem

## Stack dan alur

Laravel 10 menerima request melalui `routes/web.php`. Middleware `guest`, `auth`, `account.active`, CSRF Laravel, throttle login, dan middleware `permission` mengatur akses. Controller mengvalidasi request, menerapkan scope institution/class/case, lalu membaca atau menulis MySQL. Blade menyediakan shell aplikasi; dashboard memuat data lewat endpoint bootstrap JSON dan JavaScript vanilla. File profil serta bukti berada pada disk lokal privat, bukan folder publik.

## Lapisan domain utama

- Identity/RBAC: `users`, `roles`, `permissions`, `user_roles`, `role_permissions`; `User::hasPermission()` adalah pemeriksaan permission dan middleware `RequirePermission` menolak akses tanpa grant.
- Education: `learning_modules`, `learning_contents`, `module_contents`, `learning_enrollments`, `quizzes`, questions/options, attempts/answers.
- Ambassador and participation: komitmen, kompetensi/asesmen, profil/level/kredensial, misi/submission, kampanye/participants.
- Safeguarding: `bullying_reports`, evidence, assignment, actions, referrals, support sessions, safety assessments.
- Operations: surveys, notifications, audit logs, prompt templates, AI generations/conversations/messages/escalations.

## Batas keamanan data

Default deny diterapkan pada route privat dengan permission. Scope data tambahan harus diterapkan di query: teacher dibatasi kelas tanggung jawab, counselor kasus dengan assignment aktif, officer institusi dan assignment/antrean yang diizinkan, parent relasi wali dan consent, admin institusi, platform admin global. Kolom sensitif laporan dienkripsi pada payload narasi; pelapor anonim disimpan tanpa ID pelapor. Catatan konseling hanya tersedia pada jalur counselor yang ditugaskan.

## Transaksi dan audit

Operasi kuis, assignment kasus, dan submit laporan memakai transaksi. Perubahan penanganan dicatat sebagai `case_actions`; perubahan administratif tertentu masuk `audit_logs`. Pembukaan detail laporan dan unduh bukti dicatat pada `data_access_logs`. Audit log bersifat baca saja pada route aplikasi; akses sensitif lain belum seluruhnya memiliki audit baca granular.

## Batasan saat ini

Skema database historis adalah sumber aktif dan migrasi tambahan tidak membuat ulang tabel. Integrasi AI Care, backup terkelola, serta beberapa operasi administrasi global belum selesai. Keputusan penundaan AI dipertahankan sesuai arahan pengguna.
