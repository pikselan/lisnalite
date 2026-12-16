# Rancangan Sistem — AMR dan Assesment Lisna

**Status:** rancangan baseline (Batch 1) dengan fondasi PHP/schema Batch 2 sudah diimplementasikan. Pengerjaan dihentikan di akhir setiap batch sampai pengguna menyetujui kelanjutan.

## 1. Sasaran dan batasan

Aplikasi internal satu instansi bernama **AMR dan Assesment Lisna** untuk mencatat, menelusuri, dan merekap kegiatan lapangan pada pelanggan kWh meter/kelistrikan rumah tangga. Web dapat digunakan mandiri sebagai jalur utama/fallback saat aplikasi Android/API terganggu. API JSON disiapkan agar Android dapat dibuat kemudian.

- PHP native (tanpa framework), kompatibel minimal PHP 7.3; MySQL/MariaDB via PDO dan prepared statements.
- Satu database khusus instansi; data AMR dan Assesment hidup bersama, jenisnya diberi kategori pada kegiatan.
- Tidak ada pemilihan instansi saat login.
- Antarmuka responsif, mengikuti urutan form screenshot, tema gelap/terang konsisten.
- Dump SQL awal adalah referensi data/struktur, bukan migration yang dijalankan langsung di produksi.

## 2. Temuan dari bahan referensi

### Dump SQL
Dump `lisnatel_laporan_bantenutara.sql` berasal dari MariaDB 11.7.2, berisi satu database `lisnatel_laporan_bantenutara` dan tabel legacy termasuk `pelanggans`, `kegiatans`, `data_kegiatans`, `users`, `roles`, `user_roles`, `permissions`, `permission_role`, dan tabel framework/jobs/OAuth. Perkiraan isi yang dihitung dari INSERT dump: sekitar **1.782 pelanggan**, **2.002 kegiatan**, dan **10 jenis kegiatan**; jumlah ini akan divalidasi pada saat migrasi. Tabel kegiatan menyimpan snapshot atribut pelanggan dan nama berkas foto legacy. Tabel `kegiatans` berisi jenis seperti Ganti Modem, Ganti kWh Meter, Ganti GSM, Ganti Kabel Data dan jenis lain.

Tabel pelanggan mengizinkan beberapa baris untuk `id_pelanggan` yang sama (tidak ada unique key). Jangan menghapus histori duplikat secara otomatis. Tabel kegiatan memiliki `kegiatan_jenis` selain relasi ke jenis kegiatan, sehingga migrasi harus memetakan data yang ada tanpa membuang nilai legacy. Jangan menyalin user/token/password dump ke instalasi baru; akun dibuat melalui bootstrap yang aman.

Dump memakai collation `utf8mb4_uca1400_ai_ci` pada deklarasi database, yang tidak kompatibel langsung dengan MySQL 8. Skema baru akan menggunakan `utf8mb4` dan collation lintas-target seperti `utf8mb4_unicode_ci`, tipe integer/decimal eksplisit, indeks, serta foreign key yang telah diperiksa. Dump asli tidak dimasukkan ke repositori karena berisi data pelanggan dan kredensial hash/token.

### CSV dan formulir mobile
Semua CSV contoh yang disertakan ternyata menggunakan pemisah **titik koma (`;`)**, bukan koma. Importer perlu deteksi delimiter (`;` atau `,`) dan membaca encoding/BOM dengan benar. Header pelanggan terkini (`BERKAS`, `NOMOR BOX`, `NOMOR URUT`, `ID PELANGGAN`, `NAME`, `ADDRESS`, ... hingga `NOMOR MAP`) berbeda nama/bahasa dari kolom database legacy; pemetaan akan eksplisit dan menormalkan ID pelanggan sebagai string agar digit awal/akurasi tidak hilang akibat Excel.

Urutan form pada screenshot: cek ID pelanggan dan tampilkan data pelanggan; pilih jenis kegiatan; ambil lokasi GPS; No BA dan data sesudah perubahan; detail pergantian modem/GSM/segel; kondisi box/meter/SR/shuntrip/pembatas/pemakaian; pembacaan tegangan, arus, kWh, error; kondisi segel; peruntukan, telepon pelanggan, kesimpulan; lalu foto dokumentasi. Pilihan dropdown dan kelompok pergantian dibuat mengikuti form/jenis kegiatan; data angka divalidasi numerik dan tidak memaksa angka pada field teks yang memang menyimpan format seperti rasio CT atau tarif/daya. Area upload mengikuti slot foto pada screenshot serta nama/path legacy jika kolomnya cocok.

