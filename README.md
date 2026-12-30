# Adoublee REST API

REST API berbasis **Laravel 13** dan target basis data **MySQL 8** yang melayani **Aplikasi Mobile Android Adoublee** (**Kotlin + Jetpack Compose**, peran *Pengguna* dan *Tamu*) serta antarmuka **Admin** untuk mendeteksi duplikasi data tabular (CSV, XLSX, dan tautan HTTPS / Google Sheets) dengan normalisasi kolom kunci, ringkasan AI opsional (**Gemini Flash** / OpenAI), dan tautan berbagi publik hanya-baca.

Dokumen acuan resmi:
- **PRD Backend**: [`docs/PRD_Backend_Adoublee.md`](./docs/PRD_Backend_Adoublee.md) (`PRD-ADOUBLEE-API v0.1`, 31 Desember 2026)
- **SRS Mobile Android**: `SRS_MOBILE_APP.md` (`SRS-ADOUBLEE-v0.1`, 28 November 2026)

*(Repositori ini juga menyertakan antarmuka web pendamping berbasis **Livewire 4 SFC** di luar cakupan wajib PRD API & SRS Android v0.1.)*

---

## 1. Ringkasan Sistem & Hasil Audit Progres API

Berdasarkan audit menyeluruh per **31 Desember 2026** mengacu pada **PRD-ADOUBLEE-API v0.1** dan **SRS-ADOUBLEE-v0.1**:

- **Kesesuaian Penuh terhadap PRD & SRS v0.1**: **85.05% (~85.1%)**
- **Kestabilan & Kualitas Kode Eksisting**: **97.5%** (**118/118** Pest tests PASS, **495 assertions**, Pint PASS, PHPStan level 7 pada file baru Desember **0 errors**; sisa ~193 backlog anotasi tipe pada file warisan)

| No | Domain Audit (PRD / SRS v0.1) | Bobot | Skor Kesesuaian | Kontribusi |
|---|---|---:|---:|---:|
| 1 | Skema Database & Model Data (PRD Bag. 7) | 10% | 88.0% | 8.80% |
| 2 | Autentikasi JWT & Akun (PRD Bag. 6, 9; SRS 3.1, 3.7) | 15% | 80.0% | 12.00% |
| 3 | Sumber Data & Validasi Tautan (PRD Bag. 8; SRS 3.2) | 15% | 75.0% | 11.25% |
| 4 | Analisis Asinkron & Integrasi AI (PRD Bag. 5, 8; SRS 3.3) | 15% | 70.0% | 10.50% |
| 5 | Laporan, Konfigurasi, Tautan Bagikan & Tamu (SRS 3.4–3.6, 3.8) | 15% | 98.0% | 14.70% |
| 6 | Admin API & Audit Logs (PRD Bag. 3, 6) | 10% | 98.0% | 9.80% |
| 7 | Keamanan Error RFC 7807 & Testing/CI (PRD Bag. 9, 10) | 10% | 80.0% | 8.00% |
| 8 | Dokumentasi & Kontrak OpenAPI 3 (PRD Bag. 10) | 10% | 100.0% | 10.00% |
| | **Total Tertimbang** | **100%** | — | **85.05%** |

**Ringkasan gap utama yang masih pending di kode (`GAP-01` s.d. `GAP-10`)**: endpoint `DELETE /me` & `POST /me/password`, pemisahan 2 job (`DetectDuplicates` + `SummarizeReport`) beserta kolom `ai_status`/`ai_error`, field `code` & `retry_after` pada error RFC 7807, penyelarasan batas config (5 MB / 5.000 baris / 30 kolom / 100 MB XLSX / timeout 10s / kuota AI 10 user + 200 global WIB + 8/menit), validasi `Content-Type` & blokir `accounts.google.com` (`SOURCE_NOT_PUBLIC`), `ai_consent` ulang saat `config_id` berubah, pagination 50 item/halaman pada share publik, serta evaluasi paket `PHP-Open-Source-Saver/jwt-auth` dan uji **Wasmer edge**.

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
- **Service & Job**: Logika bisnis berada di `app/Services/*`. Saat ini analisis dijalankan oleh 1 job `ProcessAnalysis` (`$tries = 2`, `$backoff = 5` detik); PRD v0.1 menargetkan pemisahan menjadi `DetectDuplicates` dan `SummarizeReport` dengan `ai_status` / `ai_error` terpisah.
- **Error Format**: Menggunakan **RFC 7807** (`application/problem+json`) melalui `App\Http\Support\ApiProblem` *(penambahan field `code` dan `retry_after` sesuai PRD/SRS masuk backlog `GAP-04`)*.
- **Web UI Pendamping**: Antarmuka web **Livewire 4 SFC** tersedia sebagai bonus pendamping; antarmuka admin web berada pada dokumen terpisah dalam PRD v0.1.

