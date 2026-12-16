# AMR dan Assesment Lisna

Aplikasi web PHP native untuk satu instansi dalam pencatatan kegiatan lapangan AMR/kelistrikan, pengelolaan pelanggan, laporan, dan API JSON untuk klien Android.

## Status proyek

Pengerjaan dilakukan per batch dan menunggu konfirmasi pengguna di antara batch. Lihat [`progress.md`](progress.md) untuk status, dan [`design.md`](design.md) untuk rancangan serta keputusan teknis.

## Prasyarat target

- PHP 7.3 atau lebih baru dengan PDO MySQL; ekstensi GD diperlukan untuk kompresi foto, ekstensi ZIP dapat digunakan untuk XLSX.
- MariaDB 10.11 atau MySQL 8; database tunggal untuk instansi ini.
- Fondasi login, konfigurasi, dan schema migration tersedia. Petunjuk setup ada di [`docs/setup.md`](docs/setup.md).

## Modul yang sudah tersedia

- Fondasi login satu instansi, empat role, migrasi database dan tema gelap/terang.
- Daftar, pencarian, tambah, detail, edit, dan soft-delete pelanggan sesuai hak akses.
- Import CSV pelanggan dengan preview, validasi, staging, checksum dan audit.

Petunjuk setup ada di [`docs/setup.md`](docs/setup.md); rancangan serta progres batch ada di [`design.md`](design.md) dan [`progress.md`](progress.md). Modul kegiatan, foto, XLSX dan API akan dikerjakan pada batch lanjutan.

## Referensi yang sudah dianalisis

Dump SQL, screenshot formulir mobile, contoh CSV pelanggan/kegiatan, dan logo menjadi sumber rancangan. Dump asli tidak disalin ke repositori karena memuat data operasional/personal. Logo aplikasi ada di `public/assets/logo.png`.
