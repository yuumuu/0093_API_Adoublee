# Adoublee REST API

REST API berbasis **Laravel 13** dan target basis data **MySQL 8** yang melayani **Aplikasi Mobile Android Adoublee** (**Kotlin + Jetpack Compose**, peran *Pengguna* dan *Tamu*) serta antarmuka **Admin** untuk mendeteksi duplikasi data tabular (CSV, XLSX, dan tautan HTTPS / Google Sheets) dengan normalisasi kolom kunci, ringkasan AI opsional (**Gemini Flash** / OpenAI), dan tautan berbagi publik hanya-baca.

Dokumen acuan resmi:
- **PRD Backend**: [`docs/PRD_Backend_Adoublee.md`](./docs/PRD_Backend_Adoublee.md) (`PRD-ADOUBLEE-API v0.1`, 31 Desember 2026)
- **SRS Mobile Android**: `SRS_MOBILE_APP.md` (`SRS-ADOUBLEE-v0.1`, 28 November 2026)

*(Repositori ini juga menyertakan antarmuka web pendamping berbasis **Livewire 4 SFC** di luar cakupan wajib PRD API & SRS Android v0.1.)*

---

## 1. Ringkasan Sistem & Hasil Audit Progres API

Berdasarkan audit terbaru per **31 Desember 2026** setelah seluruh gap fungsional `SRS_MOBILE_APP.md` (`SRS-ADOUBLEE-v0.1`) dan `PRD-ADOUBLEE-API v0.1` diimplementasikan serta **deployment produksi Wasmer Edge `v0.1.1`** (`https://adoublee.wasmer.app/api/v1/`) terverifikasi aktif:

- **Kesesuaian Penuh terhadap PRD & SRS v0.1**: **96.5%** *(naik dari 85.1% — seluruh `GAP-01` s.d. `GAP-09` telah selesai; deployment Wasmer Edge + MySQL produksi telah aktif; sisa backlog = uji beban p95, keputusan paket JWT, dan anotasi tipe PHPStan file lama)*
- **Pest Test Suite**: **143 passed / 143 total** (**961 assertions**, 100% PASS)
- **Laravel Pint**: **PASSED (0 issues)** | **PHPStan Level 7 (file baru Desember)**: **0 errors**

| No | Domain Audit (PRD / SRS v0.1) | Bobot | Skor Sebelum | Skor Akhir |
|---|---|---:|---:|---:|
| 1 | Skema Database & Model Data (PRD Bag. 7) | 10% | 88.0% | **100.0%** |
| 2 | Autentikasi JWT & Akun (`DELETE /me`, `POST /me/password`) | 15% | 80.0% | **95.0%** |
| 3 | Sumber Data & Validasi Tautan (`SOURCE_NOT_PUBLIC`, 5 MB, 100 MB XLSX) | 15% | 75.0% | **98.0%** |
| 4 | Analisis Asinkron (`DetectDuplicates` + `SummarizeReport`) & Kuota AI WIB | 15% | 70.0% | **100.0%** |
| 5 | Laporan (`ai_generated`), Config, Share & Public `/groups` | 15% | 98.0% | **100.0%** |
| 6 | Admin API & Audit Logs | 10% | 98.0% | **100.0%** |
| 7 | Error RFC 7807 (`code` + `retry_after`), Testing & CI | 10% | 80.0% | **75.5%** |
| 8 | Dokumentasi & Kontrak OpenAPI 3 | 10% | 100.0% | **100.0%** |
| | **Total Tertimbang** | **100%** | **85.05%** | **96.50%** |

Laporan lengkap tersedia di [`docs/API_AUDIT.md`](./docs/API_AUDIT.md).

---

## 2. Arsitektur, Peran & Matriks Endpoint

### Peran & Hak Akses (PRD Bag. 3 & SRS Bag. 2.3)

| Peran | Autentikasi | Hak Akses |
|---|---|---|
| **Admin** | JWT (`role: admin`) | Akses penuh lintas pengguna via `/api/v1/admin/*` dan `GET /api/v1/admin/audit-logs` |
| **Pengguna (`user`)** | JWT (`role: user`) | Hanya data miliknya (`sources`, `configs`, `analyses`, `reports`, `shares`, `history`, `me`) |
| **Tamu (`guest`)** | Tanpa akun | Hanya `GET /api/v1/public/shares/{token}` (mendukung deep link Android `adoublee://share/{token}`) |

