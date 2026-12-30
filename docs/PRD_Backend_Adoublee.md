# Product Requirement Document: Adoublee Backend API

## PRD-ADOUBLEE-API v0.1

Haidar Yahya Mudhofar  
31 Desember 2026

---

## 1. Ringkasan

Backend Adoublee adalah REST API berbasis **Laravel 13** (**PHP 8.3+**) dengan target basis data **MySQL 8** (SQLite didukung untuk pengembangan lokal dan pengujian). API ini melayani aplikasi Android (peran **Pengguna** dan **Tamu**) serta antarmuka admin berbasis web (peran **Admin**). API menangani akun dengan JWT, sumber data berupa berkas atau tautan Google Sheets publik, konfigurasi kolom kunci, analisis duplikasi yang berjalan di antrean (dua job terpisah), laporan dengan ringkasan AI, tautan bagikan hanya-baca dengan pagination grup, histori, profil, serta pengelolaan penuh oleh admin.

Keputusan teknis v0.1:

- **Autentikasi**: JWT HS256 (kompatibel RFC 7519) dengan refresh token yang diputar dan dicabut serta blacklist `jti` saat keluar. *Catatan implementasi*: repositori saat ini memakai custom `JwtService` + `JwtGuard` HS256; opsi migrasi ke `PHP-Open-Source-Saver/jwt-auth` dievaluasi sesuai kompatibilitas rilis Laravel 13.
- **Layanan AI**: Gemini API tier gratis (model Flash), di balik antarmuka `AiSummarizer` agar penyedia dapat diganti.
- **Deployment**: Wasmer edge. Dukungan queue worker dan koneksi MySQL harus diuji sebelum rilis produksi (lihat Bagian 12).
- **Antarmuka web pendamping**: Repositori ini menyertakan halaman web berbasis **Livewire 4 SFC** sebagai pendamping opsional di luar cakupan wajib PRD API v0.1 dan SRS Android v0.1.

Dokumen ini adalah PRD untuk backend. Kebutuhan aplikasi Android dicatat di `SRS_MOBILE_APP.md` (`SRS-ADOUBLEE-v0.1`). Kontrak endpoint pada Bagian 6 wajib selaras dengan SRS Bagian 4.3 dan Bagian 4.4.

---

## 2. Tujuan dan Metrik Keberhasilan

| Tujuan | Metrik |
|---|---|
| Aplikasi Android dapat menjalankan alur utama end-to-end | Semua endpoint pada Bagian 6 lulus uji otomatis |
| Data pengguna terlindungi | Tidak ada endpoint yang mengembalikan data milik pengguna lain (respons `404`). Diuji untuk setiap resource |
| Respons cepat | p95 endpoint CRUD di bawah 500 ms dengan 50 pengguna konkuren |
| Analisis tidak memblokir pengguna | Permintaan analisis langsung dijawab `202` dengan status `queued` |
| Tautan publik aman | Token minimal 128 bit, dan respons tidak bocor saat tautan tidak valid (`404 SHARE_NOT_AVAILABLE`) |

---

## 3. Peran dan Hak Akses

| Peran | Sumber autentikasi | Hak akses |
|---|---|---|
| **Admin** | JWT (`role: admin`) | Seluruh data semua pengguna melalui `/api/v1/admin/*` (CRUD penuh) dan log audit |
| **Pengguna (`user`)** | JWT (`role: user`) | Hanya data miliknya: sumber, konfigurasi, analisis, laporan, tautan, histori, dan profil |
| **Tamu (`guest`)** | Tidak ada | Hanya `GET /api/v1/`, `GET /api/v1/public/shares/{token}`, dan `GET /api/v1/public/shares/{token}/groups` |

Kebijakan akses diimplementasikan dengan Policy Laravel. Admin dilewatkan melalui `Gate::before`. Setiap resource milik pengguna diperiksa kepemilikannya. Jika tidak cocok, API mengembalikan `404` (bukan `403`) agar keberadaan data tidak bocor.

---

## 4. Ruang Lingkup

**Termasuk (v0.1)**