### Berkas dan penyimpanan
Logo yang diunggah disalin menjadi `public/assets/logo.png`. Path foto legacy tersimpan relatif seperti `data_kegiatans/{folder-bulan}/{idpel}/{tanggal waktu}/{nama-acak}.jpeg`; aplikasi menjaga pola direktori/nama relatif itu (nama acak aman, bukan nama asli pengguna) dan menulis path relatif ke kolom foto yang sesuai. Lokasi final harus berada di luar direktori publik atau dilindungi aturan server; endpoint unduh memeriksa login/otorisasi.

## 3. Model data target

Tetap satu database. Fondasi skema pada `database/migrations/001_initial_schema.sql` menggunakan tabel bernama `users`, `roles`, `user_roles`, `customers`, `activity_types`, `activities`, `activity_photos`, `import_batches`, `api_tokens`, `audit_logs`, `login_attempts`, dan `schema_migrations`.

- `users`, `roles`, `user_roles`: akun internal dan empat role (`superadmin`, `admin`, `staff`, `petugas`). Password disimpan sebagai hash; sesi web dan kebijakan role diperiksa server-side; token API menyimpan hash.
- `customers`: identitas dan atribut pelanggan; ID pelanggan disimpan sebagai string dan sengaja bukan unique. Baris histori/duplikat diperbolehkan; lookup ID Pel memilih versi terkini berdasarkan `updated_at DESC, created_at DESC, id DESC` dan menyajikan timestamp sumber.
- `activity_types`: jenis kegiatan berkategori AMR/ASSESSMENT (satu database, satu alur login).
- `activities`: relasi pelanggan/jenis, waktu dan petugas, snapshot pelanggan saat kunjungan, koordinat, data pemeriksaan/pengukuran, kondisi dan detail pergantian. Field sumber legacy yang perlu dipertahankan akan dipetakan saat Batch 3/4 migrasi data.
- `activity_photos`: path file relatif, MIME/ukuran, dan slot foto unik per kegiatan; target kompatibilitas field/path dump diperhatikan pada modul media.
- `import_batches` dan `import_batch_rows`: audit batch/checksum dan staging CSV baris per baris, status validasi, error, serta referensi pelanggan setelah apply. `source_system` + `source_record_id` pada tabel inti disiapkan sebagai kunci pemetaan sumber legacy yang nullable. `api_tokens` menyimpan token hash dengan expiry/revoke; `audit_logs` mencatat jejak perubahan.
- `schema_migrations` mencatat migrasi yang sudah dijalankan; migrasi menggunakan `utf8mb4_unicode_ci` dan `InnoDB` untuk MariaDB 10.11/MySQL 8.

Semua daftar pelanggan/kegiatan pada halaman default harus diurutkan `created_at DESC` (tie-breaker `id DESC`), dengan pagination. Pencarian pelanggan tidak mengasumsikan ID Pel unik. Bila pelanggan dengan ID Pel sama punya beberapa baris, form mengambil yang paling baru tanpa menutupi histori di halaman pengelolaan. Data dari dump SQL legacy belum diimpor; Batch 3 hanya menangani file CSV pelanggan terbaru yang dipilih pengguna.

## 4. Hak akses

Otorisasi dicek di server pada tiap route/action, bukan hanya menyembunyikan tombol.

| Aksi | superadmin | admin | staff | petugas |
|---|---:|---:|---:|---:|
| Semua pengaturan, akun, pelanggan, kegiatan | Ya | Tidak | Tidak | Tidak |
| Kelola user staff/petugas; pelanggan CRUD/import; kegiatan CRUD/export | Ya | Ya | Tidak untuk user selain petugas | Tidak |
| Tambah user petugas; pelanggan tambah/edit/import; kegiatan CRUD/export | Ya | Ya | Ya | Tidak |
| Tambah/edit/export kegiatan | Ya | Ya | Ya | Ya |
| Kelola akun superadmin/admin atau master sistem | Ya | Tidak | Tidak | Tidak |

Catatan: role `staff` hanya dapat menambah akun `petugas`; `admin` tidak dapat mengubah `superadmin` maupun dirinya untuk menaikkan hak. Superadmin mempunyai kendali penuh.

## 5. Modul dan alur kerja

1. **Login & akses** — login email/password, session ID regenerasi, CSRF untuk form web, rate limit, logout, role policy.
2. **Dashboard/pemantauan** — rekap ringkas dan kegiatan/pelanggan terbaru DESC.
3. **Pelanggan** — list/detail, pencarian ID Pel, hasil cek terkini, manual tambah/edit sesuai role.
4. **Import spreadsheet pelanggan** — upload CSV, deteksi delimiter/validasi header dan baris, preview konflik, transaksi, catatan hasil; pembaruan pelanggan terkini tanpa menimpa histori secara diam-diam.
5. **Form kegiatan lapangan** — pilih pelanggan (cek data paling baru), jenis/kategori, GPS opsional dengan izin browser, form kondisional, validasi, foto terkompresi, simpan transaksi dan audit.
6. **Daftar/detail/edit kegiatan** — pagination dan sort terbaru, filter tanggal/jenis/petugas/ID Pel, periksa foto dan edit mengikuti hak akses.
7. **Laporan & ekspor** — export pelanggan keseluruhan XLSX; kegiatan XLSX berdasarkan range tanggal, format kolom mengikuti contoh; validasi rentang tanggal dan streaming unduhan.
8. **User & master data** — hanya sesuai scope role; jenis kegiatan dan opsi dropdown terpelihara.
9. **API Android** — endpoint JSON untuk login, lookup/sinkron pelanggan, kegiatan, foto; versi awal `/api/v1`, status code jelas, bearer token yang dapat dicabut.
10. **Preferensi tampilan** — toggle dark/light tersimpan di browser (localStorage) dengan fallback tema sistem.

