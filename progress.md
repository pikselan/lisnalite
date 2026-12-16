# Progress pengerjaan

Pengerjaan dibagi menjadi enam batch. Di akhir setiap batch, pekerjaan berhenti dan batch berikutnya baru dilanjutkan setelah konfirmasi pengguna. Status berlaku pada `arena/789f04a7-lisnalite`.

## Daftar batch dan keterangan

| Batch | Nama | Ruang lingkup / hasil yang ditargetkan | Status |
|---|---|---|---|
| 1 | Discovery & rancangan | Audit SQL, screenshot, CSV dan logo; putuskan arsitektur satu instansi, skema awal, hak akses, API, strategi foto, risiko import/restore; dokumentasikan rancangan dan urutan kerja. | Selesai |
| 2 | Fondasi aplikasi | Struktur PHP native tanpa framework; konfigurasi environment; PDO; satu database dan migrasi portable; seed role/master; pembuatan akun awal aman; login/logout, session+CSRF, otorisasi dasar; layout responsif dengan tema gelap/terang; petunjuk setup. | Selesai |
| 3 | Pelanggan & impor | Daftar/detail/tambah/edit pelanggan sesuai hak akses; pencarian ID Pel yang memilih baris paling baru meski ID berulang; import CSV semicolon/comma dengan deteksi delimiter, pemetaan kolom, preview, validasi, staging/audit dan pencegahan upload/import berulang; sort created date DESC. | Selesai |
| 4 | Kegiatan, form & media | Form web menurut screenshot, jenis AMR/Assesment, lookup pelanggan, pilihan kondisional dan validasi numerik, koordinat, foto multi-slot; simpan/edit/detail/list kegiatan; kompres foto sisi max 1024px, JPEG quality 30%, metadata dihapus; path/nama relatif kompatibel. | Belum dimulai |
| 5 | Laporan, XLSX & API Android | Ekspor pelanggan penuh dan kegiatan rentang tanggal sebagai XLSX asli; API `/api/v1` JSON, autentikasi token, sinkron pelanggan, CRUD kegiatan, upload foto, validasi/status code, idempotency dan dokumentasi endpoint. | Belum dimulai |
| 6 | Pengujian & operasional | Uji PHP 7.3, MariaDB 10.11/MySQL 8, seluruh role, keamanan, alur data, impor/redundansi, foto, XLSX dan API; rapikan panduan deployment, backup, pemulihan staging serta rilis. | Belum dimulai |

## Batch 1 — Discovery, audit bahan & rancangan (selesai)

- Menganalisis dump SQL referensi satu database: tabel inti `pelanggans`, `kegiatans`, `data_kegiatans`, user/role, serta tabel legacy lainnya.
- Menghitung perkiraan isi dari INSERT: 1.782 pelanggan, 2.002 kegiatan, 10 jenis kegiatan. Angka perlu divalidasi pada migrasi data sebenarnya.
- Mengidentifikasi dump MariaDB 11.7 memakai collation yang perlu dinormalkan untuk MySQL 8.
- Meninjau UI mobile: cek pelanggan, jenis kegiatan, lokasi, field pergantian, kondisi/pengukuran, informasi tambahan dan slot foto.
- Menemukan bahwa tiga CSV contoh dipisah `;`, bukan koma; rancangan importer mendukung delimiter `;` dan `,`.
- Menetapkan satu database, empat role, sort DESC, lookup pelanggan latest-wins tanpa menghapus histori, serta strategi staging/checksum/idempotency untuk mencegah redundansi.
- Menambahkan logo ke `public/assets/logo.png`.

## Batch 2 — Fondasi aplikasi (selesai)

- Menambahkan struktur PHP native: `app/`, `includes/`, `public/`, `bin/`, `database/`, `storage/`, `docs/`; tanpa framework dan dependency Composer.
- Menambahkan konfigurasi berbasis environment (`config.php`, `.env.example`) dan PDO dengan exception mode, native prepared statement, serta `utf8mb4`.
- Menambahkan skrip pembuatan satu database `amr_assessment_lisna` dan migration SQL portable untuk role, akun, pelanggan (ID Pel tidak unik), jenis kegiatan berkategori AMR/ASSESSMENT, kegiatan, foto, import batch, token API, audit log, login attempts dan migration ledger.
- Role dan jenis kegiatan dasar di-seed secara idempotent; tidak ada password default dan data dump/credential tidak disalin.
- Menambahkan CLI migration dan CLI bootstrap akun dengan password hash serta prompt terminal (minimal 12 karakter).
- Menambahkan login/logout, session strict mode, session ID rotation, CSRF, prepared query, escaping output, pembatasan login berbasis hitungan 15 menit, dan helper policy/capability empat role.
- Menambahkan dashboard awal dan layout mobile/responsif dengan toggle dark/light yang preferensinya tersimpan di browser.
- Menulis petunjuk instalasi dan run lokal di `docs/setup.md`; memperbarui README dan rancangan agar mencerminkan schema implementasi aktual.