- Health check root `GET /api/v1/`.
- Registrasi, masuk, perbarui token, dan keluar dengan JWT akses dan token penyegar.
- Ubah kata sandi (`POST /me/password`) dan hapus akun (`DELETE /me`).
- CRUD sumber data: unggah berkas CSV/XLSX, tautan Google Sheets publik, atau tautan langsung ke berkas CSV/XLSX publik melalui HTTPS.
- CRUD konfigurasi analisis.
- CRUD analisis, termasuk antrean terpisah `DetectDuplicates` dan `SummarizeReport`, status deteksi dan status AI, serta coba ulang.
- CRUD laporan, penanda `ai_generated`, pencarian kelompok duplikat dengan pagination, dan ekspor CSV.
- CRUD tautan bagikan dengan masa berlaku 1, 7, atau 30 hari, pencabutan, serta endpoint grup publik berpaginasi.
- Histori dan profil pengguna.
- Pengelolaan admin dan log audit.

**Tidak termasuk (v0.1)**

- Antarmuka web admin (dokumen terpisah; halaman Livewire 4 SFC di repo bersifat pendamping opsional).
- Spreadsheet privat dan OAuth Google.
- Ubah email dan reset kata sandi yang lupa.
- Notifikasi push.
- Ekspor PDF.
- Pembayaran dan langganan.

---

## 5. Alur Utama

1. Pengguna mengirim sumber: berkas (`multipart/form-data`) atau tautan (JSON). Untuk berkas, backend memeriksa batas dan mengembalikan daftar kolom serta jumlah baris. Untuk tautan, backend mengambil data lebih dulu, lalu memeriksanya dengan aturan di Bagian 8.
2. Pengguna membuat analisis dengan `source_id`, `config_id`, dan `ai_consent: true` (opsional `label`). Tanpa persetujuan, backend menolak dengan `422 AI_CONSENT_REQUIRED`. Jika valid, backend mengembalikan `202 Accepted` dengan `status: queued` dan `ai_status: pending`.
3. Worker antrean menjalankan `DetectDuplicates`: parsing, normalisasi, dan deteksi duplikat. Setelah selesai, laporan langsung dibuat dengan `summary: null`, lalu `status` menjadi `done` dan `SummarizeReport` dikirim ke antrean.
4. Worker menjalankan `SummarizeReport` secara terpisah untuk memanggil layanan AI. Jika berhasil, `report.summary` terisi dan `ai_status` menjadi `ok`. Jika gagal, laporan tetap ada dan `ai_status` menjadi `failed` (dengan `ai_error`) atau `quota_exceeded` (dengan `ai_error` dan `ai_retry_after_at`).
5. Aplikasi memeriksa status secara berkala (polling setiap 3 detik) melalui `GET /api/v1/analyses/{id}`.
6. Pengguna membuka laporan (dengan flag `ai_generated`), menambahkan judul atau catatan, lalu membuat tautan bagikan.
7. Tamu membuka tautan melalui `GET /api/v1/public/shares/{token}` dan memaginasi kelompok duplikat melalui `GET /api/v1/public/shares/{token}/groups` tanpa autentikasi.

---

## 6. Kontrak Endpoint

Semua endpoint berada di bawah `/api/v1`. Format respons JSON. Kesalahan memakai **RFC 7807** (`application/problem+json`) dengan kolom `code` (lihat Bagian 9). Daftar memakai cursor pagination (`data`, `per_page`, `next_cursor`, `prev_cursor`) dengan `per_page` maksimal 50.

