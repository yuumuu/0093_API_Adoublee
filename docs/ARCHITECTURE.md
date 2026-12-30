# Arsitektur Sistem & Desain Keamanan — Adoublee REST API

Dokumen ini menggambarkan arsitektur **aktual yang telah diimplementasikan** dan diselaraskan dengan:
- **SRS Mobile Android**: `SRS_MOBILE_APP.md` (`SRS-ADOUBLEE-v0.1`, versi terbaru)
- **PRD Backend**: [`docs/PRD_Backend_Adoublee.md`](./PRD_Backend_Adoublee.md) (`PRD-ADOUBLEE-API v0.1`)

---

## 1. Konteks Ekosistem & Klien Utama

- **Backend**: **Laravel 13** (**PHP 8.3+**) dengan target basis data **MySQL 8** (SQLite didukung untuk lokal/testing).
- **Klien Utama — Aplikasi Mobile Android**: Kotlin, Jetpack Compose + Material 3, Navigation Compose, MVVM (`StateFlow`), Retrofit, OkHttp, `kotlinx.serialization`, DataStore, dan Android Keystore (**tanpa Room**). Komunikasi via HTTPS (TLS 1.2+); HTTP cleartext hanya untuk debug emulator (`10.0.2.2`). Deep link Tamu: `adoublee://share/{token}`.
- **Antarmuka Web Pendamping**: Tersedia halaman **Livewire 4 SFC** opsional (`routes/web.php`) di luar cakupan wajib PRD API & SRS Android v0.1.

```text
HTTP Request (/api/v1/*)
  │
  ├─ Middleware (jwt.auth / jwt.admin / throttle:auth.login / throttle:public.shares)
  ├─ FormRequest Validation (app/Http/Requests/Api/V1/*)
  ├─ Controller (app/Http/Controllers/Api/V1/*)
  │    ├─ Authorization via Policy / authorizeOr404() (404 untuk data milik user lain)
  │    └─ AuditService::write() untuk tindakan admin, ubah password, & gagal login
  ├─ Service Layer (app/Services/*)
  │    └─ Business logic, SSRF/MIME/HTML guard, XLSX guard 100MB, ekspor CSV aman
  ├─ Queue Jobs (app/Jobs/DetectDuplicates.php -> app/Jobs/SummarizeReport.php)
  ├─ Eloquent Models & Migrations (MySQL 8 target; SQLite lokal/testing)
  └─ JsonResource / ApiProblem (RFC 7807 + 9 kode error terstruktur + retry_after)
```

---

## 2. Peran, Autentikasi JWT & Manajemen Akun

| Peran | Autentikasi | Hak Akses |
|---|---|---|
| **Admin** | JWT (`role: admin`) | Seluruh data lintas pengguna via `/api/v1/admin/*` dan `GET /api/v1/admin/audit-logs` |
| **Pengguna (`user`)** | JWT (`role: user`) | Hanya resource miliknya (`sources`, `configs`, `analyses`, `reports`, `shares`, `history`, `me`) |
| **Tamu (`guest`)** | Tanpa autentikasi | `GET /api/v1/`, `GET /api/v1/public/shares/{token}`, dan `GET /api/v1/public/shares/{token}/groups` |

- **JWT HS256**: `JwtService` + `JwtGuard` (access token 15 menit, refresh token 30 hari disimpan sebagai SHA-256 hash, rotasi sekali pakai, `jti` blacklist di cache saat logout, lockout login 5x/15 menit). *Catatan*: evaluasi migrasi ke `PHP-Open-Source-Saver/jwt-auth` dicatat di PRD Bag. 12.
- **`POST /api/v1/me/password`**: verifikasi `current_password`, update hash password, cabut refresh token lain (opsional pertahankan `current_refresh_token`), catat `user.password_updated`, respons `204`.
- **`DELETE /api/v1/me`**: verifikasi `password`, tolak `409 CONFLICT` jika ada analisis `queued`/`processing`, hapus seluruh berkas fisik di disk `private`, blacklist access token aktif, cabut refresh token, hapus akun permanen (cascade), respons `204`.

---

## 3. Pipeline Analisis Asinkron (2 Job) & Kuota AI WIB

1. `POST /api/v1/analyses` memvalidasi `source_id`, `config_id`, `ai_consent: true` (jika tidak → `422 AI_CONSENT_REQUIRED`), dan opsional `label`, lalu membuat record (`status: queued`, `ai_status: pending`) dan men-dispatch **`DetectDuplicates`** (`202 Accepted`).
2. **Job 1 — `DetectDuplicates`** (`$tries = 2`, `$backoff = 5` detik): membaca berkas/tautan, normalisasi kolom kunci, mengelompokkan duplikat (`key_value` gabungan `col1 | col2`), menyimpan `reports` + `report_groups` (`summary = null`), mengubah `status = done`, lalu men-dispatch **`SummarizeReport`**.
3. **Job 2 — `SummarizeReport`** (`$tries = 2`, `$backoff = 5` detik):
   - Memeriksa dan mengonsumsi **3 lapis kuota AI** zona waktu **`Asia/Jakarta` (WIB)**:
     - Per-user harian: **10** permintaan/hari
     - Global harian: **200** permintaan/hari
     - Global per-menit: **8** permintaan/menit
   - Jika kuota habis: set `ai_status = quota_exceeded`, `ai_error`, dan `ai_retry_after_at` (tidak menjadi HTTP 429 di worker).
   - Payload AI hanya statistik + sampel maks **20 baris** (berkas mentah tidak pernah dikirim).
   - Provider via `AiSummarizer` (Gemini Flash / OpenAI) dengan retry Guzzle 8 (`instanceof ResponseException`).
   - Jika sukses: simpan `summary` + `ai_model` pada `reports`, `ai_status = ok`, dan `ReportResource` / `publicShow` mengembalikan **`ai_generated: true`**.
   - Jika gagal: set `ai_status = failed` + `ai_error` (laporan deteksi tetap tersedia).
