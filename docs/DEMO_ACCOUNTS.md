# Akun Demo

Seeder tersedia pada `Database\\Seeders\\DemoAccountsSeeder`. Ia hanya berjalan pada `APP_ENV=local` atau `testing` dan memerlukan `SAHABAT_DEMO_SEED=true`. Seeder idempoten untuk akun dasarnya, mengisi password dengan Laravel Hash, dan membuat data sintetis untuk institusi/kelas, relasi wali-anak, pembelajaran, misi, kampanye, serta laporan anonim simulasi dengan penugasan Officer. Data ini tidak mewakili siswa atau kejadian nyata.

Jalankan hanya pada database development/test yang terisolasi, setelah schema yang sesuai tersedia:

```powershell
$env:SAHABAT_DEMO_SEED = 'true'
php artisan db:seed --class='Database\\Seeders\\DemoAccountsSeeder'
Remove-Item Env:SAHABAT_DEMO_SEED
```

Semua akun memakai password lokal sementara `SahabatDemo!2026`:

| Role | Username |
|---|---|
| Student | `demo.student` |
| Teacher | `demo.teacher` |
| Counselor | `demo.counselor` |
| Officer | `demo.officer` |
| Parent | `demo.parent` |
| Admin institusi | `demo.admin` |
| Platform Admin | `demo.platform` |

Ganti password setelah demonstrasi dan jangan mengaktifkan seeder/akun ini di production. Seeder memilih konten LMS/misi/kampanye yang sudah tersedia; ia tidak membuat seluruh konten bila database belum memiliki katalog tersebut. Penugasan demo menempatkan laporan simulasi pada Officer; uji Counselor memerlukan assignment sintetis terpisah.