| Metode dan path | Peran | Keterangan |
|---|---|---|
| `GET /` | Tamu | Health check dan metadata API (`name`, `version`, `status`, `documentation`, `timestamp`) |
| `POST /auth/register` | Tamu | Mendaftar. Mengembalikan pengguna dan token |
| `POST /auth/login` | Tamu | Masuk. Mengembalikan `access_token`, `refresh_token`, `expires_in` |
| `POST /auth/refresh` | Pemegang refresh token | Memutar token. Token lama dicabut |
| `POST /auth/logout` | Pengguna | Mencabut seluruh refresh token dan mem-blacklist access token saat ini |
| `GET, PATCH /me` | Pengguna | Profil (nama) |
| `DELETE /me` | Pengguna | Menghapus akun secara permanen dengan konfirmasi `password`. Ditolak `409 CONFLICT` jika ada analisis `queued` atau `processing` |
| `POST /me/password` | Pengguna | Mengganti kata sandi dengan `current_password`, `password`, dan `password_confirmation`. Refresh token lain dicabut (opsional `current_refresh_token` agar sesi aktif dapat dipertahankan) |
| `GET /history` | Pengguna | Daftar analisis dengan filter `source_id`, `from`, dan `to` |
| `DELETE /history/{analysis}` | Pengguna | Menyembunyikan item histori (`hidden_at`). Laporan tidak ikut terhapus |
| `GET, POST /sources` | Pengguna | Daftar dengan pencarian (`search`, `type`, `from`, `to`). Tambah berkas atau tautan |
| `GET, PATCH, DELETE /sources/{id}` | Pengguna | Detail dengan daftar kolom. Ubah nama. Hapus (`409 CONFLICT` jika ada analisis antre atau berjalan) |
| `GET, POST /configs` | Pengguna | Daftar dengan pencarian nama (`search`). Buat konfigurasi |
| `GET, PATCH, DELETE /configs/{id}` | Pengguna | Ubah atau hapus konfigurasi. Analisis lama tidak berubah |
| `GET, POST /analyses` | Pengguna | Daftar dengan filter `status`, `source_id`, `from`, `to`. Buat analisis (`202`, `ai_consent: true` wajib) |
| `GET, PATCH, DELETE /analyses/{id}` | Pengguna | Detail (termasuk `ai_status`, `ai_error`, `ai_retry_after_at`). Ubah `label` atau `config_id` (jika `config_id` berubah, analisis diantrikan ulang dan `ai_consent: true` wajib dikirim). Hapus beserta laporan dan tautannya |
| `POST /analyses/{id}/retry` | Pengguna | Deteksi ulang jika `status = failed`. Ringkasan ulang jika `status = done` dan `ai_status` adalah `failed` atau `quota_exceeded` (tanpa meminta persetujuan ulang selama konfigurasi tidak berubah; bila kuota habis saat retry sinkron, balas `429 AI_QUOTA_EXCEEDED` dengan `retry_after`) |
| `GET /reports` | Pengguna | Daftar dengan pencarian judul (`search`) dan tanggal (`from`, `to`) |
| `GET, PATCH, DELETE /reports/{id}` | Pengguna | Detail ringkasan (termasuk `ai_generated`). Ubah judul dan catatan. Hapus (mencabut tautannya) |
| `GET /reports/{id}/groups` | Pengguna | Kelompok duplikat dengan cursor pagination (maks 50) |
| `GET /reports/{id}/export?format=csv` | Pengguna | Mengunduh berkas CSV (aman dari *formula injection*). Format lain ditolak `422 SOURCE_UNSUPPORTED` |
| `GET, POST /shares` | Pengguna | Daftar dengan pencarian (`search`, `status`). Buat tautan (`expires_in_days` ∈ `{1, 7, 30}`) |
| `GET, PATCH /shares/{id}` | Pengguna | Detail. Ubah masa berlaku (dihitung ulang dari sekarang) |
| `POST /shares/{id}/revoke` | Pengguna | Mencabut tautan |
| `GET /public/shares/{token}` | Tamu | Ringkasan laporan hanya-baca (termasuk `ai_generated`). Tautan tidak valid, kedaluwarsa, atau dicabut mengembalikan `404 SHARE_NOT_AVAILABLE` dengan pesan yang sama |
| `GET /public/shares/{token}/groups` | Tamu | Kelompok duplikat dengan cursor pagination (`cursor`, `per_page` maks 50). Token tidak tersedia mengembalikan `404 SHARE_NOT_AVAILABLE` |
| `/admin/users` | Admin | CRUD pengguna. Nonaktifkan dan aktifkan akun (`toggle-active`) |
| `/admin/sources`, `/admin/analyses`, `/admin/reports`, `/admin/shares` | Admin | Baca, ubah, dan hapus seluruh data (termasuk `DELETE /admin/shares/{id}` & `revoke`). Dicatat di audit log |
| `GET /admin/audit-logs` | Admin | Log tindakan admin dan kegagalan masuk (filter `action`, `actor_id`, `from`, `to`) |

---

## 7. Model Data

