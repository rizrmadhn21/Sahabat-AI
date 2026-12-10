# Skema Database

Database aktif `sahabat_ai_db` berisi seluruh tabel domain inti rancangan (49 tabel) saat audit 10 Desember 2026. Pemeriksaan dilakukan read-only dengan `SHOW TABLES`; tidak ada data yang diubah.

| Domain | Tabel |
| --- | --- |
| Core & pengguna | institutions, education_levels, classes, users, roles, permissions, role_permissions, user_roles, guardian_links |
| LMS | learning_categories, learning_contents, learning_modules, module_contents, learning_enrollments, quizzes, quiz_questions, quiz_options, quiz_attempts, quiz_answers |
| Generative AI | prompt_templates, ai_generations, content_reviews |
| Ambassador | ambassador_commitments, ambassador_competencies, competency_assessments, ambassador_levels, ambassador_profiles, ambassador_level_history, digital_credentials |
| Misi & kampanye | missions, mission_submissions, campaigns, campaign_participants |
| Reporting & kasus | report_categories, bullying_reports, report_evidence, case_assignments, case_actions, referrals, support_sessions |
| AI Care | ai_conversations, ai_messages, ai_escalations |
| Evaluasi | surveys, survey_questions, survey_responses, survey_answers |
| Notifikasi & audit | notifications, audit_logs |

Tambahan: `case_safety_assessments` menyimpan asesmen keselamatan konselor; `data_access_logs` mencatat pembukaan detail, identitas pelapor, unduhan bukti, serta penolakan akses; `consent_records` menyimpan riwayat consent append-only. `migrations` dikelola Laravel.

## Perbedaan dan keputusan migrasi

Riwayat tindakan/status tetap berada di `case_actions`. Status consent ringkas pada `users` dipertahankan untuk kompatibilitas; record baru mencatat subjek, pencatat, jenis, tujuan, versi kebijakan, status, dasar pemrosesan, sumber, waktu, dan penarikan. Consent wali terhubung ke `guardian_links` yang sudah diverifikasi. Foreign key mencegah penghapusan subjek consent yang menghilangkan jejaknya.

`data_access_logs` mempunyai `role_code` dan `outcome` selain user, institusi, resource, action, waktu, tujuan aman, IP, dan user agent. Log tidak boleh memuat isi laporan, catatan konseling, password, atau token. Aplikasi hanya menyediakan operasi insert untuk log akses.

Database aktif diverifikasi berisi 49 tabel inti, 3 tabel tambahan (`case_safety_assessments`, `data_access_logs`, `consent_records`), serta tabel `migrations` (53 tabel total). Jalankan `php artisan migrate:status` untuk status migrasi. Jangan menggunakan `migrate:fresh` atau `migrate:refresh` pada database ini.

