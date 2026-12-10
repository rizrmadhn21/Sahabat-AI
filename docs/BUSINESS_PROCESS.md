# Proses Bisnis SAHABAT AI

## Pembelajaran dan duta

Peserta membuka modul sesuai jenjang/institusi, mempelajari konten, memulai enrollment, mengerjakan seluruh soal, dan memperoleh hasil. Kelulusan kuis wajib menentukan completion; penyelesaian modul dan kompetensi dapat memperbarui level duta serta kredensial sesuai kriteria. Poin bukan satu-satunya ukuran karakter.

## Misi dan kampanye

Peserta membaca katalog misi, mengirim refleksi, lalu guru/admin berizin meninjau dan memberi status/catatan. Kampanye yang aktif dapat diikuti dan partisipasi disimpan per pengguna.

## Pelaporan aman

Pengguna berizin memilih kategori, peran pelapor, kronologi, tanggal/lokasi opsional, indikasi keselamatan, serta mode anonim, rahasia, atau identitas diketahui. Bukti opsional maksimal 10 MB divalidasi berdasarkan ekstensi dan MIME serta disimpan privat. Pada mode anonim hanya JPG/PNG/WebP yang diterima dan di-encode ulang; PDF/MP4 ditolak sampai sanitasi metadata aman tersedia. Hindari gambar yang menampilkan nama/wajah/lokasi yang dapat mengenali seseorang. Mode lain mendukung JPG/PNG/WebP/PDF/MP4. Payload narasi dienkripsi dengan `APP_KEY`. Mode anonim tidak menyimpan ID, nama file asli, IP aplikasi, atau user agent. Web server/proxy dapat memiliki access log jaringan sesuai konfigurasi infrastrukturnya. Tracking hanya menampilkan status dan waktu submit.

## Penanganan kasus

Laporan masuk antrean institusi. Officer melakukan pemeriksaan, penugasan, tindakan/status, rujukan, pemantauan, dan alasan penyelesaian. Counselor hanya mengakses assignment aktif untuk asesmen dan dukungan; response detail Counselor tidak memuat identitas pelapor. Identitas rahasia/diketahui hanya diambil bagi Officer dengan permission khusus. Admin dan Platform Admin tidak mendapat akses isi laporan rutin. Detail, identitas, unduh bukti, dan penolakan akses dicatat pada `data_access_logs`; bukti hanya dapat diunduh Officer.

## Persetujuan dan keselamatan

Akun Student mulai berstatus pending. Admin institusi memverifikasi relasi wali; wali terhubung dapat mencatat setuju/tolak/tarik. Consent disimpan append-only dan memperbarui status akun. Admin tidak dapat mengubah status consent lewat edit user. Aktivasi mensyaratkan relasi terverifikasi dan record consent GRANTED. Dasar pemrosesan lain perlu dinilai institusi secara sah dan terdokumentasi. Dalam keadaan darurat, pengguna harus segera menghubungi orang dewasa tepercaya/layanan darurat setempat.

Versi kebijakan consent berasal dari konfigurasi server (`SAHABAT_PRIVACY_POLICY_VERSION`), tidak diterima dari browser. Model tabel mendukung dasar non-consent, tetapi pencatatan operasional dasar tersebut belum memiliki UI/API khusus; institusi perlu mendokumentasikannya melalui proses yang disetujui sebelum mengandalkan fitur ini.

## AI Care

Integrasi percakapan AI ditunda atas arahan pengguna. Kontrak provider/config tersedia dengan provider default disabled. Halaman AI Care menolak input dan tidak menghasilkan jawaban hardcoded. Modul eskalasi yang ada bukan chatbot aktif atau pengganti dukungan manusia.
