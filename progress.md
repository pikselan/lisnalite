# Progress pengerjaan

Pengerjaan mengikuti batch dan **berhenti menunggu persetujuan setelah tiap batch**.

## Batch 1 — Discovery, audit bahan & rancangan (selesai)

- Memeriksa repository kosong/minimal dan menetapkan aplikasi sebagai PHP native untuk satu instansi.
- Menganalisis dump SQL referensi: tabel inti pelanggan, jenis kegiatan, kegiatan, role/user; dump sumber berisi satu database; ada data historis pelanggan dengan kemungkinan ID pelanggan berulang.
- Mengidentifikasi dump MariaDB 11.7 menggunakan collation yang perlu dinormalkan agar bisa dipakai juga di MySQL 8.
- Menghitung perkiraan data dari INSERT dump: 1.782 baris `pelanggans`, 2.002 `data_kegiatans`, 10 `kegiatans` (validasi ulang diperlukan saat migrasi).
- Meninjau screenshot form mobile dan kolom pengukuran, dropdown, bagian pergantian, lookup pelanggan, GPS, dan slot dokumentasi foto.
- Memeriksa file CSV: ketiga contoh menggunakan delimiter `;`, meskipun target input kadang disebut comma-delimited; dokumentasi menetapkan importer mendukung keduanya.
- Menetapkan rancangan akses, urutan data default DESC, penyimpanan foto, proteksi duplikasi/import berulang, kebijakan restore staging, kontrak awal API, dan urutan batch dalam [`design.md`](design.md).
- Menambahkan logo instansi di `public/assets/logo.png`; memperbarui README.

### File yang diperbarui

- `README.md` — pengantar dan status proyek.
- `design.md` — rancangan sistem, audit sumber, keamanan, anti-redundansi, endpoint dan batch.
- `progress.md` — log pekerjaan ini.
- `public/assets/logo.png` — logo aplikasi yang diberikan.

### Pemeriksaan

Belum menjalankan aplikasi atau migrasi DB pada batch ini; belum ada data dump personal yang disalin ke repositori. Batch berikutnya adalah fondasi PHP native, konfigurasi dan schema migration.

### Menunggu persetujuan

Konfirmasi untuk melanjutkan **Batch 2 — Fondasi aplikasi**. Jika rancangan/keputusan pemetaan tabel atau import pelanggan perlu diubah, sampaikan sebelum batch berikutnya.
