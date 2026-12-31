# Arsitektur Sistem & Desain Keamanan — Adoublee REST API

Dokumen ini menyelaraskan desain arsitektur backend dengan:
- **PRD Backend**: [`docs/PRD_Backend_Adoublee.md`](./PRD_Backend_Adoublee.md) (`PRD-ADOUBLEE-API v0.1`)
- **SRS Mobile Android**: `SRS_MOBILE_APP.md` (`SRS-ADOUBLEE-v0.1`)

Di setiap bagian yang masih memiliki perbedaan antara **target spesifikasi v0.1** dan **implementasi kode saat ini**, statusnya ditulis secara eksplisit.

---

## 1. Konteks Ekosistem & Klien Utama

Adoublee terdiri dari backend **Laravel REST API + MySQL 8** yang melayani:

- **Aplikasi Mobile Android** (klien utama untuk peran **Pengguna** dan **Tamu**):
  - Stack: **Kotlin**, **Jetpack Compose + Material 3**, **Navigation Compose**, arsitektur **MVVM** dengan `StateFlow`, **Retrofit**, **OkHttp**, **kotlinx.serialization**, **DataStore**, dan **Android Keystore** (**tanpa Room**).
  - Komunikasi: HTTPS (TLS 1.2+); HTTP cleartext hanya untuk debug emulator (`10.0.2.2`).
  - Deep link Tamu: `adoublee://share/{token}` (atau input manual URL / token alfanumerik minimal 32 karakter).
  - Tidak ada parsing CSV/XLSX di perangkat — seluruh pemrosesan data dilakukan backend.
- **Antarmuka Admin Web**:
  - Di PRD v0.1, antarmuka web admin berada pada dokumen terpisah.
  - Di repositori ini tersedia halaman pendamping berbasis **Livewire 4 Single-File Components** (`routes/web.php`, `resources/views/pages/*`) yang berbagi service layer dan policy yang sama.

### Layer Aplikasi Backend

```text
HTTP Request (/api/v1/*)
  │
  ├─ Middleware (jwt.auth / jwt.admin / throttle:auth.login / throttle:public.shares)
  ├─ FormRequest Validation (app/Http/Requests/Api/V1/*)
  ├─ Controller (app/Http/Controllers/Api/V1/*)
  │    ├─ Authorization via Policy / authorizeOr404() (404 untuk data milik user lain)
  │    └─ AuditService::write() untuk tindakan admin & kegagalan login
  ├─ Service Layer (app/Services/*)
  │    └─ Business logic, SSRF guard, parsing CSV/XLSX, ekspor, AI summarizer
  ├─ Queue Worker (Target v0.1: DetectDuplicates + SummarizeReport | Saat ini: ProcessAnalysis)
  ├─ Eloquent Models & Migrations (MySQL 8 target; SQLite didukung untuk lokal/testing)
  └─ JsonResource / ApiProblem (RFC 7807 application/problem+json)
```

---

## 2. Peran, Autentikasi JWT & Manajemen Akun

| Peran | Autentikasi | Hak Akses |
|---|---|---|
| **Admin** | JWT (`role: admin`) | Seluruh data lintas pengguna via `/api/v1/admin/*` dan `GET /api/v1/admin/audit-logs` |
| **Pengguna (`user`)** | JWT (`role: user`) | Hanya resource miliknya (`sources`, `configs`, `analyses`, `reports`, `shares`, `history`, `me`) |
| **Tamu (`guest`)** | Tanpa autentikasi | Hanya `GET /api/v1/public/shares/{token}` |

### Siklus Token JWT
- **Access Token**: TTL **15 menit**, klaim `sub`, `role`, `iat`, `exp`, `jti`.
- **Refresh Token**: TTL **30 hari**, hanya **hash SHA-256** yang disimpan di tabel `refresh_tokens`; diputar setiap kali `POST /api/v1/auth/refresh` dipanggil (token lama langsung dicabut).
- **Logout (`POST /api/v1/auth/logout`)**: mencabut seluruh refresh token milik pengguna dan mem-blacklist `jti` access token di cache hingga `exp`.
- **Lockout & Rate Limit Login**: maksimal **5 percobaan gagal per 15 menit** per email & per IP (`audit_logs` mencatat `login.failed`).
- **Catatan Implementasi vs Keputusan PRD**:
  - *Saat ini*: memakai custom `JwtService` + `JwtGuard` HS256 (`hash_equals` constant-time).
  - *Keputusan PRD v0.1*: menggunakan paket `PHP-Open-Source-Saver/jwt-auth` (menjadi item penyelarasan pada Fase 1).
- **Endpoint Akun Target v0.1 (Pending di Kode)**:
  - `POST /api/v1/me/password`: ganti kata sandi (`current_password`, `password`) dan cabut refresh token lain.
  - `DELETE /api/v1/me`: hapus akun permanen beserta seluruh data dan berkas setelah konfirmasi kata sandi (`409 CONFLICT` jika ada analisis `queued`/`processing`).

---

## 3. Pipeline Analisis Asinkron & Integrasi AI