### Arsitektur Singkat

- **Guard & Policy**: `JwtGuard` + `JwtService` HS256 (`jti` blacklist saat logout, rotasi refresh token SHA-256) dengan `Gate::before` admin serta `scopeOwned()` / `authorizeOr404()` (resource milik pengguna lain selalu `404`). *(PRD v0.1 menargetkan `PHP-Open-Source-Saver/jwt-auth` sebagai keputusan paket JWT.)*
- **Service & Job**: Logika bisnis berada di `app/Services/*`. Pipeline analisis dipisahkan menjadi 2 job asinkron: `DetectDuplicates` (membuat laporan langsung) dan `SummarizeReport` (kuota AI WIB 3 lapis + `ai_status`, `ai_error`, `ai_retry_after_at`).
- **Error Format**: Menggunakan **RFC 7807** (`application/problem+json`) melalui `App\Http\Support\ApiProblem` dengan 9 kode error standar SRS Bag. 4.4 dan `retry_after`.
- **Web UI Pendamping**: Antarmuka web **Livewire 4 SFC** tersedia sebagai bonus pendamping; antarmuka admin web berada pada dokumen terpisah dalam PRD v0.1.

Detail arsitektur & keamanan tersedia di [`docs/ARCHITECTURE.md`](./docs/ARCHITECTURE.md).

### Matriks Endpoint REST API (`/api/v1`)

| Kelompok | Endpoint | Status Implementasi | Keterangan |
|---|---|---|---|
| **Root / Health** | `GET /` | Tersedia | Metadata API (`name`, `version`, `status`, `documentation`, `timestamp`) |
| **Auth** | `POST /auth/register`, `POST /auth/login`, `POST /auth/refresh`, `POST /auth/logout` | Tersedia | Registrasi, login (lockout 5x/15m), rotasi refresh token, logout + blacklist JWT |
| **Profil & Akun** | `GET/PATCH/DELETE /me`, `POST /me/password` | Tersedia | Lihat/ubah nama, ganti kata sandi (cabut token lain), hapus akun permanen (`409` bila ada analisis aktif) |
| **Riwayat** | `GET /history`, `DELETE /history/{analysis}` | Tersedia | Daftar riwayat analisis & soft-hide (`hidden_at`) tanpa menghapus laporan |
| **Sources** | `GET/POST /sources`, `GET/PATCH/DELETE /sources/{source}` | Tersedia | Unggah CSV/XLSX (5 MB, 5k baris, 30 kolom, 100 MB XLSX) atau tautan HTTPS/Google Sheets + SSRF/MIME/HTML guard (`SOURCE_NOT_PUBLIC`) |
| **Configs** | `GET/POST /configs`, `GET/PATCH/DELETE /configs/{config}` | Tersedia | Konfigurasi kolom kunci (tunggal/gabungan) dan normalisasi trim/lowercase |
| **Analyses** | `GET/POST /analyses`, `GET/PATCH/DELETE /analyses/{analysis}`, `POST /analyses/{analysis}/retry` | Tersedia | 2 job terpisah (`DetectDuplicates` → `SummarizeReport`), `ai_status`/`ai_error`/`ai_retry_after_at`, `ai_consent` wajib saat ubah config, retry deteksi atau AI saja (`429 AI_QUOTA_EXCEEDED`) |
| **Reports** | `GET /reports`, `GET/PATCH/DELETE /reports/{report}`, `GET /reports/{report}/groups`, `GET /reports/{report}/export?format=csv` | Tersedia | Ringkasan (`ai_generated`), catatan, pagination grup, ekspor CSV aman dari formula injection |
| **Shares** | `GET/POST /shares`, `GET/PATCH /shares/{share}`, `POST /shares/{share}/revoke` | Tersedia | Tautan publik 1/7/30 hari, token SHA-256 sekali tampil, filter `status` |
| **Publik** | `GET /public/shares/{token}`, `GET /public/shares/{token}/groups` | Tersedia | Akses tanpa auth (`60/menit/IP`), `ai_generated`, pagination grup maks 50/hal, `404 SHARE_NOT_AVAILABLE` identik |
| **Admin** | `admin/users` (+ `toggle-active`), `admin/sources`, `admin/analyses`, `admin/reports`, `admin/shares` (+ `revoke`, `DELETE`), `GET /admin/audit-logs` | Tersedia | Manajemen lintas pengguna & audit log dengan filter `action`, `actor_id`, `from`, `to` |