### Foto
Validasi tipe gambar dari konten/MIME, dimensi, ukuran dan jumlah slot; nama acak kriptografis; semua foto diproses ulang (menghapus EXIF/metadata) dengan sisi terpanjang maksimal 1024 px, rasio aspek tetap, JPEG quality 30%. Jika ekstensi GD/decoder yang dibutuhkan tidak tersedia atau konversi gagal, upload ditolak (jangan simpan foto mentah sebagai fallback). Path lama dipertahankan secara relatif. Path final file dibuat di luar akses publik langsung; pengiriman file melalui controller berotorisasi.

### Spreadsheet
Format keluaran benar-benar `.xlsx`, bukan rename CSV. Implementasi direncanakan sebagai writer OpenXML/ZIP kompatibel PHP 7.3 (memerlukan ekstensi ZIP) atau pustaka spreadsheet tanpa framework bila lingkungan target tidak menyediakan ZIP. Nilai ID Pel, nomor meter/modem, nomor BA diperlakukan sebagai string, tanggal diekspor sebagai tanggal/teks konsisten, sel formula dari masukan dinetralkan, dan nama sheet/kolom dijaga kompatibel.

Batch 3 menyediakan CSV import pelanggan dengan deteksi delimiter koma/titik koma, BOM UTF-8, pemetaan alias header dari contoh, staging di database, checksum batch, validasi dan preview sebelum transaksi apply. Baris kosong dilewati; duplikat ID Pel di file yang sama ditandai dan semua baris konflik tersebut dilewati; ID berulang pada database tidak dihapus dan hanya versi terkini yang diperbarui. Tidak tersedia timestamp sumber pada CSV, sehingga apply memerlukan konfirmasi bahwa file merupakan snapshot terbaru. Input ID dalam notasi ilmiah hanya diterima jika presisi minimal 12 digit; nilai yang mungkin telah dibulatkan Excel ditolak untuk menghindari salah mengaitkan pelanggan.

## 6. Kebijakan impor dan pencegahan redundansi

- **Jangan restore dump lama langsung ke database aktif**: dump berisi `DROP TABLE`, ID lama bisa bertabrakan, dan menghapus perubahan baru. Selalu backup penuh dan restore ke database staging terisolasi terlebih dahulu.
- Jalankan migrasi satu kali melalui skrip terkontrol; jangan menjalankan ulang `INSERT` legacy. Simpan `source_system + source_table + legacy_id` yang unik sebagai peta impor untuk baris legacy yang punya ID, bersama checksum batch.
- Untuk CSV pelanggan, checksum file + identitas batch mencegah unggahan yang sama dijalankan ulang tanpa konfirmasi. ID Pel tidak dijadikan unique global. Dedup hanya untuk **baris identik dalam satu file/batch** atau berdasarkan kunci impor eksplisit; pelanggan dengan ID sama tetapi alamat/meter/snapshot berbeda disimpan sebagai histori/revisi dan ditandai untuk pemeriksaan.
- Data kegiatan tidak dideduplikasi hanya berdasarkan ID Pel/tanggal: beberapa kunjungan pada pelanggan yang sama sah. Untuk transaksi API gunakan `Idempotency-Key` per operasi; simpan hasil request agar retry jaringan tidak menggandakan aktivitas. Impor legacy pakai legacy ID dan checksum.
- Import CSV berjalan dengan preview, staging, validasi, transaksi per batch, laporan jumlah insert/update/skip/error, dan audit siapa/kapan. Backup sebelum migrasi/impor besar; jangan mengganti data pelanggan yang lebih baru dengan dump yang lebih lama. Terapkan kebijakan “latest wins” berdasarkan timestamp sumber yang tervalidasi, dan tandai bila waktu sumber tidak ada/tidak dapat dipercaya.
- Foto hasil restore diperiksa keberadaan/path-nya, tidak dihapus otomatis; media duplikat dapat direkonsiliasi dengan hash file, tetapi relasi/path lama tetap dipertahankan.

## 7. Keamanan dan operasi