4. **Update & Retry**:
   - `PATCH /api/v1/analyses/{id}`: jika `config_id` berubah (non-admin), wajib `ai_consent: true` (selain itu `422 AI_CONSENT_REQUIRED`) lalu diantrikan ulang ke `DetectDuplicates`.
   - `POST /api/v1/analyses/{id}/retry`:
     - Bila `status = failed`: ulangi `DetectDuplicates` (`202`).
     - Bila `status = done` dan `ai_status = failed | quota_exceeded`: pre-check kuota tanpa konsumsi; bila habis balas **`429 AI_QUOTA_EXCEEDED`** disertai `retry_after` + header `Retry-After`; bila tersedia ulangi `SummarizeReport` (`202`) tanpa meminta persetujuan ulang.

---

## 4. Validasi Sumber Data, Batas Sistem & Pertahanan SSRF

| Parameter | Nilai Default Aktif (`config/adoublee.php`) |
|---|---|
| Ukuran berkas / respons tautan | **5 MB** (`5120 KB`) |
| Maksimum baris data | **5.000 baris** |
| Maksimum kolom | **30 kolom** |
| XLSX tidak terkompresi | **100 MB** (cek metadata ZIP sebelum parsing XML) |
| Timeout pengambilan tautan | **10 detik** |
| Kuota AI per user / global / menit | **10/hari** / **200/hari (WIB)** / **8/menit** |
| Timeout & retry AI | **30 detik**, `AI_MAX_RETRIES=1` |
| Pagination grup share publik | Maks **50 item/halaman** via `GET /public/shares/{token}/groups` |

- **SSRF & Tautan Publik (`SourceService`)**: hanya `https://`, maksimal 3 redirect hop, blokir `accounts.google.com` (`SOURCE_NOT_PUBLIC`), tolak HTTP 401/403 (`SOURCE_NOT_PUBLIC`), whitelist `Content-Type` (`text/csv`, `text/plain`, `application/csv`, `application/octet-stream`, `application/zip`, MIME XLSX), tolak `text/html` & body berawalan `<!doctype`/`<html` (`SOURCE_NOT_PUBLIC`), cek minimal 1 header + 1 baris data (`VALIDATION_FAILED`), serta blokir IPv4/IPv6 privat, loopback, link-local, ULA, multicast, dan mapped-IPv4 (`inet_pton`).
- **Sanitasi Ekspor CSV**: `ReportService::escapeCsvCell()` mencegah *formula injection* (`=`, `+`, `-`, `@`, `\t`, `\r`).
- **Privasi & Isolasi**: `authorizeOr404()` → `404` untuk resource user lain; `storage_path` dan `token_hash` tidak diekspos; token share publik invalid/kedaluwarsa/dicabut mengembalikan `404 SHARE_NOT_AVAILABLE` identik.

---

## 5. Katalog 9 Kode Error RFC 7807 (SRS Bag. 4.4)

| `code` | HTTP Status | Keterangan |
|---|---:|---|
| `VALIDATION_FAILED` | `422` | Validasi input gagal atau berkas hanya berisi header tanpa baris data |
| `SOURCE_NOT_PUBLIC` | `422` | Tautan privat, redirect ke `accounts.google.com`, atau respons berupa HTML |
| `SOURCE_UNSUPPORTED` | `422` | Ekstensi/MIME berkas atau `format` ekspor tidak didukung |
| `SOURCE_LIMIT` | `422` | Melebihi batas 5 MB, 5.000 baris, 30 kolom, atau 100 MB XLSX tidak terkompresi |
| `AI_CONSENT_REQUIRED` | `422` | `ai_consent` tidak dikirim/false saat membuat analisis atau mengganti `config_id` |
| `AI_QUOTA_EXCEEDED` | `429` | Kuota AI habis saat `POST /analyses/{id}/retry` (disertai `retry_after` & header `Retry-After`) |
| `SHARE_NOT_AVAILABLE` | `404` | Token tautan publik salah, kedaluwarsa, atau dicabut |
| `AUTH_FAILED` | `401` / `429` | Token tidak valid/expired/di-blacklist, salah kredensial, akun non-aktif, atau lockout login |
| `CONFLICT` | `409` | Konflik state (hapus sumber/akun saat analisis aktif, ubah/hapus saat `processing`, retry tidak valid, admin hapus/nonaktifkan diri sendiri) |

*`AI_UNAVAILABLE` tidak dikembalikan secara sinkron di v0.1; kegagalan AI di worker dibaca klien melalui `GET /api/v1/analyses/{id}`.*

---

## 6. Deployment Target & Kebijakan Privasi

- **Target Produksi**: **Wasmer edge** dengan **MySQL 8** dan driver antrean `database`. Dukungan queue worker terus-menerus & koneksi MySQL 8 di Wasmer edge perlu diverifikasi pada Fase 0 (fallback: jalankan `queue:work` di host terpisah).
- **Kebijakan Privasi (7 Poin — SRS Bag. 6)**: pengumpulan data minimal, hanya statistik + maks 20 baris sampel ke Gemini API setelah persetujuan eksplisit, ketentuan tier gratis Google, retensi selama akun aktif & hapus permanen saat akun dihapus, hak ubah nama/password/hapus akun, keamanan HTTPS + hashing + TTL token, serta kontak pengembang.