| Tabel | Kolom utama | Relasi |
|---|---|---|
| `users` | `id`, `name`, `email` (unik), `password`, `role` (`admin`, `user`), `is_active`, `timestamps` | Memiliki banyak `sources`, `configs`, `analyses`, `shares` |
| `refresh_tokens` | `id`, `user_id`, `token_hash` (unik), `expires_at`, `revoked_at` | Milik `users` |
| `sources` | `id`, `user_id`, `type` (`file`, `link`), `name`, `original_name`, `storage_path`, `source_url`, `sheet_gid`, `columns` (JSON), `row_count`, `status` (`new`, `ready`, `failed`), `timestamps` | Milik `users`. Dipakai `analyses` |
| `configs` | `id`, `user_id`, `name`, `key_columns` (JSON), `normalize_case` (bool), `normalize_trim` (bool), `timestamps` | Milik `users`. Dipakai `analyses` |
| `analyses` | `id`, `user_id`, `source_id` (nullable), `config_id` (nullable), `label`, `status` (`queued`, `processing`, `done`, `failed`), `ai_status` (`pending`, `ok`, `failed`, `quota_exceeded`), `ai_error` (nullable), `ai_retry_after_at` (nullable), `ai_consent_at`, `error_message` (nullable), `hidden_at` (nullable), `started_at`, `finished_at`, `timestamps` | Milik `sources` dan `configs`. Memiliki satu `report` |
| `reports` | `id`, `analysis_id` (unik), `user_id`, `title`, `notes`, `summary` (nullable), `duplicate_group_count`, `affected_row_count`, `ai_model` (nullable), `timestamps` (`ReportResource` menyertakan flag turunan `ai_generated`) | Milik `analyses`. Memiliki banyak `report_groups` dan `shares` |
| `report_groups` | `id`, `report_id`, `key_value`, `row_numbers` (JSON), `row_count` | Milik `reports` |
| `shares` | `id`, `user_id`, `report_id`, `token_hash` (unik), `expires_at`, `revoked_at`, `timestamps` | Milik `reports` |
| `audit_logs` | `id`, `actor_id` (nullable), `action`, `target_type`, `target_id`, `ip`, `created_at` | Mencatat tindakan admin dan kegagalan masuk |

Aturan data:

- Token tautan dan token penyegar hanya disimpan sebagai hash SHA-256. Token asli dikembalikan sekali saat dibuat.
- `status` pada `analyses` hanya menggambarkan deteksi duplikat. Status AI berada di `ai_status`. Keduanya terpisah.
- `ai_retry_after_at` menyimpan waktu reset kuota AI (UTC) saat `ai_status = quota_exceeded` agar klien polling dapat menampilkannya.
- `reports` menyertakan flag boolean `ai_generated` pada respons API ketika `summary` terisi, sehingga klien menampilkan peringatan AI (`SRS REQ-ANA-08`).
- Laporan dibuat setelah deteksi selesai, sehingga kegagalan AI tidak menghilangkan hasil deteksi.
- Penghapusan sumber ditolak (`409 CONFLICT`) jika ada analisis dengan status `queued` atau `processing`.
- Menghapus analisis menghapus laporan, kelompok laporan, dan tautannya. Menghapus sumber tidak menghapus analisis yang sudah selesai (`source_id` menjadi `null`).
- Menghapus konfigurasi tidak mengubah analisis yang sudah dibuat (`config_id` menjadi `null`, dan nama konfigurasi disalin ke `analyses.label` saat analisis dibuat).
- Menghapus akun menghapus seluruh data dan berkas milik pengguna secara permanen.

---

## 8. Pemrosesan Analisis

### Pengambilan data