PDO prepared statements; validasi allowlist; output HTML di-escape; CSRF; session cookie HttpOnly/SameSite/Secure saat HTTPS; `password_hash/password_verify`; token API acak, hash-at-rest, scope/expiry/revocation; error internal dicatat tanpa membocorkan SQL/secret; validasi MIME dengan `finfo`; batas upload dan request; rate limit login/API; backup database+media dan prosedur restore staging. Semua API mengembalikan JSON konsisten, misalnya `{ "ok": true, "data": ..., "meta": ... }` atau `{ "ok": false, "error": { "code": "...", "message": "...", "fields": ... } }`.

## 8. Rancangan endpoint API (kontrak awal)

Seluruh endpoint `/api/v1`, HTTPS pada deployment, `Authorization: Bearer <token>` kecuali login. Payload/response JSON kecuali upload multipart; timezone aplikasi disepakati Asia/Jakarta dan disertakan dalam kontrak. Kode umum: `200` berhasil, `201` dibuat, `400` payload salah, `401` belum autentikasi/token salah, `403` role dilarang, `404` tak ditemukan, `409` konflik/idempotensi, `422` validasi, `429` rate limit, `500` kesalahan server.

| Method & path | Fungsi | Akses awal |
|---|---|---|
| `POST /auth/login` | Email/password, kembalikan token sekali dan profil/role | Publik, rate limited |
| `POST /auth/logout` | Cabut token aktif | Semua role |
| `GET /me` | Profil dan kapabilitas | Semua role |
| `GET /customers?query=&updated_since=&page=` | Cari/unduh sinkronisasi pelanggan; ID berulang diurutkan paling baru | Semua role |
| `GET /customers/{id}` | Detail pelanggan tertentu | Semua role |
| `POST /activities` | Buat kegiatan; terima `Idempotency-Key`; snapshot pelanggan | Semua role sesuai izin tambah kegiatan |
| `GET /activities?from=&to=&updated_since=&page=` | Daftar kegiatan dan sync delta | Semua role sesuai izin baca |
| `GET /activities/{id}` | Detail termasuk path/lampiran berizin | Semua role sesuai izin baca |
| `PUT /activities/{id}` | Ubah kegiatan dan data | Semua role sesuai izin edit |
| `POST /activities/{id}/photos` | Multipart foto per `slot`; validasi dan kompresi server-side | Semua role sesuai izin edit/tambah |
| `DELETE /activities/{id}/photos/{slot}` | Lepas foto sesuai izin, audit perubahan | Admin/staff/petugas sesuai izin record |
| `GET /activities/export?from=&to=` | XLSX laporan tanggal (opsional API; browser download juga disediakan) | Role berhak export |
| `GET /health` | Status hidup tanpa informasi rahasia | Publik terbatas |

API detail dan schema request/response/error akan ditulis di `docs/api.md` pada batch API. Endpoint web tidak mengandalkan localhost; gunakan URL relatif pada browser.

## 9. Rencana batch

1. **Batch 1 — Discovery & rancangan:** analisis bahan, baseline dokumentasi, logo, risiko dan rencana. (Selesai.)
2. **Batch 2 — Fondasi aplikasi:** struktur PHP native, konfigurasi contoh, koneksi PDO, skema/migrasi satu database, seed role/master tanpa kredensial bawaan, layout responsif dark/light, login dan otorisasi.
3. **Batch 3 — Pelanggan & impor:** CRUD sesuai role, pencarian ID Pel paling baru, import CSV semicolon/comma dengan preview/staging/audit, urutan default DESC.
4. **Batch 4 — Kegiatan/form & media:** form mengikuti screenshot, lookup, validasi, foto 1024px/30%/metadata stripped, storage path kompatibel, list/detail/edit.
5. **Batch 5 — Laporan/XLSX & API:** ekspor .xlsx, endpoint JSON/auth/token/idempotency/upload, dokumentasi endpoint.
6. **Batch 6 — Pengujian & operasional:** test PHP 7.3 + MariaDB/MySQL, akses role, import/duplikasi, upload, ekspor, keamanan, petunjuk deployment/backup.

## 10. Kriteria penerimaan keseluruhan

Web bisa berjalan pada PHP 7.3+ dan MariaDB 10.11/MySQL 8 tanpa framework; akun login instansi tanpa dropdown tenant; 4 role ditegakkan server-side; pelanggan dan kegiatan default DESC; lookup duplikat ID Pel memberi record terbaru; CSV contoh terbaca baik dan import bisa diulang secara aman; ekspor menghasilkan XLSX valid; semua upload foto terkompresi 1024px/quality 30%/tanpa metadata dan mempertahankan skema path; halaman gelap/terang konsisten; API JSON terdokumentasi; restore dump lanjutan tidak merusak/menyalin duplikat ke basis aktif.