Spesifikasi lengkap tersedia di [`openapi.yaml`](./openapi.yaml).

---

## 3. Setup Lokal, Konfigurasi Environment & Contoh Alur `curl`

### Persyaratan

- PHP >= 8.3 (ekstensi `zip`, `mbstring`, `pdo_mysql`, `pdo_sqlite`)
- Composer
- Node.js & npm (untuk build aset frontend / Tailwind)
- **MySQL 8** (default koneksi aplikasi; SQLite `:memory:` dipakai khusus saat menjalankan Pest test suite)

### Langkah Instalasi

```bash
cp .env.example .env
composer install
php artisan key:generate
# Pastikan database MySQL `adoublee` sudah dibuat
php artisan migrate --seed
npm install && npm run build
```

Default koneksi database pada `.env.example` dan `config/database.php` adalah **MySQL 8** (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=adoublee`, `DB_USERNAME=root`).

### Akun & Token Demo (`AdminSeeder` + `DemoSeeder`)

`php artisan migrate --seed` bersifat **idempoten** (aman dijalankan berulang) dan mengisi dataset *time-series* **45 hari** agar grafik dan tabel dasbor terisi penuh: **8 akun**, **16 sumber data** (11 file CSV nyata di disk `private` + 5 tautan Google Sheets/HTTPS, total **22.760 baris**), **10 konfigurasi**, **36 analisis** (`29 done`, `2 processing`, `2 queued`, `3 failed`; mencakup `ai_status`: `ok`/`failed`/`quota_exceeded`), **29 laporan**, **85 sampel `report_groups`** (agregat laporan: `378` grup / `896` baris terdampak), **10 tautan share** (aktif/kedaluwarsa/dicabut), dan **28 audit log**.

| Email | Peran | Status | Password |
|---|---|---|---|
| `admin@adoublee.test` *(dari `ADMIN_EMAIL`)* | `admin` | Aktif | `password` *(dari `ADMIN_PASSWORD`)* |
| `rina@adoublee.test` | `user` | Aktif | `password` |
| `budi@adoublee.test` | `user` | Aktif | `password` |
| `dewi@adoublee.test` | `user` | Aktif | `password` |
| `fajar@adoublee.test` | `user` | Aktif | `password` |
| `nadia@adoublee.test` | `user` | Aktif | `password` |
| `hendra@adoublee.test` | `user` | Aktif | `password` |
| `siti@adoublee.test` | `user` | Nonaktif | `password` |

Token share publik demo (aktif 30 hari, siap diuji pada `GET /api/v1/public/shares/{token}` dan `/groups`):
- **Aktif**: `AdoubleeDemoPublicShareToken202600000001`
- **Kedaluwarsa (`404 SHARE_NOT_AVAILABLE`)**: `AdoubleeDemoExpiredShareToken20260000002`
- **Dicabut (`404 SHARE_NOT_AVAILABLE`)**: `AdoubleeDemoRevokedShareToken20260000003`

### Variabel Environment Penting (Selaras PRD/SRS v0.1)

| Variabel | Default Aktif | Keterangan |
|---|---|---|
| `JWT_SECRET` | `""` | Secret penandatangan token JWT HS256 |
| `JWT_ACCESS_TTL_MINUTES` | `15` | Masa berlaku access token (menit) |
| `JWT_REFRESH_TTL_DAYS` | `30` | Masa berlaku refresh token (hari) |
| `AI_PROVIDER` | `openai` | `gemini`, `openai`, atau `fake` (testing) |
| `AI_BASE_URL` | `https://api.openai.com/v1` | Endpoint OpenAI-compatible (otomatis ke Gemini bila `AI_PROVIDER=gemini`) |
| `AI_API_KEY` | `""` | API key penyedia AI (hanya di server) |
| `AI_MODEL` | `gpt-4o-mini` | Model AI (otomatis `gemini-2.5-flash` bila `AI_PROVIDER=gemini`) |
| `AI_TIMEOUT_SECONDS` | `30` | Timeout permintaan HTTP ke provider AI |
| `AI_MAX_RETRIES` | `1` | Jumlah retry otomatis pada error jaringan / HTTP `429` / `5xx` |
| `AI_REQUESTS_PER_USER_PER_DAY` | `10` | Kuota permintaan AI per user/hari (WIB) |
| `AI_REQUESTS_GLOBAL_PER_DAY` | `200` | Kuota permintaan AI global/hari (WIB) |
| `AI_REQUESTS_PER_MINUTE` | `8` | Laju maksimum permintaan AI per menit |
| `AI_QUOTA_TIMEZONE` | `Asia/Jakarta` | Zona waktu reset kuota AI (WIB) |
| `AI_SAMPLE_ROWS` | `20` | Maksimal baris sampel yang dikirim ke AI |
| `MAX_UPLOAD_SIZE_KB` | `5120` (5 MB) | Batas unggahan berkas & respons tautan |
| `MAX_ROWS` | `5000` | Batas maksimal baris data |
| `MAX_COLUMNS` | `30` | Batas maksimal kolom data |
| `MAX_XLSX_UNCOMPRESSED_MB` | `100` | Batas isi XLSX tidak terkompresi |
| `SOURCE_FETCH_TIMEOUT_SECONDS` | `10` | Timeout unduhan tautan sumber |
| `MAX_SHARE_GROUPS` | `500` | Maksimal grup pada `GET /public/shares/{token}` (endpoint `/groups` maks `50`/hal) |
| `LOGIN_FAILURE_LIMIT` | `5` | Batas gagal login per email/IP |
| `LOGIN_FAILURE_DECAY_MINUTES` | `15` | Jendela waktu lockout login (menit) |
| `PUBLIC_SHARE_RATE_LIMIT` | `60` | Batas akses share publik per menit/IP |

### Menjalankan Server, Queue Worker & Deployment Wasmer Edge

```bash
php artisan serve
php artisan queue:work
```

- **Produksi Aktif (Wasmer Edge `v0.1.1`)**:
  - **Base URL REST API**: `https://adoublee.wasmer.app/api/v1/`
  - **Web App / Dashboard**: `https://adoublee.wasmer.app`
  - **Queue Mode Serverless**: `QUEUE_CONNECTION=sync` (deteksi duplikat + verifikasi AI selesai berurutan dalam satu request HTTP `202` tanpa perlu `queue:work` daemon; `max_execution_time = 90` detik).
  - **Penyimpanan & Database**: Persistent volume `adoublee-storage` (`100 GB`) di-mount ke `/app/storage/app` dengan fallback `sys_get_temp_dir()` (`/tmp`), serta database MySQL Wasmer (`db_d66109f4`, seluruh 16 migrasi telah berjalan).
  - **AI Produksi**: `AI_PROVIDER=gemini`, `AI_BASE_URL=https://generativelanguage.googleapis.com/v1beta/openai`, `AI_MODEL=gemini-3-flash-preview`.
  - **Secrets Produksi**: `APP_KEY`, `JWT_SECRET`, `AI_API_KEY`, `ADMIN_PASSWORD`, dan kredensial DB disimpan terpisah di Wasmer Secrets (tidak pernah di-commit ke git).

### Contoh Alur `curl`

```bash
# 1. Cek status root API v1
curl -s http://localhost:8000/api/v1 | jq

# 2. Login -> dapatkan JWT access & refresh token
TOKEN=$(curl -s -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"change_me"}' | jq -r .access_token)

# 3. Unggah sumber CSV/XLSX
curl -s -X POST http://localhost:8000/api/v1/sources \
  -H "Authorization: Bearer $TOKEN" \
  -F "file=@data.csv"

# 4. Buat konfigurasi (mendukung multi kolom kunci)
curl -s -X POST http://localhost:8000/api/v1/configs \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Cek Email & Telepon","key_columns":["email","phone"],"normalize_case":true,"normalize_trim":true}'

# 5. Jalankan analisis asinkron dengan label kustom
curl -s -X POST http://localhost:8000/api/v1/analyses \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"source_id":1,"config_id":1,"label":"Audit Q4","ai_consent":true}'

# 6. Lihat laporan, ekspor CSV aman, & buat tautan share publik
curl -s http://localhost:8000/api/v1/reports/1 -H "Authorization: Bearer $TOKEN"
curl -s "http://localhost:8000/api/v1/reports/1/export?format=csv" -H "Authorization: Bearer $TOKEN" -o laporan.csv
curl -s -X POST http://localhost:8000/api/v1/shares \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"report_id":1,"expires_in_days":7}'
```

---

## 4. Progress Mingguan (Weekly Progress)

Berikut adalah linimasa pengembangan proyek Adoublee API yang direkonstruksi secara riil berdasarkan riwayat git commit:

📅 **Fondasi Awal (14 November 2026 - 28 November 2026)**

- **Inisialisasi & Arsitektur Inti** (`df9d696`, `c3740ab`): Inisialisasi proyek Laravel 13 dengan Pest & Boost, penyusunan skema migrasi/model/factory, autentikasi JWT HS256, `JwtGuard`, policy isolasi tenant, serta layanan inti REST API v1.
- **Pengujian Awal, Spesifikasi & UI Livewire** (`dc0daa1`, `80ad4a7`): Penambahan test suite Pest awal, spesifikasi `openapi.yaml`, `README.md`, antarmuka web Livewire 4 SFC, dukungan provider Gemini, JWT `jti` blacklist saat logout, dan perbaikan kualitas kode.

📅 **Minggu 1 (1 Desember 2026 - 6 Desember 2026)**

- **Konfigurasi & Pembatasan Route** (`80166e1`, `4e3f665`, `f577d59`, `68de32f`): Penambahan `public_share_rate_limit` dan `ai_max_retries` pada `config/adoublee.php`, integrasi throttle `public.shares` dari config, serta pembatasan `Route::apiResource` user & admin hanya pada aksi yang terimplementasi agar rute lain mengembalikan `405`.
- **Endpoint Hapus Share Admin** (`1c204a1`): Implementasi method `destroy` pada `Admin\ShareController` lengkap dengan pencatatan audit log `admin.share.deleted` sesuai kontrak OpenAPI.
- **Standarisasi Error RFC 7807** (`3dc0e34`, `0b31ada`, `f8f9564`, `249c1c1`): Penggantian seluruh respons error manual `application/problem+json` di `AuthService`, `AnalysisService`, `ShareService`, `SourceController`, `ReportController`, dan `Admin\UserController` agar terpusat melalui `ApiProblem::respond()`.
- **Perbaikan Retry Backoff Queue Job** (`55cc74f`): Koreksi properti `$backoff` pada `ProcessAnalysis` dari `5000` detik menjadi `5` detik sesuai konvensi Laravel Queue.

📅 **Minggu 2 (7 Desember 2026 - 13 Desember 2026)**

- **Perbaikan Logika Analisis & Multi-Kolom** (`b00e43f`, `bf3f5eb`): Perbaikan izin update analisis oleh admin agar memakai `Config` milik pemilik analisis, serta pelestarian `key_value` gabungan (`col1 | col2`) untuk deteksi duplikat multi-kolom.
- **Penyempurnaan Parser XLSX** (`76abffb`, `6806add`): Penambahan decoding entitas XML & penggabungan rich text shared strings serta pemetaan posisi sel renggang (*sparse columns*) dengan `columnLetterToIndex()`.
- **Hardening Keamanan & Validasi** (`3e87703`, `7f53b50`, `df1c13e`, `0d0bd51`, `c1b11f1`): Sanitasi potensi *formula injection* pada ekspor CSV, penguatan SSRF guard IPv6 & mapped-IPv4 berbasis `inet_pton()`, kewajiban `file` atau `source_url` di `StoreSourceRequest`, penyembunyian `storage_path` dari `SourceResource`, dan penghapusan key `token_hash` dari `ShareResource`.
- **Standardisasi Audit Log Resource** (`554cf69`, `3e48717`): Pembuatan `AuditLogResource` (termasuk metadata `actor` yang aman nullable) dan integrasinya pada `Admin\AuditLogController`.

📅 **Minggu 3 (14 Desember 2026 - 20 Desember 2026)**

- **Ketahanan AI & Retry Otomatis** (`9f4e951`): Penambahan mekanisme retry otomatis yang dapat dikonfigurasi (`AI_MAX_RETRIES`) pada `OpenAiSummarizer` untuk kegagalan jaringan, HTTP `429`, dan `5xx`.
- **Ekstraksi FormRequest Admin** (`39fecc1`, `c7bfc66`): Pemindahan validasi inline pada seluruh controller admin ke class `StoreAdminUserRequest`, `UpdateAdminUserRequest`, `UpdateAdminSourceRequest`, `UpdateAdminAnalysisRequest`, `UpdateAdminReportRequest`, dan `UpdateAdminShareRequest`.
- **Kelengkapan Payload & Fitur API** (`95b95c2`, `15ac080`, `938dccd`, `cd6aaf4`): Penambahan `created_at` pada `UserResource`, dukungan `label` kustom di `StoreAnalysisRequest`, filter rentang tanggal `from`/`to` pada audit logs admin, dan metadata tambahan (`documentation`, `timestamp`) di `GET /api/v1`.
- **Refactor & Kebersihan Kode** (`9d2e305`, `90e40cf`, `0215d4c`, `633fb97`): Penghapusan blok `try/catch HttpResponseException` redundan, pembersihan parameter dependency injection tak terpakai, penghapusan duplikasi `withMiddleware()` di `bootstrap/app.php`, serta duplikasi `APP_URL` di `.env.example`.

📅 **Minggu 4 (21 Desember 2026 - 27 Desember 2026)**

- **Kompatibilitas Guzzle 8 & Tipe Data** (`a979ceb`): Perbaikan pemeriksaan `instanceof ResponseException` pada `OpenAiSummarizer` untuk kompatibilitas Guzzle 8 serta penambahan PHPDoc iterable type agar seluruh file baru lulus PHPStan level 7 dengan 0 error.
- **Pengujian Fitur Inti & Keamanan** (`ab45c36`, `be9982d`, `7e6f12a`, `eadea2a`, `3e7306e`, `ed61d62`): Penambahan `HistoryTest`, test composite keys & requeue analisis, test XLSX entitas XML/sparse columns & penyembunyian `storage_path`, sanitasi CSV & format ekspor tidak valid, test admin hapus share/update analisis/filter audit log, serta `ApiContractTest` untuk respons `405` dan root metadata.
- **Pengujian Unit & Auth Lanjutan** (`d18323b`, `49dd176`, `962206f`, `a7c1109`, `12173b8`, `f984a09`): Penambahan `JwtServiceTest`, perluasan `SsrfGuardTest` untuk IPv6 & mapped private addresses, penambahan `OpenAiSummarizerTest`, test filter status share & absennya `token_hash`, verifikasi audit log `login.failed` & penolakan refresh akun non-aktif, serta penyelarasan fixture test (`118/118 passed`).

📅 **Minggu 5 (28 Desember 2026 - 31 Desember 2026)**

- **Sinkronisasi Spesifikasi OpenAPI 3** (`7c7d2fd`, `70a3705`, `301d47b`): Penyelarasan schema resource dengan implementasi aktual, dokumentasi endpoint `/`, respons `Problem405`, query parameter filter, dan skema `requestBody` pada endpoint update & admin.
- **Laporan Audit & Dokumentasi Arsitektur** (`cd27957`, `f0e3a75`): Penyusunan laporan audit progres API lengkap di `docs/API_AUDIT.md` dan dokumentasi arsitektur serta desain keamanan sistem di `docs/ARCHITECTURE.md`.
- **Pembaruan Dokumentasi README** (`1d0517b`, `18a8a69`, `ebfa8df`, `c327ecb`): Pembaruan ringkasan sistem, hasil audit progres API, matriks endpoint, panduan setup lokal & tabel `.env`, contoh alur `curl`, kontrol keamanan, serta linimasa mingguan dari riwayat git.
- **Penyelarasan Penuh ke PRD Backend v0.1 & SRS Mobile v0.1** (`28e355b`, `6fdd5c2`, `07a9ec1`, `2d44f8d`, `f4386ef`, `833bcd0`): Penambahan dokumen `docs/PRD_Backend_Adoublee.md`, audit ulang kesesuaian PRD & SRS, penyelarasan `docs/ARCHITECTURE.md`, `openapi.yaml`, serta pembaruan `README.md`.
- **Implementasi Penuh Backend Sesuai SRS v0.1 Terbaru** (`9b21529`, `03f25c4`, `e87d96a`, `fe380e5`, `7082a85`, `f67bde6`, `bc850e2`, `ec10952`): Penyelarasan batas `5 MB` / `5.000` baris / `30` kolom / `100 MB` XLSX / timeout `10s` & kuota AI WIB (`10/user`, `200 global`, `8/menit`), migrasi `ai_status`/`ai_error`/`ai_retry_after_at` & flag `ai_generated`, 9 kode error RFC 7807 SRS Bag. 4.4 + `retry_after`, implementasi `DELETE /me` & `POST /me/password`, validasi `SOURCE_NOT_PUBLIC` (`accounts.google.com`/`Content-Type`/HTML), pemisahan job `DetectDuplicates` & `SummarizeReport`, endpoint `GET /public/shares/{token}/groups`, serta perluasan test Pest (`125/125 passed`, `554 assertions`).
- **Finalisasi Dokumentasi Pasca-Implementasi SRS v0.1** (`5a16982`, `c055756`, `13183e9`, `f247dea`, `0fa23a6`): Pembersihan & penyelarasan penuh `docs/PRD_Backend_Adoublee.md`, `openapi.yaml` (`38` paths), `docs/API_AUDIT.md` (`96.5%`), `docs/ARCHITECTURE.md`, dan `README.md`.
- **Migrasi Default ke MySQL 8 & Seeder Demo Idempoten** (`6915787`, `549a066`, `d5b0c12`, `f319c5c`, `e7a9f3e`): Perubahan default koneksi database ke MySQL 8 (`adoublee`) pada `.env.example` & `config/database.php` (CI tetap memakai SQLite), penambahan `DemoSeeder` lengkap & idempoten beserta berkas CSV nyata di disk `private` dan token share demo, `SeederTest` (`134/134 passed`, `698 assertions`), serta pembaruan panduan setup MySQL & akun demo di `README.md`.
- **Akses Monitoring Admin & Perkayaan Seeder Grafik 45 Hari** (`3451a77`, `dc89985`): Pembukaan akses baca lintas pengguna bagi peran `admin` pada method `index()` di `ConfigService`, `AnalysisService`, `ReportService`, dan `ShareService` untuk kebutuhan monitoring/pemantauan (disertai test di `AdminTest`), serta perkayaan `DemoSeeder` dengan dataset *time-series* 45 hari (`8` user, `16` source, `10` config, `36` analisis, `29` laporan, `85` grup duplikat, `10` share, `28` audit log) dan pembaruan `SeederTest`.
- **Perbaikan Google Sheets, Frontend Inertia & Sampel AI** (`8f3bcec`, `5cae1bc`, `c937af0`, `6efdf57`, `a6db5b1`): Penggunaan folder temp writable di `SourceService`/`AnalysisService`, perbaikan URL ekspor CSV Google Sheets tanpa `gid=0` default, migrasi antarmuka web dashboard ke Inertia, peningkatan `max_tokens` ringkasan Gemini, serta prioritas baris duplikat aktual pada sampel AI.
- **Deteksi Hybrid Near-Duplicate, Verifikasi AI & Konteks Analisis** (`7ca0919`): Migrasi kolom `analyses.context`, `report_groups.match_type`, dan `report_groups.reason`, detektor kandidat kemiripan TF-IDF *cosine similarity* + fallback string pendek di `AnalysisService`, verifikasi JSON terstruktur Gemini (`max_tokens: 8192`) dengan validasi anti-halusinasi nomor baris, serta dukungan kolom `match_type`/`reason` di API & ekspor CSV (`140/140 passed`).
- **Deployment Produksi Wasmer Edge `v0.1.1`** (`fdc651e`, `90f5ec5`): Konfigurasi `app.yaml`, persistent volume `adoublee-storage` (`100 GB`), pengerasan `QUEUE_CONNECTION=sync` agar kegagalan deteksi tetap mengembalikan `202` (`status: failed`), fallback temp ke `/tmp`, dukungan fallback `DB_NAME` untuk MySQL/PostgreSQL, `max_execution_time=90`, `WasmerReadinessTest` (**143/143 passed**, `961 assertions`), serta verifikasi live di `https://adoublee.wasmer.app/api/v1/`.

---

## 5. Keamanan, Privasi, Pengujian Otomatis & Standar Kualitas Kode

### Kontrol Keamanan Utama

- **JWT & Token Lifecycle**: penandatanganan HMAC-SHA256 constant-time (`hash_equals`), rotasi refresh token (SHA-256 hash di DB), serta blacklist `jti` di cache saat logout.
- **SSRF Guard IPv4 & IPv6**: validasi skema `https://`, maksimal 3 redirect hop, serta pemblokiran IP privat/loopback/link-local/ULA/multicast/mapped-IPv4 melalui `inet_pton()`.
- **Proteksi Data Internal**: `storage_path` disembunyikan dari `SourceResource`; `token_hash` dihilangkan dari `ShareResource`; plain share token (min 128 bit) hanya ditampilkan sekali saat pembuatan.
- **Sanitasi Ekspor CSV**: mencegah formula injection pada sel CSV yang diawali `=`, `+`, `-`, `@`, tab, atau carriage return.
- **Isolasi Tenant**: `authorizeOr404()` mengembalikan `404` untuk resource milik pengguna lain.
- **Kode Error Standar RFC 7807 (SRS Bag. 4.4)**: seluruh respons `application/problem+json` menyertakan kolom `code` (`VALIDATION_FAILED`, `SOURCE_NOT_PUBLIC`, `SOURCE_UNSUPPORTED`, `SOURCE_LIMIT`, `AI_CONSENT_REQUIRED`, `AI_QUOTA_EXCEEDED` + `retry_after` dari endpoint retry, `SHARE_NOT_AVAILABLE`, `AUTH_FAILED`, dan `CONFLICT`). *`AI_UNAVAILABLE` tidak dikembalikan secara sinkron di v0.1; kegagalan AI di worker dibaca via `GET /api/v1/analyses/{id}`.*

### Disclaimer AI & Outline Kebijakan Privasi (SRS Bag. 6)

- Setiap ringkasan AI wajib diberi label bahwa **dibuat oleh AI dan dapat mengandung kesalahan** (`REQ-ANA-08`, `REQ-SAF-03`).
- Ringkasan 7 poin kebijakan privasi wajib:
  1. Data yang dikumpulkan: nama, email, hash kata sandi, berkas/tautan, konfigurasi, dan hasil analisis.
  2. Data ke Gemini API: hanya statistik + maksimal 20 baris contoh setelah persetujuan eksplisit (tidak pernah berkas mentah).
  3. Ketentuan tier gratis Gemini: Google dapat memakai data permintaan untuk meningkatkan produknya; pengguna dapat berhenti memakai AI kapan saja.
  4. Retensi: disimpan selama akun aktif, dihapus permanen (termasuk berkas) saat akun dihapus.
  5. Hak pengguna: ubah nama, ganti kata sandi, dan hapus akun dari menu Profil.
  6. Keamanan: HTTPS, hash kata sandi, access token 15 menit, refresh token 30 hari, tautan bagikan bertoken acak.
  7. Kontak: email pengembang (dilengkapi sebelum demo/publikasi).

### Menjalankan Pengujian & Quality Gates

```bash
# Test suite Pest (143 tests, 961 assertions — 100% PASS)
php artisan test

# Pemeriksaan gaya kode Laravel Pint (PASS — 0 issues)
php vendor/bin/pint --test

# Static analysis PHPStan Level 7
# Catatan: file baru & modifikasi inti Desember = 0 errors;
# masih terdapat backlog anotasi tipe pada file warisan (~193 temuan).
php vendor/bin/phpstan analyse --memory-limit=1G
```

### Dokumentasi Terkait

- [`docs/PRD_Backend_Adoublee.md`](./docs/PRD_Backend_Adoublee.md) — PRD Backend v0.1 (`PRD-ADOUBLEE-API v0.1`)
- [`openapi.yaml`](./openapi.yaml) — Spesifikasi OpenAPI 3.0.3 (selaras PRD & SRS v0.1)
- [`docs/API_AUDIT.md`](./docs/API_AUDIT.md) — Laporan audit progres & daftar gap PRD/SRS v0.1
- [`docs/ARCHITECTURE.md`](./docs/ARCHITECTURE.md) — Arsitektur sistem, keamanan & privasi
