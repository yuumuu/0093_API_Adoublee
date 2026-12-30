# Adoublee REST API

REST API berbasis **Laravel 13** (dilengkapi antarmuka web **Livewire 4 SFC**) untuk mendeteksi duplikasi data tabular (CSV, XLSX, dan tautan HTTPS / Google Sheets) dengan normalisasi kolom kunci tunggal maupun gabungan, ringkasan AI opsional (OpenAI / Gemini), tautan berbagi publik, serta kontrol akses pengguna dan admin berbasis JWT HS256.

---

## 1. Ringkasan Sistem & Hasil Audit Progres API

Berdasarkan audit menyeluruh per **30 Desember 2026** terhadap rute, controller, service, job, keamanan, pengujian otomatis, static analysis, dan dokumentasi:

- **Progres Sebelum Perbaikan (Baseline Awal)**: **88.9%** (~89%)
- **Progres Setelah Audit & Perbaikan Desember 2026**: **97.5%**
- **Sisa 2.5%**: hutang anotasi tipe **PHPStan level 7** pada file warisan (~193 temuan `missingType.return` / `missingType.iterableValue` pada file lama; seluruh file baru & modifikasi inti Desember = **0 error**) serta kesiapan infrastruktur operasional produksi (Redis/Horizon terkelola, observability/APM, dan deployment infra).

| Domain Audit | Bobot | Skor Awal | Skor Akhir |
|---|---:|---:|---:|
| Skema Database, Migrasi, Factory & Seeder | 10% | 100.0% | 100.0% |
| Autentikasi JWT & Keamanan Dasar | 15% | 93.0% | 100.0% |
| Endpoint User API v1 | 25% | 88.0% | 99.0% |
| Endpoint Admin API & Audit Logs | 15% | 82.0% | 99.0% |
| Pemrosesan Asinkron & Integrasi AI | 10% | 88.0% | 98.0% |
| Automated Testing, Static Analysis & CI/CD | 15% | 87.0% | 88.0% |
| Dokumentasi & Kontrak OpenAPI 3 | 10% | 80.0% | 100.0% |
| **Total Tertimbang** | **100%** | **88.9%** | **97.5%** |

Laporan audit lengkap beserta daftar temuan (`AUD-01` s.d. `AUD-16`) tersedia di [`docs/API_AUDIT.md`](./docs/API_AUDIT.md).

---

## 2. Arsitektur, Fitur Utama & Daftar Endpoint

### Arsitektur Singkat

- **Guard & Policy**: `JwtGuard` + `JwtService` (HS256, `jti` blacklist saat logout, refresh token rotation SHA-256) dengan `Gate::before` untuk bypass admin, serta `scopeOwned()` / `authorizeOr404()` agar resource milik pengguna lain selalu mengembalikan `404`.
- **Service & Job**: Logika bisnis berada di `app/Services/*`, sedangkan deteksi duplikasi dan ringkasan AI berjalan asinkron melalui `ProcessAnalysis` job (`$tries = 2`, `$backoff = 5` detik).
- **Error Format**: Seluruh error API menggunakan standar **RFC 7807** (`application/problem+json`) melalui `App\Http\Support\ApiProblem`.
- **Web UI Pendamping**: Tersedia halaman **Livewire 4 Single-File Components** untuk Dashboard, Sources, Configs, Analyses, Reports, Shares, Public Share Viewer, dan panel Admin.

Detail arsitektur & keamanan tersedia di [`docs/ARCHITECTURE.md`](./docs/ARCHITECTURE.md).

### Matriks Endpoint REST API (`/api/v1`)

| Kelompok | Endpoint | Keterangan |
|---|---|---|
| **Root / Health** | `GET /` | Status dan metadata API (`name`, `version`, `status`, `documentation`, `timestamp`) |
| **Auth** | `POST /auth/register`, `POST /auth/login`, `POST /auth/refresh`, `POST /auth/logout` | Registrasi, login (rate limit + lockout), rotasi refresh token, logout + blacklist JWT |
| **Profil & Riwayat** | `GET/PATCH /me`, `GET /history`, `DELETE /history/{analysis}` | Profil pengguna saat ini dan riwayat analisis dengan soft-hide (`hidden_at`) |
| **Sources** | `GET/POST /sources`, `GET/PATCH/DELETE /sources/{source}` | Unggah CSV/XLSX atau tautan HTTPS/Google Sheets (SSRF guard IPv4/IPv6) |
| **Configs** | `GET/POST /configs`, `GET/PATCH/DELETE /configs/{config}` | Konfigurasi kolom kunci (tunggal/gabungan) dan normalisasi trim/lowercase |
| **Analyses** | `GET/POST /analyses`, `GET/PATCH/DELETE /analyses/{analysis}`, `POST /analyses/{analysis}/retry` | Eksekusi job analisis asinkron (`202`), label kustom, requeue saat config berubah, retry |
| **Reports** | `GET /reports`, `GET/PATCH/DELETE /reports/{report}`, `GET /reports/{report}/groups`, `GET /reports/{report}/export?format=csv` | Laporan duplikasi, pagination grup, ekspor CSV aman dari formula injection |
| **Shares** | `GET/POST /shares`, `GET/PATCH /shares/{share}`, `POST /shares/{share}/revoke` | Tautan berbagi publik (plain token sekali tampil, filter `status=active,expired,revoked`) |
| **Publik** | `GET /public/shares/{token}` | Akses laporan publik tanpa auth (rate limit per IP dari `PUBLIC_SHARE_RATE_LIMIT`) |
| **Admin** | `admin/users` (+ `toggle-active`), `admin/sources`, `admin/analyses`, `admin/reports`, `admin/shares` (+ `revoke`, `DELETE`), `GET /admin/audit-logs` | Manajemen penuh lintas pengguna & catatan audit dengan filter `action`, `actor_id`, `from`, `to` |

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

