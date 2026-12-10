# Arsitektur Sistem

## Stack dan alur

Laravel 10 menerima request melalui `routes/web.php`. Middleware `guest`, `auth`, `account.active`, CSRF Laravel, throttle login, dan middleware `permission` mengatur akses. Controller mengvalidasi request, menerapkan scope institution/class/case, lalu membaca atau menulis MySQL. Blade menyediakan shell aplikasi; dashboard memuat data lewat endpoint bootstrap JSON dan JavaScript vanilla. File profil serta bukti berada pada disk lokal privat, bukan folder publik.

## Lapisan domain utama

- Identity/RBAC: `users`, `roles`, `permissions`, `user_roles`, `role_permissions`; `User::hasPermission()` adalah pemeriksaan permission dan middleware `RequirePermission` menolak akses tanpa grant.
- Education: `learning_modules`, `learning_contents`, `module_contents`, `learning_enrollments`, `quizzes`, questions/options, attempts/answers.
- Ambassador and participation: komitmen, kompetensi/asesmen, profil/level/kredensial, misi/submission, kampanye/participants.
- Safeguarding: `bullying_reports`, evidence, assignment, actions, referrals, support sessions, safety assessments.
- Consent/privacy: riwayat persetujuan, verifikasi relasi wali, izin akses identitas pelapor yang terpisah.
- Operations: surveys, notifications, audit logs, prompt templates, AI generations/conversations/messages/escalations.

## Batas keamanan data

Default deny diterapkan pada route privat dengan permission. Scope data tambahan harus diterapkan di query: teacher dibatasi kelas tanggung jawab, counselor kasus dengan assignment aktif, officer institusi dan assignment/antrean yang diizinkan, parent relasi wali dan consent, admin institusi, platform admin global. Payload laporan dienkripsi; pelapor anonim disimpan tanpa ID pelapor. Identitas mode rahasia/diketahui hanya diambil untuk Officer dengan `reporter.identity.view`; counselor tidak menerima nama/ID reporter melalui join atau response. Gambar anonim di-encode ulang untuk membersihkan metadata. PDF/video anonim ditolak hingga sanitizer tersedia. Isi visual gambar masih mungkin mengenali seseorang.

## Transaksi dan audit

Operasi kuis, assignment, consent, dan laporan memakai transaksi. Pembukaan detail, identitas, unduhan bukti, dan upaya akses yang ditolak dicatat pada `data_access_logs`. Endpoint aplikasi tidak menyediakan update/delete log; akses log terbatas pada permission monitoring keamanan.

## Batasan saat ini

Skema historis tetap menjadi sumber aktif dan migration tambahan tidak membuat ulang tabel. AI Care memakai kontrak provider dan konfigurasi environment, tetapi provider default nonaktif; UI tidak menyimulasikan jawaban. Malware scanning file belum tersedia. Backup otomatis belum dikonfigurasi. Beberapa area administrasi masih memerlukan alur UI operasional tambahan.