- Berkas: dibaca dari disk privat. Nama berkas disanitasi. Tipe diperiksa dengan ekstensi (`csv`, `xlsx`) dengan ukuran maksimal **5 MB** (`5120 KB`).
- Tautan Google Sheets publik: ID dan `gid` diambil dari URL, lalu diubah menjadi URL ekspor CSV `https://docs.google.com/spreadsheets/d/{id}/export?format=csv&gid={gid}`. Pola ini wajib diuji dengan beberapa sheet publik sebelum diandalkan.
- Tautan berkas CSV atau XLSX publik: diambil langsung.
- Validasi respons sebelum data dipakai:
  - Hanya HTTPS. Redirect maksimal 3 kali, dan setiap tujuan diperiksa ulang. Redirect ke `accounts.google.com` ditolak (`SOURCE_NOT_PUBLIC`).
  - `Content-Type` harus `text/csv`, `text/plain`, `application/csv`, `application/octet-stream`, `application/zip`, atau MIME XLSX. `text/html` / `application/xhtml+xml` ditolak, dan body yang diawali `<!doctype` atau `<html` juga ditolak. Keduanya menghasilkan kode `SOURCE_NOT_PUBLIC`.
  - Format tidak didukung menghasilkan kode `SOURCE_UNSUPPORTED`.
  - Struktur minimal: ada baris header dan minimal satu baris data (`VALIDATION_FAILED`).
  - Perlindungan SSRF: DNS dicek agar tidak mengarah ke alamat IPv4/IPv6 privat, loopback, link-local, ULA, multicast, maupun mapped-IPv4. Timeout **10 detik**. Pembacaan dihentikan saat melewati **5 MB**.

### Batas dan parsing

- Batas: **5.000 baris** dan **30 kolom**. Untuk XLSX, ukuran isi tidak terkompresi maksimal **100 MB** (diperiksa dari metadata ZIP sebelum parsing XML).
- Melampaui batas menghasilkan kode `SOURCE_LIMIT` dan alasan yang jelas.
- Normalisasi kolom kunci sesuai konfigurasi (`trim` dan huruf kecil).
- Baris dikelompokkan berdasarkan nilai kunci gabungan (`col1 | col2`). Kelompok dengan lebih dari satu baris menjadi kelompok duplikat.
- Target: deteksi 5.000 baris selesai dalam 10 detik untuk CSV dan 20 detik untuk XLSX, tidak termasuk waktu AI.

### Ringkasan AI (`SummarizeReport`)

- Payload hanya berisi jumlah baris, jumlah kelompok duplikat, jumlah baris terdampak, konfigurasi, dan sampel maksimal **20 baris**. Seluruh berkas tidak pernah dikirim.
- Layanan: Gemini API tier gratis dengan model Flash (kompatibel OpenAI-endpoint). Pemanggilan melalui antarmuka `AiSummarizer` agar penyedia dapat diganti. Timeout **30 detik** dengan **1 kali coba ulang** (`AI_MAX_RETRIES=1`).
- Kunci API hanya dibaca dari konfigurasi server.
- Kuota (zona waktu **WIB / `Asia/Jakarta`**): **10** ringkasan per pengguna per hari, **200** ringkasan per hari untuk seluruh sistem, dan laju permintaan ke AI maksimal **8 per menit**.
- Saat kuota habis di dalam worker `SummarizeReport`, `ai_status` menjadi `quota_exceeded`, `ai_error` terisi, dan `ai_retry_after_at` berisi waktu reset kuota (tidak menjadi respons HTTP).
- Saat pengguna memanggil endpoint sinkron `POST /api/v1/analyses/{id}/retry` untuk mengulang ringkasan AI ketika kuota sedang habis, backend membalas **`429 AI_QUOTA_EXCEEDED`** disertai `retry_after` (detik) dan header `Retry-After`.
- Jika AI gagal di worker, `ai_status` menjadi `failed` dan `ai_error` terisi. `AI_UNAVAILABLE` tidak dikembalikan secara sinkron di v0.1. Hasil deteksi tetap tersimpan.
- Laporan yang memiliki ringkasan AI menyertakan flag `ai_generated: true` agar klien menampilkan label peringatan bahwa ringkasan dibuat oleh AI dan dapat mengandung kesalahan.

### Antrean dan deployment

- Job memakai driver antrean `database`: `DetectDuplicates` (`$tries = 2`, `$backoff = 5` detik) dan `SummarizeReport` (`$tries = 2`, `$backoff = 5` detik).
- Worker `php artisan queue:work` harus berjalan terus-menerus. Dukungan proses latar belakang di Wasmer edge belum terverifikasi. Jika tidak didukung, worker dijalankan di host terpisah (misalnya VPS kecil atau laptop saat demo).
- Analisis yang gagal (`status = failed`) atau ringkasan AI gagal/kuota habis (`ai_status = failed | quota_exceeded`) dapat diantrikan ulang melalui `POST /api/v1/analyses/{id}/retry`.

---

## 9. Persyaratan Keamanan