### Variabel Environment Penting

| Variabel | Default | Keterangan |
|---|---|---|
| `JWT_SECRET` | `""` | Secret penandatangan token JWT HS256 |
| `JWT_ACCESS_TTL_MINUTES` | `15` | Masa berlaku access token (menit) |
| `JWT_REFRESH_TTL_DAYS` | `30` | Masa berlaku refresh token (hari) |
| `AI_PROVIDER` | `openai` | `gemini`, `openai`, atau `fake` (testing) |
| `AI_BASE_URL` | `https://api.openai.com/v1` | Endpoint OpenAI-compatible (otomatis ke Gemini bila `AI_PROVIDER=gemini`) |
| `AI_API_KEY` | `""` | API key penyedia AI |
| `AI_MODEL` | `gpt-4o-mini` | Model AI (otomatis `gemini-2.5-flash` bila `AI_PROVIDER=gemini`) |
| `AI_TIMEOUT_SECONDS` | `30` | Timeout permintaan HTTP ke provider AI |
| `AI_MAX_RETRIES` | `1` | Jumlah retry otomatis pada error jaringan / HTTP `429` / `5xx` |
| `AI_REQUESTS_PER_USER_PER_DAY` | `20` | Kuota permintaan AI per user/hari |
| `AI_SAMPLE_ROWS` | `20` | Maksimal baris sampel yang dikirim ke AI |
| `MAX_UPLOAD_SIZE_KB` | `10240` | Batas unggahan berkas (10 MB) |
| `MAX_ROWS` | `10000` | Batas maksimal baris data |
| `MAX_COLUMNS` | `50` | Batas maksimal kolom data |
| `MAX_SHARE_GROUPS` | `500` | Maksimal grup duplikat pada respons share publik |
| `LOGIN_FAILURE_LIMIT` | `5` | Batas gagal login per email/IP |
| `LOGIN_FAILURE_DECAY_MINUTES` | `15` | Jendela waktu lockout login (menit) |
| `PUBLIC_SHARE_RATE_LIMIT` | `60` | Batas akses share publik per menit/IP |

### Menjalankan Server & Queue Worker

```bash
php artisan serve
php artisan queue:work
```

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

📅 **Minggu 5 (28 Desember 2026 - 30 Desember 2026)**

- **Sinkronisasi Spesifikasi OpenAPI 3** (`7c7d2fd`, `70a3705`, `301d47b`): Penyelarasan schema resource dengan implementasi aktual, dokumentasi endpoint `/`, respons `Problem405`, query parameter filter, dan skema `requestBody` pada endpoint update & admin.
- **Laporan Audit & Dokumentasi Arsitektur** (`cd27957`, `f0e3a75`): Penyusunan laporan audit progres API lengkap di `docs/API_AUDIT.md` dan dokumentasi arsitektur serta desain keamanan sistem di `docs/ARCHITECTURE.md`.
- **Pembaruan Dokumentasi README** (`1d0517b`, `18a8a69`, `ebfa8df`): Pembaruan ringkasan sistem, hasil audit progres API, matriks endpoint, panduan setup lokal & tabel `.env`, contoh alur `curl`, kontrol keamanan, serta linimasa mingguan dari riwayat git.

---

## 5. Keamanan, Pengujian Otomatis & Standar Kualitas Kode

### Kontrol Keamanan Utama

- **JWT HS256 & Token Lifecycle**: penandatanganan HMAC-SHA256 constant-time (`hash_equals`), rotasi refresh token (SHA-256 hash di DB), serta blacklist `jti` di cache saat logout.
- **SSRF Guard IPv4 & IPv6**: validasi skema `https://`, maksimal 3 redirect hop, serta pemblokiran IP privat/loopback/link-local/ULA/multicast/mapped-IPv4 melalui `inet_pton()`.
- **Proteksi Data Internal**: `storage_path` disembunyikan dari `SourceResource`; `token_hash` dihilangkan dari `ShareResource`; plain share token hanya ditampilkan sekali saat pembuatan.
- **Sanitasi Ekspor CSV**: mencegah formula injection pada sel CSV yang diawali `=`, `+`, `-`, `@`, tab, atau carriage return.
- **Isolasi Tenant**: `authorizeOr404()` mengembalikan `404` untuk resource milik pengguna lain.
- **Standarisasi RFC 7807**: seluruh error API (`401`, `403`, `404`, `405`, `409`, `422`, `429`) menggunakan format `application/problem+json`.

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

- [`openapi.yaml`](./openapi.yaml) — Spesifikasi OpenAPI 3.0.3 lengkap
- [`docs/API_AUDIT.md`](./docs/API_AUDIT.md) — Laporan audit progres API & status temuan
- [`docs/ARCHITECTURE.md`](./docs/ARCHITECTURE.md) — Arsitektur sistem & desain keamanan
