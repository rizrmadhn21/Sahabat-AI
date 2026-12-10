# Proses Bisnis SAHABAT AI

## Pembelajaran dan duta

Peserta membuka modul sesuai jenjang/institusi, mempelajari konten, memulai enrollment, mengerjakan seluruh soal, dan memperoleh hasil. Kelulusan kuis wajib menentukan completion; penyelesaian modul dan kompetensi dapat memperbarui level duta serta kredensial sesuai kriteria. Poin bukan satu-satunya ukuran karakter.

## Misi dan kampanye

Peserta membaca katalog misi, mengirim refleksi, lalu guru/admin berizin meninjau dan memberi status/catatan. Kampanye yang aktif dapat diikuti dan partisipasi disimpan per pengguna.

## Pelaporan aman

Pengguna berizin memilih kategori, peran pelapor, kronologi, tanggal/lokasi opsional, indikasi keselamatan, serta mode anonim, rahasia, atau identitas diketahui. Bukti tidak diwajibkan; jika ada, JPG/PNG/WebP/PDF/MP4 sampai 10 MB disimpan pada disk privat. Payload narasi dan metadata insiden dienkripsi dengan `APP_KEY`; mode anonim tidak menyimpan user ID, IP aplikasi, user agent, atau nama file asli. Sistem mengembalikan nomor acak untuk pelacakan status. Endpoint pelacakan hanya menampilkan status dan waktu submit, bukan isi laporan.

## Penanganan kasus

Laporan masuk antrean institusi. Officer melakukan pemeriksaan dan penugasan, menambahkan tindakan serta pembaruan status, rujukan, pemantauan, dan alasan penyelesaian. Counselor hanya mengakses kasus assignment aktif untuk asesmen dan sesi dukungan rahasia. Perubahan penting disimpan sebagai tindakan/audit. Pembukaan detail laporan dan unduhan bukti dicatat pada `data_access_logs`; akses bukti dibatasi Officer.

## Persetujuan dan keselamatan

Akun Student yang dibuat admin institusi mulai berstatus pending sampai consent diberikan. Status consent sekarang berada di `users`; riwayat persetujuan terpisah belum diterapkan. Untuk keadaan darurat, pengguna perlu segera menghubungi orang dewasa tepercaya/layanan darurat setempat, bukan menunggu balasan aplikasi.

## AI Care

Integrasi percakapan AI ditunda atas arahan pengguna. Modul eskalasi internal yang tersedia tidak boleh dianggap sebagai chatbot aktif atau pengganti dukungan manusia.
