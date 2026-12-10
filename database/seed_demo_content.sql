-- Additive, repeatable seed for the empty SAHABAT AI content tables.
-- This script does not alter or delete existing accounts or case data.
START TRANSACTION;

INSERT INTO report_categories (category_code, category_name, description)
SELECT seed.category_code, seed.category_name, seed.description
FROM (
    SELECT 'VERBAL' AS category_code, 'Ucapan menyakitkan atau mengejek' AS category_name, 'Ejekan, hinaan, panggilan yang menyakiti, atau ancaman melalui ucapan.' AS description
    UNION ALL SELECT 'SOCIAL', 'Dikucilkan atau dipermalukan', 'Pengucilan yang berulang, penyebaran rumor, atau mempermalukan seseorang.'
    UNION ALL SELECT 'PHYSICAL', 'Ancaman atau kekerasan fisik', 'Tindakan atau ancaman yang mengganggu keselamatan fisik.'
    UNION ALL SELECT 'DIGITAL', 'Perundungan di ruang digital', 'Pesan, unggahan, atau tindakan berulang yang menyakiti melalui media digital.'
    UNION ALL SELECT 'UNSURE', 'Belum yakin, ingin bertanya', 'Kejadian yang perlu dibantu untuk dipahami lebih lanjut.'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM report_categories existing WHERE existing.category_code = seed.category_code);

INSERT INTO learning_modules (education_level_id, module_title, module_description, sequence_no, is_mandatory, status)
SELECT level.education_level_id, seed.module_title, seed.module_description, seed.sequence_no, 1, 'ACTIVE'
FROM education_levels level
CROSS JOIN (
    SELECT 1 AS sequence_no, 'Mengenali perundungan' AS module_title, 'Kenali perilaku yang menyakiti, dampaknya, dan kapan perlu meminta bantuan.' AS module_description
    UNION ALL SELECT 2, 'Menghargai perbedaan', 'Belajar memahami perasaan orang lain dan menghormati perbedaan.'
    UNION ALL SELECT 3, 'Menjadi teman yang mendukung', 'Cara sederhana menunjukkan bahwa teman tidak sendirian.'
    UNION ALL SELECT 4, 'Memilih langkah yang aman', 'Latihan memilih tindakan aman dan mencari bantuan orang dewasa tepercaya.'
    UNION ALL SELECT 5, 'Kebaikan di ruang digital', 'Berkomunikasi dengan aman dan peduli di ruang digital.'
    UNION ALL SELECT 6, 'Mengajak lingkungan ikut peduli', 'Rencanakan aksi sederhana untuk menciptakan ruang belajar yang ramah.'
) AS seed
WHERE NOT EXISTS (
    SELECT 1 FROM learning_modules existing
    WHERE existing.education_level_id = level.education_level_id AND existing.sequence_no = seed.sequence_no
);

INSERT INTO missions (education_level_id, mission_title, mission_description, mission_type, points_reward, status)
SELECT level.education_level_id,
       CASE WHEN seed.mission_no = 1 THEN 'Sapa dan ajak teman bergabung' ELSE 'Bagikan satu kata baik' END,
       CASE
         WHEN level.level_code = 'TK' AND seed.mission_no = 1 THEN 'Ajak teman bermain bersama dengan lembut dan tanyakan permainan yang ia suka.'
         WHEN level.level_code = 'TK' AND seed.mission_no = 2 THEN 'Ucapkan satu hal baik kepada teman atau guru yang mendampingimu.'
         WHEN level.level_code = 'SD' AND seed.mission_no = 1 THEN 'Ajak teman yang belum punya kelompok untuk bermain bersama saat istirahat.'
         WHEN level.level_code = 'SD' AND seed.mission_no = 2 THEN 'Tuliskan satu hal yang kamu hargai dari teman dan sampaikan dengan baik.'
         WHEN level.level_code = 'SMP' AND seed.mission_no = 1 THEN 'Sapa teman yang belum punya kelompok dan tanyakan apakah ia ingin bergabung.'
         WHEN level.level_code = 'SMP' AND seed.mission_no = 2 THEN 'Sampaikan apresiasi yang tulus kepada teman tanpa membagikan cerita pribadinya.'
         WHEN level.level_code = 'SMA_SMK' AND seed.mission_no = 1 THEN 'Buka ruang untuk teman yang belum terlibat agar dapat ikut dalam kegiatan kelas.'
         WHEN level.level_code = 'SMA_SMK' AND seed.mission_no = 2 THEN 'Bagikan pesan digital yang mendorong sikap saling menghargai.'
         WHEN seed.mission_no = 1 THEN 'Dukung ruang belajar yang inklusif dengan mengajak rekan ikut terlibat dalam kegiatan bersama.'
         ELSE 'Bagikan pesan yang mendorong lingkungan akademik yang aman dan saling menghargai.'
       END,
       'KINDNESS', 0, 'ACTIVE'
FROM education_levels level
CROSS JOIN (SELECT 1 AS mission_no UNION ALL SELECT 2) seed
WHERE NOT EXISTS (
    SELECT 1 FROM missions existing
    WHERE existing.education_level_id = level.education_level_id
      AND existing.mission_type = 'KINDNESS'
      AND existing.mission_title = CASE WHEN seed.mission_no = 1 THEN 'Sapa dan ajak teman bergabung' ELSE 'Bagikan satu kata baik' END
);

INSERT INTO ambassador_levels (level_code, level_name, minimum_score, description)
SELECT seed.level_code, seed.level_name, seed.minimum_score, seed.description
FROM (
    SELECT 'CANDIDATE' AS level_code, 'Calon Duta' AS level_name, 0.00 AS minimum_score, 'Mengikuti komitmen dan pembelajaran dasar.' AS description
    UNION ALL SELECT 'SAHABAT', 'Duta Sahabat', 60.00, 'Menyelesaikan pembelajaran dan evaluasi kompetensi.'
    UNION ALL SELECT 'PENGGERAK', 'Duta Penggerak', 80.00, 'Mengembangkan aksi sosial dengan pendampingan institusi.'
) seed
WHERE NOT EXISTS (SELECT 1 FROM ambassador_levels existing WHERE existing.level_code = seed.level_code);

INSERT INTO ambassador_competencies (competency_code, competency_name, description, weight_percent)
SELECT seed.competency_code, seed.competency_name, seed.description, seed.weight_percent
FROM (
    SELECT 'AWARENESS' AS competency_code, 'Memahami' AS competency_name, 'Mengenali bentuk perundungan dan memahami dampaknya.' AS description, 20.00 AS weight_percent
    UNION ALL SELECT 'EMPATHY', 'Menghargai', 'Memahami perasaan orang lain dan menghormati perbedaan.', 20.00
    UNION ALL SELECT 'PROTECTION', 'Melindungi', 'Menghubungkan teman kepada bantuan dengan cara yang aman.', 20.00
    UNION ALL SELECT 'PREVENTION', 'Mencegah', 'Mengenali situasi berisiko dan memilih tindakan aman.', 20.00
    UNION ALL SELECT 'INSPIRATION', 'Menginspirasi', 'Mengajak lingkungan membangun budaya saling menghargai.', 20.00
) seed
WHERE NOT EXISTS (SELECT 1 FROM ambassador_competencies existing WHERE existing.competency_code = seed.competency_code);

COMMIT;
