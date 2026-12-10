# Akun Demo

Belum tersedia seeder akun demo tujuh role yang terverifikasi, sehingga dokumen ini tidak mencantumkan username/password yang belum tentu dapat dipakai. Login menggunakan akun aktif yang sudah ada di tabel `users`, password melalui autentikasi Laravel (hash), dan relasi role di `user_roles`.

Untuk demonstrasi, siapkan akun fiktif hanya pada database development, berikan role melalui `user_roles`, dan hash password dengan `Hash::make()`. Akun Student harus berstatus aktif serta memenuhi status consent. Jangan memakai data atau password produksi. Setelah dibuat, catat kredensial lokal di file privat yang tidak dikomit.