- Login dibatasi **5 percobaan gagal per 15 menit** per akun dan per IP. Kegagalan dicatat di `audit_logs`.
- Kata sandi di-hash dengan bcrypt atau argon2id.
- Access token berumur **15 menit**. Refresh token berumur **30 hari**, diputar setiap kali dipakai, dan dicabut saat keluar atau saat kata sandi diganti.
- Validasi input dilakukan dengan Form Request. Semua query memakai Eloquent atau query builder berparameter.
- Respons error memakai **RFC 7807** (`application/problem+json`) dengan kolom `code`:
  - `VALIDATION_FAILED` (`422`)
  - `SOURCE_NOT_PUBLIC` (`422`)
  - `SOURCE_UNSUPPORTED` (`422`)
  - `SOURCE_LIMIT` (`422`)
  - `AI_CONSENT_REQUIRED` (`422`)
  - `AI_QUOTA_EXCEEDED` (`429`, hanya dari endpoint retry sinkron, disertai `retry_after`)
  - `SHARE_NOT_AVAILABLE` (`404`, identik untuk token salah/kedaluwarsa/dicabut)
  - `AUTH_FAILED` (`401` / `429` lockout login)
  - `CONFLICT` (`409`)
  - *Catatan*: `AI_UNAVAILABLE` tidak dikembalikan secara sinkron di v0.1; kegagalan AI di worker dibaca klien melalui `GET /api/v1/analyses/{id}`.
- Stack trace tidak pernah dikirim ke klien.
- Endpoint publik tautan dibatasi **60 permintaan per menit per IP**.
- Kredensial basis data dan kunci AI tidak masuk ke repositori. Gunakan `.env` dan `.env.example` tanpa nilai rahasia.
- Data mentah berkas dan kunci API tidak boleh tercatat di log.
- Admin menjalankan aksi ubah dan hapus dengan audit log.
- Kebijakan privasi mengikuti 7 poin yang disepakati di SRS Bagian 6.

---

## 10. Persyaratan Nonfungsional

- Respons CRUD p95 di bawah 500 ms dengan 50 pengguna konkuren.
- Unggah berkas 5 MB selesai dalam 15 detik pada koneksi 4G, diukur dari sisi klien.
- Setiap endpoint memiliki uji otomatis untuk kasus sukses, validasi gagal, tidak terautentikasi, dan tidak berwenang.
- Cakupan uji untuk logika analisis (normalisasi, deteksi duplikat, batas, dan validasi sumber) minimal 80%.
- Log aplikasi dengan level yang jelas. Tidak ada data mentah berkas atau kunci API dalam log.
- Dokumentasi API dalam format OpenAPI 3 (`openapi.yaml`).
- Basis data produksi MySQL 8 dengan migrasi dan seeder untuk akun admin awal.

---

## 11. Kriteria Penerimaan

1. Pengguna dapat mendaftar, masuk, memperbarui token, dan keluar. Refresh token lama tidak dapat dipakai lagi setelah diputar.
2. Pengguna A tidak dapat membaca, mengubah, atau menghapus sumber, analisis, laporan, atau tautan milik pengguna B. Respons `404`.
3. Unggah CSV 5.000 baris dan 10 kolom mengembalikan daftar kolom dan jumlah baris.
4. Tautan Google Sheets publik diterima. Tautan privat (termasuk redirect ke `accounts.google.com` atau respons HTML), skema HTTP, dan alamat IPv4/IPv6 privat ditolak dengan kode yang sesuai (`SOURCE_NOT_PUBLIC`).
5. Membuat analisis tanpa `ai_consent` (atau mengubah `config_id` tanpa `ai_consent: true`) ditolak dengan `422 AI_CONSENT_REQUIRED`. Dengan persetujuan, respons `202` dengan `status: queued`.
6. Setelah `DetectDuplicates` selesai, `status = done` dan laporan dapat dibuka. Kelompok duplikat dapat dipaginasi walaupun ringkasan AI masih `pending`.
7. Jika AI gagal di worker, `ai_status = failed` dan `ai_error` terisi. Retry ringkasan (`POST /analyses/{id}/retry`) tidak meminta persetujuan ulang selama konfigurasi tidak berubah.
8. Jika kuota ringkasan habis di worker, `ai_status = quota_exceeded` dan `ai_retry_after_at` terisi. Saat pengguna memanggil `POST /analyses/{id}/retry`, API membalas `429 AI_QUOTA_EXCEEDED` dengan `retry_after`.
9. Tautan dibuat dengan masa berlaku 1, 7, atau 30 hari. Nilai lain ditolak. Token asli hanya muncul sekali.
10. `GET /public/shares/{token}` mengembalikan ringkasan laporan (dengan `ai_generated`) dan `GET /public/shares/{token}/groups` memaginasi grup duplikat (maks 50) tanpa autentikasi. Token dicabut, kedaluwarsa, atau salah menghasilkan `404 SHARE_NOT_AVAILABLE` yang identik.
11. Penghapusan sumber atau akun saat ada analisis antre/berjalan ditolak dengan `409 CONFLICT`.
12. Pengguna dapat mengganti kata sandi (`POST /me/password`) dengan memasukkan kata sandi lama, dan dapat menghapus akun (`DELETE /me`) dengan konfirmasi kata sandi.
13. Admin dapat melihat dan mengubah seluruh data. Setiap aksi ubah dan hapus tercatat di audit log.