Detail arsitektur & keamanan tersedia di [`docs/ARCHITECTURE.md`](./docs/ARCHITECTURE.md).

### Matriks Endpoint REST API (`/api/v1`)

| Kelompok | Endpoint | Status Implementasi | Keterangan |
|---|---|---|---|
| **Root / Health** | `GET /` | Tersedia | Metadata API (`name`, `version`, `status`, `documentation`, `timestamp`) |
| **Auth** | `POST /auth/register`, `POST /auth/login`, `POST /auth/refresh`, `POST /auth/logout` | Tersedia | Registrasi, login (lockout 5x/15m), rotasi refresh token, logout + blacklist JWT |
| **Profil** | `GET /me`, `PATCH /me` | Tersedia | Ambil & perbarui nama profil pengguna |
| **Akun (Target v0.1)** | `DELETE /me`, `POST /me/password` | Pending (PRD/SRS) | Hapus akun permanen (`409` bila ada analisis aktif) & ganti kata sandi (`GAP-01`, `GAP-02`) |
| **Riwayat** | `GET /history`, `DELETE /history/{analysis}` | Tersedia | Daftar riwayat analisis & soft-hide (`hidden_at`) tanpa menghapus laporan |
| **Sources** | `GET/POST /sources`, `GET/PATCH/DELETE /sources/{source}` | Tersedia (sebagian) | Unggah CSV/XLSX atau tautan HTTPS/Google Sheets + SSRF IPv4/IPv6 *(cek `Content-Type`/`SOURCE_NOT_PUBLIC`/100 MB XLSX masih pending, `GAP-07`)* |
| **Configs** | `GET/POST /configs`, `GET/PATCH/DELETE /configs/{config}` | Tersedia | Konfigurasi kolom kunci (tunggal/gabungan) dan normalisasi trim/lowercase |
| **Analyses** | `GET/POST /analyses`, `GET/PATCH/DELETE /analyses/{analysis}`, `POST /analyses/{analysis}/retry` | Tersedia (sebagian) | Analisis asinkron (`202`), label kustom, requeue, retry gagal *(split 2 job, `ai_status`, `ai_consent` ulang saat ubah config & retry AI saja masih pending, `GAP-03`, `GAP-08`)* |
| **Reports** | `GET /reports`, `GET/PATCH/DELETE /reports/{report}`, `GET /reports/{report}/groups`, `GET /reports/{report}/export?format=csv` | Tersedia | Ringkasan, catatan, pagination grup, ekspor CSV aman dari formula injection |
| **Shares** | `GET/POST /shares`, `GET/PATCH /shares/{share}`, `POST /shares/{share}/revoke` | Tersedia | Tautan publik 1/7/30 hari, token SHA-256 sekali tampil, filter `status` |
| **Publik** | `GET /public/shares/{token}` | Tersedia (sebagian) | Akses tanpa auth (`60/menit/IP`), `404` identik *(pagination maks 50 item/halaman `REQ-TMU-04` masih pending, `GAP-09`)* |
| **Admin** | `admin/users` (+ `toggle-active`), `admin/sources`, `admin/analyses`, `admin/reports`, `admin/shares` (+ `revoke`, `DELETE`), `GET /admin/audit-logs` | Tersedia | Manajemen lintas pengguna & audit log dengan filter `action`, `actor_id`, `from`, `to` |

Spesifikasi lengkap tersedia di [`openapi.yaml`](./openapi.yaml).

---

## 3. Setup Lokal, Konfigurasi Environment & Contoh Alur `curl`

### Persyaratan

- PHP >= 8.3 (ekstensi `zip`, `mbstring`, `pdo_sqlite` / `pdo_mysql`)
- Composer
- Node.js & npm (untuk build aset Livewire 4 / Tailwind)
- SQLite / MySQL / PostgreSQL

