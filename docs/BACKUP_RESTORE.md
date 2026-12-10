# Backup dan pemulihan SAHABAT AI

Prosedur ini adalah panduan operator. Repository ini **belum mengonfigurasi backup otomatis**; jadwal, enkripsi, retensi, dan lokasi salinan harus disediakan oleh server/infrastruktur.

## Sebelum backup

1. Pastikan tujuan backup berada di media privat dengan akses operator terbatas.
2. Jangan menaruh hasil backup di `public/`, folder yang disajikan web, atau repository.
3. Simpan kata sandi database dan kunci enkripsi backup melalui password manager/secret manager, bukan di command yang disimpan atau source code.
4. Uji kredensial dan ruang disk. Catat waktu, operator, lingkungan, nama artefak, dan hasil verifikasi tanpa mencatat isi laporan.

## Backup database MySQL

Jalankan dari terminal operator yang memiliki `mysqldump`. Berikan password melalui prompt/secret manager, bukan argumen command yang tersimpan.

```powershell
mysqldump --single-transaction --routines --triggers --hex-blob --default-character-set=utf8mb4 -u <user> -p sahabat_ai_db > <secure-path>\sahabat-ai-YYYYMMDD-HHmm.sql
```

Enkripsi artefak segera memakai mekanisme organisasi (misalnya age/KMS/volume terenkripsi), verifikasi bahwa file bukan kosong, kemudian hitung checksum dan simpan terpisah. Database memuat laporan sensitif dan identitas; terapkan retensi serta akses minimum.

## Backup file privat

Sertakan `storage/app/private` karena bukti laporan disimpan di sana. Arsipkan secara konsisten, enkripsi, batasi akses, dan jangan pindahkan ke `public/storage`. Backup database dan file storage sebaiknya diberi snapshot/waktu yang sama agar relasi bukti tetap utuh.

## Retensi dan pencatatan

Pemilik layanan harus menetapkan retensi sesuai kebijakan institusi dan aturan yang berlaku. Hapus artefak yang kedaluwarsa melalui prosedur aman. Catat pembuatan, verifikasi, pemindahan, penghapusan, serta hasil restore pada log operator yang append-only dan tidak memuat data kasus.

## Pemulihan

1. Siapkan host terisolasi dan database kosong bernama khusus pemulihan; jangan uji restore ke database aktif.
2. Verifikasi checksum dan identitas operator, lalu dekripsi backup ke direktori privat sementara dengan akses terbatas.
3. Buat database dengan charset/collation yang sesuai, lalu import dump. Pulihkan `storage/app/private` ke lokasi privat yang sama.
4. Pulihkan `APP_KEY` asli dari secret manager. Tanpa key yang sama, payload laporan terenkripsi tidak dapat dibaca.
5. Jalankan `php artisan migrate:status`, pemeriksaan jumlah tabel, login akun uji, pembacaan record sintetis, dan pemeriksaan keberadaan bukti pada lingkungan pemulihan.
6. Pastikan web server tidak mengekspos file privat. Hapus berkas sementara dengan aman setelah verifikasi.
7. Catat durasi, versi aplikasi, hasil pemeriksaan, dan masalah yang ditemukan. Jadwalkan latihan restore berkala.

Backup dinyatakan terverifikasi hanya setelah restore uji berhasil. Belum ada hasil restore uji yang diklaim untuk deployment ini.