---

## 12. Risiko dan Keputusan

| No | Hal | Status | Tindakan |
|---|---|---|---|
| 1 | Penyedia AI | Diputuskan: Gemini API tier gratis (model Flash) | Pantau batas kuota di AI Studio. Kuota WIB sudah diterapkan di kode |
| 2 | Paket JWT | Diputuskan sementara: custom `JwtService` + `JwtGuard` HS256 (stabil di Laravel 13) | Evaluasi migrasi ke `PHP-Open-Source-Saver/jwt-auth` hanya bila kompatibilitas Laravel 13 terverifikasi |
| 3 | Pola URL ekspor Google Sheets | Terbuka | Uji dengan beberapa sheet publik di Fase 2 dan catat hasilnya |
| 4 | Hosting Wasmer edge: queue worker | Terbuka, perlu verifikasi | Uji di Fase 0. Jika tidak didukung, worker dijalankan di host terpisah (VPS / PaaS) |
| 5 | Hosting Wasmer edge: koneksi MySQL | Terbuka, perlu verifikasi | Uji koneksi dari runtime edge sebelum deploy produksi |
| 6 | Batas nilai | Diputuskan & diterapkan (5 MB, 5.000 baris, 30 kolom, 100 MB XLSX, timeout 10s, 10 AI/user/hari, 200/hari global WIB, 8/menit) | Sesuaikan setelah pengujian di Wasmer |
| 7 | Kebijakan privasi | Outline disepakati (SRS Bagian 6) | Dokumen lengkap disiapkan sebelum demo |
| 8 | Ekspor PDF | Di luar v0.1 | Keputusan setelah v0.1 |
| 9 | Mengubah konfigurasi analisis | Diputuskan & diterapkan: analisis diantrikan ulang dan wajib `ai_consent: true` saat `config_id` berubah | Konsisten dengan SRS |

---

## 13. Rencana Pengerjaan

| Fase | Isi | Keluaran |
|---|---|---|
| 0 | Verifikasi Wasmer edge: queue worker, koneksi MySQL 8, dan batas memori | Catatan hasil uji. Keputusan hosting worker |
| 1 | Proyek Laravel 13, MySQL, JWT, peran, registrasi/login, refresh, logout | Auth lulus uji |
| 2 | Sumber data (berkas dan tautan), validasi redirect/`Content-Type`/`SOURCE_NOT_PUBLIC`, batas 5 MB/5k/30/100 MB, konfigurasi | CRUDS sumber dan konfigurasi |
| 3 | Analisis, job `DetectDuplicates`, job `SummarizeReport`, adapter Gemini, kuota WIB, `ai_status`/`ai_error`/`ai_retry_after_at`, retry | Analisis berjalan end-to-end |
| 4 | Laporan (`ai_generated`), ekspor CSV aman, tautan bagikan, endpoint publik + `/groups` | Alur bagikan lulus uji |
| 5 | Histori, profil, `POST /me/password`, `DELETE /me`, admin, audit log | Seluruh endpoint pada Bagian 6 tersedia |
| 6 | Uji Pest (125/125 passed), OpenAPI 3, README & audit | Cakupan uji dan dokumentasi terpenuhi |