### Arsitektur Target PRD v0.1 & SRS v0.1
1. `POST /api/v1/analyses` memvalidasi `source_id`, `config_id`, dan `ai_consent: true` (jika tidak → `422 AI_CONSENT_REQUIRED`), lalu mengembalikan **`202 Accepted`** dengan `status: queued`.
2. **Job 1 — `DetectDuplicates`**: membaca data, normalisasi kolom kunci, mengelompokkan duplikat, membuat `reports` dan `report_groups`, lalu mengubah `analyses.status` menjadi `done` (ringkasan AI masih kosong).
3. **Job 2 — `SummarizeReport` (terpisah)**: memanggil penyedia AI melalui antarmuka `AiSummarizer` (**Gemini API tier gratis — model Flash**).
   - Payload AI hanya berisi statistik dan **sampel maksimal 20 baris** (berkas mentah tidak pernah dikirim).
   - Status AI disimpan terpisah di `analyses.ai_status` (`pending`, `ok`, `failed`, `quota_exceeded`) dan `analyses.ai_error`.
   - Kegagalan AI tidak menghilangkan laporan deteksi duplikasi.
   - Kuota AI: **10 ringkasan/pengguna/hari**, **200 ringkasan/hari global (zona waktu WIB)**, laju maks **8 permintaan/menit**.
   - Jika kuota habis: `ai_status = quota_exceeded`, respons **`429 AI_QUOTA_EXCEEDED`** disertai `retry_after`.
   - Setiap ringkasan AI wajib menampilkan label peringatan bahwa konten dibuat oleh AI dan dapat mengandung kesalahan (`SRS REQ-ANA-08`, `REQ-SAF-03`).
4. **Update & Retry**:
   - `PATCH /api/v1/analyses/{id}`: bila `config_id` berubah, analisis diantrikan ulang dan `ai_consent` wajib dikirim ulang.
   - `POST /api/v1/analyses/{id}/retry`: deteksi ulang saat `status = failed`, atau ringkasan AI ulang saat `ai_status` = `failed` / `quota_exceeded` tanpa persetujuan ulang selama konfigurasi tidak berubah.

### Status Implementasi Kode Saat Ini
- Menggunakan **1 job gabungan `ProcessAnalysis`** (`$tries = 2`, `$backoff = 5` detik).
- Sudah mendukung `OpenAiSummarizer` (OpenAI & Gemini Flash OpenAI-compatible) dengan retry otomatis Guzzle 8 (`instanceof ResponseException`) untuk error jaringan / `429` / `5xx`, serta `FakeAiSummarizer` untuk testing.
- Kolom `ai_status` dan `ai_error`, pemisahan 2 job, kuota global 200/hari WIB, dan throttle 8/menit belum diimplementasikan (pesan error AI sementara disimpan di `analyses.error_message`, kuota saat ini `20/user/hari`).

---

## 4. Validasi Sumber Data, Batas Sistem & Pertahanan SSRF

| Parameter | Target PRD / SRS v0.1 | Default Kode Saat Ini |
|---|---|---|
| Ukuran berkas / respons tautan | **5 MB** (`5120 KB`) | `10240 KB` (10 MB) |
| Maksimum baris data | **5.000 baris** | `10.000 baris` |
| Maksimum kolom | **30 kolom** | `50 kolom` |
| XLSX tidak terkompresi | **100 MB** (cek metadata sebelum parsing penuh) | Belum divalidasi |
| Timeout pengambilan tautan | **10 detik** | `15 detik` |
| Kuota AI per user / hari | **10** (WIB) | `20` |
| Kuota AI global / hari & laju | **200/hari (WIB)** & **8 req/menit** | Belum diterapkan |
| Timeout & retry AI | **30 detik**, **1x retry** | `30 detik`, `AI_MAX_RETRIES=1` |
| Pagination grup share publik | **Maks 50 item/halaman** (`SRS REQ-TMU-04`) | Array `groups` dibatasi 500 item |

### Aturan Keamanan Tautan & SSRF (`SourceService::ensureSsrfSafe`)
- **Sudah aktif di kode**:
  - Hanya mengizinkan skema `https://` dan maksimal **3 redirect** (setiap hop divalidasi ulang).
  - Konversi tautan Google Sheets (`docs.google.com/spreadsheets/d/{id}...`) menjadi URL ekspor CSV + ekstraksi `gid`.
  - Memblokir IPv4 privat, loopback, link-local (`169.254.0.0/16`), CGNAT, multicast, dan reserved.
  - Memblokir IPv6 via `inet_pton()`: unspecified (`::`), loopback (`::1`), ULA (`fc00::/7`), link-local (`fe80::/10`), multicast (`ff00::/8`), dan IPv4-mapped IPv6 (`::ffff:0:0/96`).
- **Target PRD/SRS v0.1 yang perlu ditambahkan ke kode**:
  - Tolak redirect ke `accounts.google.com`.
  - Whitelist `Content-Type` (`text/csv`, `text/plain`, `application/octet-stream`, atau MIME XLSX); tolak `text/html` dan body berawalan `<!doctype` / `<html` dengan kode **`SOURCE_NOT_PUBLIC`**.
  - Validasi struktur minimal: ada baris header dan minimal 1 baris data.
  - Streaming pembacaan CSV & batas ukuran XLSX tidak terkompresi 100 MB.

