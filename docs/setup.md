# Menjalankan aplikasi (fondasi Batch 2)

## Kebutuhan

- PHP 7.3+ dengan ekstensi `pdo_mysql`; untuk pengembangan sebaiknya juga `posix` agar prompt password CLI tidak menampilkan input.
- MariaDB 10.11 atau MySQL 8.
- Tidak memakai framework atau dependency Composer.

## Setup database

1. Buat database tunggal khusus instansi dengan collation portable:
   ```sh
   mysql -u root -p < database/create_database.sql
   ```
   File contoh juga memberi komentar GRANT. Buat user database dengan hak minimum yang diperlukan sesuai kebijakan administrator.
2. Atur environment `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS`. Cara praktis saat lokal: ekspor variabel di shell sebelum menjalankan PHP. `.env.example` hanya dokumentasi; file itu tidak otomatis dimuat dan tidak berisi password nyata.
3. Atur `APP_KEY` ke nilai acak panjang dan `APP_ENV=production`, `APP_DEBUG=0` di server produksi. Pastikan `APP_URL` memakai HTTPS.
4. Jalankan schema:
   ```sh
   php bin/migrate.php
   ```
   Migrasi menyimpan versi di `schema_migrations` dan role/type awal di database yang dipilih. Pastikan DB target benar sebelum menjalankan.
5. Buat akun pertama melalui prompt CLI (password tidak ditampilkan pada terminal TTY):
   ```sh
   php bin/create-user.php --name='Administrator Utama' --email=admin@instansi.go.id --role=superadmin
   ```
   Password minimal 12 karakter. Tidak ada akun/password awal bawaan.
6. Jalankan server pengembangan dari akar repository:
   ```sh
   php -S 0.0.0.0:8000 -t public public/router.php
   ```
   Buka `http://localhost:8000/login`. Server bawaan PHP hanya untuk pengembangan; gunakan web server production dengan document root diarahkan ke folder `public/`.

## Penyimpanan dan keamanan

- File konfigurasi rahasia berasal dari environment; jangan commit `.env` atau menaruh backup database dalam `public/`.
- Pastikan storage upload berada di luar document root sebelum modul upload diaktifkan. `storage/` adalah lokasi placeholder yang tidak disajikan oleh router.
- Import CSV menerima hingga 20 MB / 50.000 baris data; set `upload_max_filesize=20M` dan `post_max_size=24M` (atau lebih sesuai kebijakan server).
- Gunakan HTTPS, backup database dan media, dan uji restore pada database staging.
- Migrasi membuat tabel inti dan staging import, tetapi tidak otomatis memuat data pelanggan dari dump. Modul pelanggan dan import CSV tersedia setelah Batch 3; kegiatan, pemrosesan foto, XLSX, dan API masih dikerjakan pada batch berikutnya.

## Verifikasi setup

- Jalankan pengujian unit ringan untuk pemetaan/header/ID CSV: `php tests/customers_test.php`.
- `php bin/migrate.php` menampilkan `applied 001_initial_schema.sql` dan `applied 002_import_staging.sql` pada penggunaan pertama, lalu `skip ...` pada penggunaan berikutnya.
- `php bin/create-user.php ...` membuat user dan relasi role; pembuatan akun kedua dengan email yang sama akan ditolak.
- Login dengan akun bootstrap membuka dashboard. Logout menggunakan POST dengan token CSRF.
- Tema gelap/terang dipilih melalui tombol di header dan disimpan di browser.