### Langkah Instalasi

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
```

Kredensial admin awal dibaca dari variabel environment `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` di `.env` (default `.env.example`: `admin@example.com`).

### Variabel Environment Penting (Default Kode vs Target PRD/SRS v0.1)

| Variabel | Default Kode Saat Ini | Target PRD / SRS v0.1 | Keterangan |
|---|---|---|---|
| `JWT_SECRET` | `""` | Wajib diset | Secret penandatangan token JWT HS256 |
| `JWT_ACCESS_TTL_MINUTES` | `15` | `15` | Masa berlaku access token (menit) |
| `JWT_REFRESH_TTL_DAYS` | `30` | `30` | Masa berlaku refresh token (hari) |
| `AI_PROVIDER` | `openai` | `gemini` | `gemini`, `openai`, atau `fake` (testing) |
| `AI_BASE_URL` | `https://api.openai.com/v1` | Gemini endpoint | Endpoint OpenAI-compatible |
| `AI_API_KEY` | `""` | Wajib diset | API key penyedia AI (hanya di server) |
| `AI_MODEL` | `gpt-4o-mini` | Model Flash | Model AI (`gemini-2.5-flash` bila `AI_PROVIDER=gemini`) |
| `AI_TIMEOUT_SECONDS` | `30` | `30` | Timeout permintaan HTTP ke provider AI |
| `AI_MAX_RETRIES` | `1` | `1` | Jumlah retry otomatis pada error jaringan / HTTP `429` / `5xx` |
| `AI_REQUESTS_PER_USER_PER_DAY` | `20` | **`10`** (+ **200 global/WIB**, **8/menit**) | Kuota permintaan AI per user/hari |
| `AI_SAMPLE_ROWS` | `20` | `20` | Maksimal baris sampel yang dikirim ke AI |
| `MAX_UPLOAD_SIZE_KB` | `10240` (10 MB) | **`5120` (5 MB)** | Batas unggahan berkas & respons tautan |
| `MAX_ROWS` | `10000` | **`5000`** | Batas maksimal baris data |
| `MAX_COLUMNS` | `50` | **`30`** | Batas maksimal kolom data |
| `MAX_SHARE_GROUPS` | `500` | Pagination maks **`50`/hal** | Batas grup duplikat pada respons share publik |
| `LOGIN_FAILURE_LIMIT` | `5` | `5` | Batas gagal login per email/IP |
| `LOGIN_FAILURE_DECAY_MINUTES` | `15` | `15` | Jendela waktu lockout login (menit) |
| `PUBLIC_SHARE_RATE_LIMIT` | `60` | `60` | Batas akses share publik per menit/IP |

### Menjalankan Server, Queue Worker & Catatan Deployment

```bash
php artisan serve
php artisan queue:work
```

- **Target Produksi (PRD Bag. 1, 8, 12)**: basis data **MySQL 8** dan deployment **Wasmer edge**.
- **Catatan Worker**: dukungan proses latar belakang (`queue:work`) dan koneksi MySQL 8 di Wasmer edge perlu diverifikasi pada **Fase 0**. Bila runtime edge tidak mendukung worker terus-menerus, jalankan `php artisan queue:work` di host terpisah (mis. VPS kecil).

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
- **Penyelarasan Penuh ke PRD Backend v0.1 & SRS Mobile v0.1** (`4ce5fe5`, `f980e00`, `4108762`, `b597486`, `883e386`): Penambahan dokumen `docs/PRD_Backend_Adoublee.md`, audit ulang kesesuaian PRD & SRS (`85.1%` / 10 daftar gap eksplisit), penyelarasan `docs/ARCHITECTURE.md` (konteks Android Compose, 2-job target, katalog RFC 7807 `code`, Wasmer edge, privasi 7 poin), `openapi.yaml` (`DELETE /me`, `POST /me/password`, `Problem.code`, `retry_after`, `ai_status`/`ai_error`, `Problem503`), serta pembaruan `README.md`.

---

## 5. Keamanan, Privasi, Pengujian Otomatis & Standar Kualitas Kode

### Kontrol Keamanan Utama

- **JWT & Token Lifecycle**: penandatanganan HMAC-SHA256 constant-time (`hash_equals`), rotasi refresh token (SHA-256 hash di DB), serta blacklist `jti` di cache saat logout.
- **SSRF Guard IPv4 & IPv6**: validasi skema `https://`, maksimal 3 redirect hop, serta pemblokiran IP privat/loopback/link-local/ULA/multicast/mapped-IPv4 melalui `inet_pton()`.
- **Proteksi Data Internal**: `storage_path` disembunyikan dari `SourceResource`; `token_hash` dihilangkan dari `ShareResource`; plain share token (min 128 bit) hanya ditampilkan sekali saat pembuatan.
- **Sanitasi Ekspor CSV**: mencegah formula injection pada sel CSV yang diawali `=`, `+`, `-`, `@`, tab, atau carriage return.
- **Isolasi Tenant**: `authorizeOr404()` mengembalikan `404` untuk resource milik pengguna lain.
- **Kode Error Standar RFC 7807 (Target PRD Bag. 9 & SRS Bag. 4.4)**: seluruh respons `application/problem+json` ditargetkan menyertakan kolom `code` (`VALIDATION_FAILED`, `SOURCE_NOT_PUBLIC`, `SOURCE_UNSUPPORTED`, `SOURCE_LIMIT`, `AI_CONSENT_REQUIRED`, `AI_QUOTA_EXCEEDED` + `retry_after`, `AI_UNAVAILABLE`, dan `CONFLICT`). *(Saat ini `code` dan `retry_after` masuk backlog `GAP-04`.)*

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
# Test suite Pest (118 tests, 495 assertions — 100% PASS)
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