### Keamanan Data Lainnya
- **Isolasi Tenant (`authorizeOr404`)**: resource milik pengguna lain selalu mengembalikan `404` (bukan `403`). Admin bypass via `Gate::before`.
- **Token Share Publik**: minimal 128 bit (implementasi: `Str::random(64)`), hanya hash SHA-256 disimpan di DB, plain token ditampilkan **sekali**. Token salah/kedaluwarsa/dicabut mengembalikan `404` identik.
- **Penyembunyian Data Internal**: `storage_path` tidak dikirim di `SourceResource`; `token_hash` tidak dikirim di `ShareResource`.
- **Sanitasi Ekspor CSV**: `ReportService::escapeCsvCell()` memberi awalan `'` pada nilai berawalan `=`, `+`, `-`, `@`, `\t`, atau `\r`.
- **Rate Limiting Share Publik**: dibaca dari `PUBLIC_SHARE_RATE_LIMIT` (default `60/menit/IP`).

---

## 5. Katalog Error RFC 7807 (`application/problem+json`)

Seluruh error API dikirim melalui `App\Http\Support\ApiProblem` dan handler exception `bootstrap/app.php`:

```json
{
  "type": "https://adoublee.api/problems/ai-quota-exceeded",
  "title": "Too Many Requests",
  "status": 429,
  "code": "AI_QUOTA_EXCEEDED",
  "detail": "Kuota ringkasan AI harian telah habis.",
  "retry_after": 3600
}
```

> **Catatan**: Implementasi saat ini mengembalikan `type`, `title`, `status`, `detail`, dan `instance`. Penambahan field `code` dan `retry_after` sesuai PRD Bagian 9 & SRS Bagian 4.4 termasuk dalam backlog penyelarasan (`GAP-04`).

| Kode Error (Target v0.1) | HTTP Status | Kondisi |
|---|---:|---|
| `VALIDATION_FAILED` | `422` | Input request tidak lolos validasi Form Request |
| `SOURCE_NOT_PUBLIC` | `422` | Tautan privat, redirect ke `accounts.google.com`, atau respons berupa HTML |
| `SOURCE_UNSUPPORTED` | `422` | Format/ekstensi/MIME berkas atau `format` ekspor tidak didukung |
| `SOURCE_LIMIT` | `422` | Melebihi batas ukuran berkas, jumlah baris, kolom, atau XLSX tidak terkompresi |
| `AI_CONSENT_REQUIRED` | `422` | `ai_consent` tidak dikirim atau bernilai `false` saat membuat analisis (atau ubah `config_id`) |
| `AI_QUOTA_EXCEEDED` | `429` | Kuota harian/laju AI terlampaui (disertai `retry_after` dalam detik) |
| `AI_UNAVAILABLE` | `503` | Penyedia AI sedang tidak dapat dihubungi atau mengembalikan gangguan |
| `CONFLICT` | `409` | Hapus sumber/akun saat analisis antre/berjalan, ubah/hapus analisis `processing`, retry selain `failed`, atau admin hapus/nonaktifkan diri sendiri |

---

## 6. Target Deployment & Kebijakan Privasi

### Deployment Target (PRD Bag. 1, 8, 12, 13)
- **Runtime**: Target **Wasmer edge** dengan basis data **MySQL 8** dan driver antrean `database`.
- **Verifikasi Fase 0 (Risiko Terbuka)**: dukungan **queue worker terus-menerus (`php artisan queue:work`)** dan **koneksi MySQL 8** pada runtime Wasmer edge harus diuji terlebih dahulu. Bila proses latar belakang tidak didukung, worker dijalankan pada host terpisah.
- **Pola URL Ekspor Google Sheets**: `https://docs.google.com/spreadsheets/d/{id}/export?format=csv&gid={gid}` perlu diuji lintas beberapa spreadsheet publik sebelum diandalkan penuh.

### Outline Kebijakan Privasi (7 Poin — SRS Bagian 6)
1. **Data yang dikumpulkan**: nama, email, hash kata sandi, berkas/tautan yang diunggah, konfigurasi, dan hasil analisis.
2. **Data yang dikirim ke Gemini API**: hanya statistik dan maksimal 20 baris contoh setelah persetujuan eksplisit — berkas mentah tidak pernah dikirim.
3. **Ketentuan tier gratis Gemini**: Google dapat memakai data permintaan untuk meningkatkan produknya; pengguna dapat memilih berhenti menggunakan fitur AI kapan saja.
4. **Retensi data**: disimpan selama akun aktif dan dihapus permanen (termasuk berkas) saat akun dihapus.
5. **Hak pengguna**: ubah nama, ubah kata sandi, dan hapus akun melalui menu Profil.
6. **Keamanan**: HTTPS, hashing kata sandi (bcrypt/argon2id), access token 15 menit, refresh token 30 hari, tautan bagikan bertoken acak.
7. **Kontak**: email pengembang (dicantumkan pada dokumen kebijakan privasi final sebelum demo/publikasi).
