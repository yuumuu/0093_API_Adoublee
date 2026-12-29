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
