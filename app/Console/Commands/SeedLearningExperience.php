<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedLearningExperience extends Command
{
    protected $signature = 'sahabat:seed-learning';
    protected $description = 'Mengisi materi dan kuis SAHABAT Learn yang ditinjau manusia secara idempoten.';

    private array $titles = [
        1 => 'Mengenali perundungan', 2 => 'Menghargai perbedaan', 3 => 'Menjadi teman yang mendukung',
        4 => 'Memilih langkah yang aman', 5 => 'Kebaikan di ruang digital', 6 => 'Mengajak lingkungan ikut peduli',
    ];

    private array $themes = [
        1 => ['Pengenalan', 'Perilaku berulang yang menyakiti dan ketimpangan kekuatan perlu diperhatikan. Konflik sesekali tidak otomatis berarti perundungan; orang dewasa tepercaya dapat membantu memahami situasi.', 'Jika kamu atau teman merasa tidak aman, ceritakan kepada orang dewasa tepercaya. Jangan memberi label atau menyimpulkan sendiri siapa yang bersalah.'],
        2 => ['Empati', 'Setiap orang memiliki pengalaman dan perasaan yang berbeda. Mendengarkan dengan sungguh-sungguh membantu teman merasa dihargai.', 'Tanyakan dukungan seperti apa yang ia inginkan. Hindari memaksa teman bercerita atau menjadikan pengalamannya bahan lelucon.'],
        3 => ['Pertemanan', 'Dukungan sederhana dapat mengurangi rasa sendirian: menyapa, mengajak bergabung, dan mendengarkan tanpa menghakimi.', 'Kamu tidak perlu menyelesaikan masalah sendirian. Ajak orang dewasa tepercaya membantu jika situasinya berulang atau terasa tidak aman.'],
        4 => ['Perlindungan', 'Keselamatan adalah prioritas. Upstander membantu dengan cara yang tidak menambah risiko dan menghubungkan teman kepada orang dewasa yang dapat menolong.', 'Jangan menghadapi seseorang sendirian, menyelidiki, atau menyebarkan cerita. Jika ada bahaya langsung, segera cari bantuan orang dewasa di dekatmu.'],
        5 => ['Warga digital', 'Pesan dan unggahan dapat menyebar luas. Menghormati privasi, tidak ikut meneruskan konten yang menyakiti, dan memakai kanal pelaporan adalah pilihan yang bertanggung jawab.', 'Jangan membalas atau menyebarkan tangkapan layar. Bila perlu, minta orang dewasa tepercaya membantu menyimpan informasi secara aman dan melapor melalui kanal resmi.'],
        6 => ['Aksi bersama', 'Budaya aman tumbuh dari kebiasaan positif yang dilakukan bersama. Kampanye perlu mengajak, bukan mempermalukan atau menuduh seseorang.', 'Pilih aksi sukarela yang aman, minta pendampingan guru/orang dewasa, dan jangan mengumpulkan identitas atau cerita pribadi untuk membuktikan kegiatan.'],
    ];

    private array $levelVoices = [
        1 => ['STORY', 'Cerita bergambar', 'Ayo belajar lewat cerita singkat dan percakapan bersama guru atau keluarga.'],
        2 => ['COMIC', 'Komik interaktif', 'Baca situasinya, pilih tindakan yang baik, lalu bicarakan jawabanmu dengan pendamping.'],
        3 => ['GAME', 'Simulasi pilihan', 'Cermati situasi, timbang pilihan yang aman, dan refleksikan alasanmu.'],
        4 => ['ARTICLE', 'Studi kasus', 'Analisis konteks dan dampak, lalu tentukan respons yang menjaga keselamatan serta privasi.'],
        5 => ['MODULE', 'Kasus dan refleksi', 'Tinjau situasi secara kritis dan susun respons berbasis perlindungan, etika, dan rujukan yang tepat.'],
    ];

    private array $banks = [
        1 => [
            ['Tindakan mengejek yang berulang dan membuat teman tertekan sebaiknya…', ['Dibiarkan saja', 'Diceritakan kepada orang dewasa tepercaya', 'Direkam lalu disebarkan', 'Dibalas dengan ejekan'], 1, 'Meminta bantuan orang dewasa adalah langkah aman.'],
            ['Saat belum yakin apa yang terjadi, kita sebaiknya…', ['Langsung menuduh seseorang', 'Menyebarkan cerita', 'Mendengarkan dan meminta bantuan orang dewasa', 'Memaksa teman bercerita'], 2, 'Kita tidak menyimpulkan sendiri; orang dewasa membantu memahami situasi.'],
            ['Perundungan biasanya melibatkan…', ['Perilaku menyakiti yang berulang dan ketimpangan kekuatan', 'Perbedaan pendapat satu kali', 'Permainan yang disepakati semua orang', 'Kesalahan kecil yang tidak disengaja'], 0, 'Pola berulang dan ketimpangan kekuatan perlu diperhatikan.'],
            ['Jika teman tampak sedih setelah diejek, tindakan baik adalah…', ['Ikut tertawa', 'Menyuruhnya diam', 'Memberi dukungan dan mencari bantuan', 'Mengunggah ceritanya'], 2, 'Dukung teman dan hubungkan kepada orang dewasa tepercaya.'],
        ],
        2 => [
            ['Teman bercerita bahwa ia merasa tersisih. Respons yang menghargai adalah…', ['Mendengarkan tanpa menghakimi', 'Langsung menyalahkannya', 'Mengalihkan cerita ke grup', 'Memaksanya memaafkan'], 0, 'Mendengarkan memberi ruang bagi teman untuk merasa dihargai.'],
            ['Teman memiliki kebiasaan atau latar belakang berbeda. Kita sebaiknya…', ['Menjadikannya bahan lelucon', 'Menghormati perbedaan dan mengenalnya dengan baik', 'Memintanya berubah agar diterima', 'Mengucilkannya'], 1, 'Perbedaan bukan alasan untuk merendahkan seseorang.'],
            ['Sebelum membantu teman, kita bisa bertanya…', ['“Kenapa kamu begitu?”', '“Mau aku dengarkan atau temani mencari bantuan?”', '“Siapa yang harus kita permalukan?”', '“Boleh aku ceritakan ke semua orang?”'], 1, 'Tanyakan dukungan yang ia inginkan tanpa mengambil alih ceritanya.'],
            ['Empati berarti…', ['Selalu setuju dengan semua orang', 'Mencoba memahami perasaan orang lain', 'Menyebarkan masalah teman', 'Menentukan siapa yang bersalah'], 1, 'Empati dimulai dengan mencoba memahami, bukan menghakimi.'],
        ],
        3 => [
            ['Ada teman yang belum diajak masuk kelompok. Kamu dapat…', ['Mengajaknya bergabung jika ia nyaman', 'Menertawakannya', 'Membuat kelompok lain menghindarinya', 'Mengambil foto diam-diam'], 0, 'Ajakan yang menghormati pilihan teman membantu membangun rasa diterima.'],
            ['Julukan yang membuat seseorang tidak nyaman sebaiknya…', ['Diulang agar lucu', 'Dihentikan dan diganti dengan sapaan yang ia sukai', 'Dikirim ke grup', 'Dipakai semua orang'], 1, 'Gunakan sapaan yang menghormati orang tersebut.'],
            ['Menghargai perbedaan terlihat dari…', ['Memberi kesempatan yang sama untuk berpartisipasi', 'Memilih teman yang sama saja', 'Mengejek cara bicara', 'Menyebarkan rumor'], 0, 'Memberi ruang yang setara membuat kelompok lebih inklusif.'],
            ['Jika teman meminta agar ceritanya tidak disebarkan, kita harus…', ['Menepati privasinya dan mencari bantuan bersama bila perlu', 'Mengirimkannya ke grup', 'Merekam percakapan', 'Menjadikan cerita itu lelucon'], 0, 'Jaga privasi sambil tetap menghubungkan teman ke bantuan aman.'],
        ],
        4 => [
            ['Kamu melihat teman terancam. Pilihan paling aman adalah…', ['Menghadapi orang itu sendirian', 'Segera mencari orang dewasa/petugas tepercaya', 'Mengajak teman membalas', 'Merekam dari dekat'], 1, 'Bahaya langsung perlu bantuan orang dewasa yang berwenang.'],
            ['Peran seorang upstander adalah…', ['Menyelidiki dan menentukan hukuman', 'Mendukung teman dan menghubungkannya ke bantuan', 'Menyebarkan bukti ke publik', 'Menghadapi pihak lain sendirian'], 1, 'Upstander memberi dukungan aman, bukan menjadi penyidik.'],
            ['Informasi tentang kejadian sebaiknya dibagikan…', ['Di media sosial', 'Hanya kepada orang dewasa/petugas yang perlu membantu', 'Ke semua teman', 'Dengan menyebut identitas di poster'], 1, 'Batasi informasi kepada pihak yang tepat untuk menjaga privasi.'],
            ['Jika belum yakin cara membantu, lakukan…', ['Mencari panduan dari guru/konselor tepercaya', 'Mengambil keputusan untuk semua orang', 'Mengancam pihak lain', 'Meminta korban menghadapi sendiri'], 0, 'Guru, konselor, atau petugas dapat menentukan langkah pendampingan yang sesuai.'],
        ],
        5 => [
            ['Kamu menerima unggahan yang mempermalukan teman. Sebaiknya…', ['Meneruskannya agar ramai', 'Tidak menyebarkan dan meminta bantuan orang dewasa', 'Menambahkan komentar ejekan', 'Mengunduh lalu mengunggah ulang'], 1, 'Jangan memperluas penyebaran konten yang menyakiti.'],
            ['Cara menjaga privasi di ruang digital adalah…', ['Meminta izin sebelum membagikan informasi orang lain', 'Mengunggah pesan pribadi', 'Menyebut nama di kolom komentar', 'Membagikan kata sandi'], 0, 'Minta izin dan jangan membagikan informasi pribadi.'],
            ['Jika menerima pesan digital yang mengancam, langkah aman adalah…', ['Membalas ancaman', 'Menghapus semua dan diam saja', 'Minta bantuan orang dewasa dan gunakan kanal lapor', 'Sebarkan ke publik'], 2, 'Minta bantuan dan gunakan kanal pelaporan, bukan membalas atau menyebarkan.'],
            ['Sebelum mengirim komentar, pikirkan apakah komentar itu…', ['Menghormati orang lain dan tidak membuka informasi pribadi', 'Membuat orang malu', 'Menyebarkan rumor', 'Mengajak orang menyerang'], 0, 'Komunikasi digital yang baik menjaga rasa hormat dan privasi.'],
        ],
        6 => [
            ['Kampanye kelas ramah yang baik seharusnya…', ['Mengajak semua orang melakukan aksi positif', 'Menyebut nama orang yang dituduh', 'Memaksa teman bercerita', 'Mengumpulkan foto korban'], 0, 'Kampanye berfokus pada tindakan positif, bukan mempermalukan seseorang.'],
            ['Saat membuat kegiatan kebaikan, seorang siswa perlu…', ['Menyelidiki kasus teman', 'Meminta pendampingan orang dewasa bila diperlukan', 'Menghadapi pihak lain', 'Merekam semua peserta'], 1, 'Pendampingan orang dewasa menjaga kegiatan tetap aman.'],
            ['Keberhasilan misi duta diukur dari…', ['Jumlah laporan yang dikumpulkan', 'Aksi positif yang dilakukan dengan aman dan dapat direfleksikan', 'Banyaknya orang yang dituduh', 'Unggahan yang paling viral'], 1, 'Misi mengukur kontribusi positif, bukan jumlah laporan atau tuduhan.'],
            ['Agar kegiatan inklusif, kita sebaiknya…', ['Mengajak secara sukarela dan menghargai pilihan teman', 'Memaksa semua orang ikut', 'Mengejek yang menolak', 'Memilih hanya teman dekat'], 0, 'Partisipasi sukarela dan menghormati pilihan membuat kegiatan lebih aman.'],
        ],
    ];

    public function handle(): int
    {
        $levels = DB::table('education_levels')->orderBy('education_level_id')->get();
        foreach ($levels as $level) {
            [$contentType, $format, $opening] = $this->levelVoices[(int) $level->education_level_id] ?? $this->levelVoices[3];
            foreach (DB::table('learning_modules')->where('education_level_id', $level->education_level_id)->where('status', 'ACTIVE')->orderBy('sequence_no')->get() as $module) {
                $sequence = min(6, max(1, (int) $module->sequence_no));
                DB::transaction(function () use ($level, $module, $sequence, $contentType, $format, $opening) {
                    $theme = $this->themes[$sequence];
                    $categoryName = $theme[0];
                    $categoryId = DB::table('learning_categories')->where('category_name', $categoryName)->value('category_id');
                    if (!$categoryId) $categoryId = DB::table('learning_categories')->insertGetId(['category_name' => $categoryName, 'description' => 'Materi SAHABAT Learn: ' . $categoryName . '.']);

                    $descriptions = [
                        1 => 'Kenali perilaku menyakiti yang berulang dan ketahui siapa yang dapat membantu.',
                        2 => 'Latih empati, mendengarkan, dan menghormati pengalaman yang berbeda.',
                        3 => 'Pelajari dukungan sederhana yang membuat teman merasa diterima.',
                        4 => 'Pilih tindakan yang menjaga keselamatan dan menghubungkan teman ke bantuan.',
                        5 => 'Bangun kebiasaan digital yang menghargai privasi dan tidak memperluas luka.',
                        6 => 'Rancang aksi sukarela yang mengajak lingkungan menjadi lebih ramah.',
                    ];
                    DB::table('learning_modules')->where('module_id', $module->module_id)->update(['module_description' => $descriptions[$sequence]]);
                    if (!DB::table('module_contents')->where('module_id', $module->module_id)->exists()) {
                        $contentId = DB::table('learning_contents')->insertGetId([
                            'category_id' => $categoryId, 'education_level_id' => $level->education_level_id,
                            'title' => $module->module_title . ' · ' . $format, 'content_type' => $contentType,
                            'content_body' => $this->lessonBody((int) $level->education_level_id, $sequence, $opening),
                            'difficulty' => (int) $level->education_level_id <= 2 ? 'BASIC' : ((int) $level->education_level_id <= 4 ? 'INTERMEDIATE' : 'ADVANCED'),
                            'status' => 'PUBLISHED', 'published_at' => now(), 'created_at' => now(),
                        ]);
                        DB::table('module_contents')->insert(['module_id' => $module->module_id, 'content_id' => $contentId, 'sequence_no' => 1]);
                    }
                    $quiz = DB::table('quizzes')->where('module_id', $module->module_id)->where('status', 'ACTIVE')->first();
                    if (!$quiz) {
                        $quizId = DB::table('quizzes')->insertGetId(['module_id' => $module->module_id, 'quiz_title' => 'Cek pemahaman · ' . $module->module_title, 'passing_score' => 75, 'status' => 'ACTIVE']);
                        foreach ($this->banks[$sequence] as $index => [$question, $options, $correct, $feedback]) {
                            $questionId = DB::table('quiz_questions')->insertGetId(['quiz_id' => $quizId, 'question_text' => $question, 'question_type' => 'SINGLE_CHOICE', 'points' => 25, 'sequence_no' => $index + 1]);
                            foreach ($options as $optionIndex => $optionText) DB::table('quiz_options')->insert(['question_id' => $questionId, 'option_text' => $optionText, 'is_correct' => $optionIndex === $correct ? 1 : 0, 'feedback' => $optionIndex === $correct ? $feedback : 'Coba lihat kembali prinsip pada materi, terutama keselamatan dan privasi.']);
                        }
                    }
                });
            }
        }
        $this->info('Materi dan kuis kurikulum SAHABAT Learn berhasil disiapkan secara idempoten.');
        return self::SUCCESS;
    }

    private function lessonBody(int $levelId, int $sequence, string $opening): string
    {
        $examples = [
            1 => [
                'Dina melihat balok mainannya beberapa kali disembunyikan dan ia selalu dilarang ikut bermain. Ia merasa takut dan sedih. Ia bercerita kepada guru, lalu guru membantu semua anak merasa aman.',
                'Pada komik ini, ejekan yang sama terjadi berulang kali dan seorang anak kesulitan menghentikannya. Bicarakan dengan guru; jangan memberi cap atau menyebarkan cerita.',
                'Simulasi: sebuah grup terus mengejek seorang siswa dan ia sulit menghentikannya. Perhatikan pola, dampak, serta ketimpangan posisi sebelum meminta petugas dewasa meninjau.',
                'Studi kasus: komentar merendahkan berulang terjadi dalam kelompok dengan relasi kuasa yang tidak seimbang. Catat konteks secara aman dan gunakan kanal pendampingan, bukan penghakiman publik.',
                'Refleksi: bedakan konflik satu kali, candaan yang disepakati, dan pola menyakiti berulang dengan ketimpangan kuasa. Klasifikasi awal bukan pembuktian; verifikasi ada pada petugas.',
            ],
            2 => ['Rani tidak suka dipanggil dengan julukan tertentu. Temannya berhenti saat Rani meminta dan memilih nama yang ia sukai.', 'Tokoh komik mendengar teman menyampaikan bahwa lelucon itu menyakitkan. Ia berhenti, meminta maaf, dan bertanya sapaan yang nyaman.', 'Sebuah candaan dianggap lucu oleh satu pihak tetapi melukai pihak lain. Empati dimulai dengan mendengar dampaknya dan menghormati batas.', 'Dalam tim, anggota memiliki latar belakang berbeda. Cara berkomunikasi yang inklusif memberi ruang setara dan menerima umpan balik.', 'Refleksi etika: niat bercanda tidak menghapus dampak. Dengarkan pihak terdampak dan hormati batas tanpa memaksanya berdamai.'],
            3 => ['Bima melihat teman duduk sendiri. Ia menyapa dan menawarkan bermain bersama, lalu menerima jika temannya ingin waktu sendiri.', 'Panel komik menunjukkan seorang anak mengajak teman baru bergabung tanpa memaksa. Dukungan kecil dapat membuat teman merasa diterima.', 'Dalam simulasi kelompok, teman tampak tersisih. Pilih cara mengajak yang memberi ruang dan tanyakan dukungan apa yang ia inginkan.', 'Studi kasus kelas: partisipasi dibatasi oleh kebiasaan kelompok. Rancang dukungan yang tidak memberi label dan libatkan pendamping.', 'Refleksi: dukungan sejawat dapat membantu, tetapi jangan menjadi pengganti layanan profesional ketika ada risiko atau kebutuhan pendampingan.'],
            4 => ['Saat melihat teman ketakutan, segera panggil guru. Kamu tidak perlu menghadapi orang lain sendirian.', 'Tokoh komik menemani temannya menuju guru dan merahasiakan cerita dari teman lain.', 'Simulasi: situasi terasa tidak aman. Pilih menjauh ke tempat aman, hubungi orang dewasa, lalu biarkan petugas menentukan tindak lanjut.', 'Studi kasus: risiko langsung memerlukan respons perlindungan institusi, dokumentasi terbatas, dan penanggung jawab yang jelas.', 'Rencana aman: prioritaskan jarak aman, rujukan kepada petugas yang berwenang, batas berbagi informasi, serta tindak lanjut terdokumentasi.'],
            5 => ['Jika menerima pesan yang membuat teman sedih, jangan kirim lagi. Ajak orang dewasa membantu.', 'Komik: seorang anak melihat gambar temannya dibagikan tanpa izin. Ia tidak meneruskan dan memberi tahu guru.', 'Simulasi grup percakapan: hentikan penyebaran, jangan membalas, dan minta pendamping membantu melapor melalui kanal yang tepat.', 'Studi kasus: konten digital menyebar lintas grup. Batasi salinan, lindungi identitas, dan minta petugas menilai opsi pelaporan.', 'Refleksi digital: pertimbangkan jejak data, persetujuan, penyimpanan bukti secara terbatas, dan kanal resmi sebelum bertindak.'],
            6 => ['Ajak teman menyusun aturan bermain yang membuat semua merasa nyaman. Guru dapat mendampingi.', 'Komik: kelas membuat poster tentang kata-kata baik tanpa menyebut atau mempermalukan siapa pun.', 'Tantangan: rancang kegiatan sukarela yang mengajak teman saling menghargai. Minta guru meninjau rencana sebelum dijalankan.', 'Proyek mini: buat kampanye kelas ramah dengan tujuan, peran pendamping, cara partisipasi sukarela, dan refleksi dampak.', 'Proyek: susun kampanye berbasis kebutuhan komunitas, persetujuan, aksesibilitas, risiko, serta indikator hasil selain jumlah laporan.'],
        ];
        $example = $examples[$sequence][$levelId - 1] ?? $examples[$sequence][2];
        [$label, $principle, $action] = $this->themes[$sequence];
        return "{$opening}\n\n{$label}\n{$principle}\n\n{$this->levelVoices[$levelId][1]}\n{$example}\n\nLangkah yang dapat kamu coba\n{$action}\n\nRefleksi\nApa satu hal yang akan kamu lakukan agar teman merasa dihargai dan tetap aman? Kamu boleh menjawab dalam pikiran atau mendiskusikannya dengan guru/pendamping. Tidak perlu menuliskan nama atau pengalaman pribadi.\n\nIngat\nDuta bukan penyelidik atau penegak disiplin. Jika ada bahaya langsung, segera cari orang dewasa tepercaya di dekatmu.";
    }
}