### File utama yang ditambahkan/diubah pada Batch 2

- `config.php`, `.env.example`, `.gitignore`
- `app/bootstrap.php`, `app/database.php`, `app/security.php`, `app/auth.php`
- `database/create_database.sql`, `database/migrations/001_initial_schema.sql`
- `bin/migrate.php`, `bin/create-user.php`
- `public/index.php`, `public/router.php`, `public/assets/app.css`, `public/assets/app.js`
- `includes/` template layout, login, dashboard, 404
- `docs/setup.md`, `README.md`, `design.md`, `progress.md`

## Batch 3 — Pelanggan & impor (selesai)

- Menambahkan halaman daftar pelanggan dengan pencarian ID Pel/nama/nomor meter, pagination, penanda jumlah versi untuk ID Pel berulang, dan pengurutan `created_at DESC, id DESC`.
- Menambahkan tambah, detail, edit, serta soft-delete pelanggan. Hak akses ditegakkan di route: staff dapat tambah/edit, admin dan superadmin dapat tambah/edit/hapus; petugas tidak dapat mengelola pelanggan.
- Menambahkan field mapping `ID PELANGGAN`, `NAME`, `ADDRESS`, tarif/daya, meter, modem, GSM, berkas, box dan map; alias header CSV legacy bahasa Indonesia juga didukung.
- Import CSV dipisah tahap validasi/preview dan apply. Mendukung comma/semicolon, UTF-8/BOM, menolak file >20 MB, serta menampilkan rekap baris valid/bermasalah, perkiraan insert/update dan sampel error.
- CSV diproses per baris ke tabel staging; file identik dikenali dengan SHA-256 dan unique key DB. Baris kosong dilewati; ID Pel ganda dalam file ditandai, semua baris yang konflik dilewati. ID berulang yang sudah ada di database tetap disimpan; hanya record aktif terbarunya yang diperbarui.
- Apply berjalan dalam transaksi, menggunakan file sebagai snapshot terbaru setelah konfirmasi, memperbarui versi pelanggan terbaru atau menambah pelanggan baru, tidak menghapus data, mencatat hasil dan audit; baris tanpa perubahan dilaporkan sebagai tidak berubah.
- ID Pel disimpan sebagai teks; notasi ilmiah dengan presisi di bawah 12 digit ditolak karena angka yang sudah dibulatkan Excel tidak dapat dipulihkan dengan aman.
- Header pelanggan pada contoh diinspeksi; contoh import memiliki sembilan baris data berisi dan banyak baris kosong, yang importer lewatkan.

### File utama Batch 3

- `app/customers.php`, `app/customer_actions.php`, `app/customer_import.php`
- `database/migrations/002_import_staging.sql`
- `public/index.php`, `public/assets/app.css`, `includes/customer-*.php`, `includes/customers-index.php`
- `design.md`, `progress.md`

### Pemeriksaan dan batasan Batch 3

- `git diff --check` lulus; semua berkas PHP diperiksa parser dengan target sintaks PHP 7.3, JavaScript lulus `node --check`, dan file migrasi diperiksa pemisahan statement SQL.
- Runtime PHP, PDO MySQL, dan server database tidak tersedia di sandbox; migrasi, transaksi import, query, dan browser flow belum dijalankan terhadap MariaDB/MySQL. Ikuti `docs/setup.md` pada lingkungan runtime.
- Ekspor XLSX dan API belum ada; keduanya tetap pada Batch 5. Form kegiatan/foto ada di Batch 4.

### Status

Batch 3 selesai dan sudah didorong ke branch aktif. Berhenti menunggu persetujuan pengguna sebelum memulai **Batch 4 — Kegiatan, form & media**.
