# Wong Los Store

Website katalog jual beli akun game berbasis PHP dan MySQL untuk XAMPP.

## Menjalankan di XAMPP

1. Salin folder proyek ke `C:\xampp\htdocs\projek_akhir`.
2. Nyalakan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Jika kredensial MySQL bukan default XAMPP, sesuaikan `DB_HOST`, `DB_USER`, dan `DB_PASS` di `config.php`.
4. Buka `http://localhost/projek_akhir/setup.php`, lalu buat username dan password admin (minimal 10 karakter).
5. Login lewat tombol **Admin**. Tambahkan akun, harga, deskripsi, nomor WhatsApp dengan kode negara (contoh `628123456789`), dan foto JPG/PNG/WebP (maks. 5 MB).

Database `gamevault` beserta tabelnya dibuat otomatis saat setup. Setelah admin pertama dibuat, setup terkunci. Pastikan ekstensi PDO MySQL, Fileinfo, dan izin tulis ke folder proyek aktif di PHP.

## Fitur

- Katalog publik dengan pencarian akun/game.
- Tombol WhatsApp untuk menghubungi penjual.
- Login admin dengan password hash dan token CSRF.
- Tombol untuk melihat atau menyembunyikan password pada formulir admin.
- Tambah/hapus listing beserta unggah dan penghapusan gambar.
- Validasi format dan ukuran gambar; skrip dinonaktifkan di folder unggahan.
