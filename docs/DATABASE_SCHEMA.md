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

Tambahan: `case_safety_assessments` menyimpan asesmen keselamatan konselor; `data_access_logs` mencatat akses detail laporan dan unduhan bukti. `migrations` dikelola Laravel.

## Perbedaan dan keputusan migrasi

Tabel rekomendasi `case_status_histories` dan `consent_records` belum tersedia. Untuk saat ini riwayat tindakan/status dicatat sebagai `case_actions`, aktivitas administratif dicatat sebagai `audit_logs`, dan status consent berada pada `users`. Migrasi pemisahan harus menjaga relasi serta data lama dan belum dilakukan.

Jalankan `php artisan migrate:status` untuk status migrasi. Sebelum menerapkan migrasi baru ke data penting, buat backup database. Jangan menggunakan `migrate:fresh` atau `migrate:refresh` pada database ini.

