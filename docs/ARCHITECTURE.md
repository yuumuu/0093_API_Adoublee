# Arsitektur Sistem & Desain Keamanan — Adoublee REST API

Dokumen ini menjelaskan desain arsitektur berlapis, alur pemrosesan asinkron, siklus autentikasi JWT, serta mekanisme keamanan pada **Adoublee REST API**.

## 1. Gambaran Layer Aplikasi

```text
HTTP Request (/api/v1/*)
  │
  ├─ Middleware (jwt.auth / jwt.admin / throttle:auth.login / throttle:public.shares)
  ├─ FormRequest Validation (app/Http/Requests/Api/V1/*)
  ├─ Controller (app/Http/Controllers/Api/V1/*)
  │    ├─ Authorization via Policy / authorizeOr404() (404 untuk resource milik user lain)
  │    └─ AuditService::write() untuk pencatatan aktivitas
  ├─ Service Layer (app/Services/*)
  │    └─ Business logic, SSRF guard, parsing CSV/XLSX, ekspor, AI summarizer
  ├─ Queue Job (app/Jobs/ProcessAnalysis.php)
  │    └─ Eksekusi deteksi duplikasi & pemanggilan AI asinkron
  ├─ Eloquent Models & Migrations (app/Models/*, database/migrations/*)
  └─ JsonResource / ApiProblem (RFC 7807 application/problem+json)
```

Selain API JSON, aplikasi juga menyediakan antarmuka web berbasis **Livewire 4 Single-File Components** (di `routes/web.php` dan `resources/views/pages/*`) yang berbagi service layer dan policy yang sama.

## 2. Siklus Autentikasi JWT HS256

1. **Login / Register**: `AuthService` memverifikasi kredensial (dengan rate limit percobaan gagal berbasis cache per email dan per IP), mencatat `login.failed` ke `audit_logs` bila gagal, lalu menerbitkan:
   - **Access Token (JWT HS256)**: TTL default 15 menit, memuat klaim `sub`, `role`, `iat`, `exp`, dan `jti` unik.
   - **Refresh Token**: string acak 64 karakter; **hanya hash SHA-256** yang disimpan di tabel `refresh_tokens` (TTL default 30 hari).
2. **Refresh Rotation**: Setiap pemanggilan `POST /api/v1/auth/refresh` mencabut refresh token lama (`revoked_at`) dan menerbitkan pasangan token baru. Token milik akun non-aktif langsung ditolak (`401`).
3. **Logout & Blacklist**: `POST /api/v1/auth/logout` memasukkan `jti` access token ke cache blacklist hingga masa `exp` berakhir serta mencabut seluruh refresh token milik pengguna.
4. **Guard `JwtGuard`**: Memvalidasi header `Authorization: Bearer <token>`, tanda tangan HS256 (constant-time `hash_equals`), klaim `exp`, daftar blacklist `jti`, serta status `is_active` pengguna.

## 3. Pipeline Analisis Asinkron & Integrasi AI

1. `POST /api/v1/analyses` memvalidasi `source_id`, `config_id`, `ai_consent`, dan opsional `label`, lalu membuat record berstatus `queued` dan mengirim `ProcessAnalysis` ke antrean (`202 Accepted`).
2. `ProcessAnalysis` memiliki `$tries = 2` dan `$backoff = 5` (5 detik, sesuai konvensi detik Laravel Queue).
3. `AnalysisService::process()`:
   - Mengambil baris data dari berkas lokal disk `private` atau mengunduh ulang tautan HTTPS via `fetchWithSsrfGuard()`.
   - Menormalisasi kolom kunci (`normalize_trim`, `normalize_case`) dan mengelompokkan duplikat. Untuk multi-kolom, `key_value` disimpan sebagai gabungan nilai (`col1 | col2`).
   - Membatasi sampel payload AI maksimal `AI_SAMPLE_ROWS` (default 20 baris).
   - Memeriksa kuota harian AI (`AI_REQUESTS_PER_USER_PER_DAY`, default 20/user/hari) sebelum memanggil provider.
   - Memanggil `AiSummarizer` (`OpenAiSummarizer` untuk OpenAI/Gemini atau `FakeAiSummarizer` untuk testing). Pada **Guzzle 8**, retry otomatis hanya dilakukan untuk error jaringan (`$e instanceof ResponseException` bernilai false) atau HTTP `429`/`5xx`, hingga `AI_MAX_RETRIES`.
   - Menyimpan `reports` dan `report_groups` dalam satu transaksi DB. Kegagalan AI tidak menggagalkan hasil deteksi duplikasi (status tetap `done`).

## 4. Pertahanan Keamanan Berlapis

- **Isolasi Tenant (`authorizeOr404`)**: Resource milik pengguna lain selalu mengembalikan `404 Not Found` (bukan `403`) guna mencegah enumerasi ID. Admin memiliki bypass melalui `Gate::before`.
- **SSRF Guard (`SourceService::ensureSsrfSafe`)**:
  - Hanya mengizinkan skema `https://` dan maksimal 3 hop redirect (setiap hop divalidasi ulang).
  - Memblokir rentang IPv4 privat, loopback, link-local (`169.254.0.0/16`), CGNAT, multicast, dan reserved.
  - Memblokir IPv6 via `inet_pton()`: unspecified (`::`), loopback (`::1`), ULA (`fc00::/7`), link-local (`fe80::/10`), multicast (`ff00::/8`), dan IPv4-mapped IPv6 (`::ffff:0:0/96` yang dicek ulang dengan aturan IPv4).
  - Membatasi ukuran respons stream maksimal `MAX_UPLOAD_SIZE_KB`.
- **Penyembunyian Data Internal**:
  - `SourceResource` menyembunyikan `storage_path`.
  - `ShareResource` tidak menyertakan key `token_hash`; plain token hanya dikembalikan **sekali** saat `POST /shares`.
  - `GET /public/shares/{token}` mengembalikan `404` yang identik untuk token tidak ditemukan, kedaluwarsa, maupun dicabut.
- **CSV Formula Injection Guard**: `ReportService::escapeCsvCell()` menambahkan awalan `'` pada nilai yang dimulai dengan `=`, `+`, `-`, `@`, `\t`, atau `\r`.
- **Rate Limiting**: Login failure lockout (`LOGIN_FAILURE_LIMIT` / `LOGIN_FAILURE_DECAY_MINUTES`), throttle rute login (`20/menit/IP`), dan throttle share publik dari config (`PUBLIC_SHARE_RATE_LIMIT`, default `60/menit/IP`).

## 5. Katalog Error RFC 7807 (`application/problem+json`)

Seluruh respons error API distandarisasi melalui `App\Http\Support\ApiProblem` dan exception handler di `bootstrap/app.php`:

```json
{
  "type": "https://adoublee.api/problems/validation-error",
  "title": "Unprocessable Entity",
  "status": 422,
  "detail": "Persetujuan AI (ai_consent) harus diisi."
}
```

| Status | Keterangan |
|---:|---|
| `401` | Token tidak ada/tidak valid/expired/di-blacklist, kredensial salah, atau akun non-aktif |
| `403` | Pengguna non-admin mengakses endpoint `/api/v1/admin/*` |
| `404` | Resource tidak ditemukan, milik pengguna lain, atau token share publik tidak aktif |
| `405` | Metode HTTP tidak didukung pada endpoint tersebut (mis. `POST /reports`, `DELETE /shares/{id}`) |
| `409` | Konflik state (hapus sumber saat analisis antre/proses, retry analisis selain `failed`, admin hapus/nonaktifkan diri sendiri) |
| `422` | Validasi payload gagal, berkas/kolom/baris melebihi batas, atau format ekspor tidak didukung |
| `429` | Rate limit login atau share publik terlampaui |
