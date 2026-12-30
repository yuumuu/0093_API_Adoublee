# Laporan Audit Progres API — Adoublee REST API

Tanggal audit: **31 Desember 2026**  
Acuan utama:
- **PRD Backend**: [`docs/PRD_Backend_Adoublee.md`](./PRD_Backend_Adoublee.md) (`PRD-ADOUBLEE-API v0.1`, 31 Desember 2026)
- **SRS Mobile Android**: `SRS_MOBILE_APP.md` (`SRS-ADOUBLEE-v0.1`, 28 November 2026)

Lingkup inspeksi: `routes/api.php`, `app/Http/*`, `app/Services/*`, `app/Jobs/*`, `app/Models/*`, `app/Policies/*`, `config/adoublee.php`, `.env.example`, `database/*`, `tests/*`, `openapi.yaml`, dan `README.md`.

## 1. Ringkasan Eksekutif

Audit ini menampilkan **dua metrik terpisah** agar status proyek terbaca secara jujur dan presisi:

| Metrik Evaluasi | Skor | Keterangan |
|---|---:|---|
| **Kesesuaian Penuh terhadap PRD & SRS v0.1** | **85.05% (~85.1%)** | Mengukur kelengkapan endpoint, pemisahan job/status AI, kode error RFC 7807, batas sistem, validasi tautan, dan keputusan teknis v0.1 |
| **Kestabilan & Kualitas Kode Eksisting** | **97.5%** | Mengukur kondisi kode yang sudah ada: **118/118** Pest tests PASS (**495 assertions**), Pint PASS (**0 issues**), PHPStan level 7 pada file baru Desember **0 errors** (sisa ~193 backlog anotasi tipe pada file warisan) |

---

## 2. Penilaian Tertimbang terhadap PRD & SRS v0.1

| No | Domain Audit (PRD / SRS v0.1) | Bobot | Skor Kesesuaian | Kontribusi | Catatan Utama |
|---|---|---:|---:|---:|---|
| 1 | Skema Database & Model Data (PRD Bag. 7) | 10% | 88.0% | 8.80% | 9 tabel inti lengkap; belum ada kolom `analyses.ai_status` dan `analyses.ai_error` |
| 2 | Autentikasi JWT & Akun (PRD Bag. 6, 9; SRS 3.1, 3.7) | 15% | 80.0% | 12.00% | Login/register/refresh rotation/logout/blacklist & lockout siap; `DELETE /me` & `POST /me/password` belum ada, serta JWT memakai custom `JwtService` (PRD memilih `PHP-Open-Source-Saver/jwt-auth`) |
| 3 | Sumber Data & Validasi Tautan (PRD Bag. 8; SRS 3.2) | 15% | 75.0% | 11.25% | Upload CSV/XLSX, Google Sheets URL & SSRF IPv4/IPv6 siap; batas default masih 10 MB/10k baris/50 kolom/15s, belum ada cek `Content-Type`, blokir `accounts.google.com` & HTML (`SOURCE_NOT_PUBLIC`), minimal 1 baris data, dan cek XLSX uncompressed 100 MB |
| 4 | Analisis Asinkron & Integrasi AI (PRD Bag. 5, 8; SRS 3.3) | 15% | 70.0% | 10.50% | Job `ProcessAnalysis`, normalisasi multi-kolom, Gemini Flash, retry Guzzle 8, & kuota 20/user siap; belum dipisah jadi 2 job (`DetectDuplicates` + `SummarizeReport`), belum ada `ai_status`/`ai_error`, kuota global 200/hari WIB, throttle 8/menit, dan `ai_consent` ulang saat `config_id` berubah |
| 5 | Laporan, Konfigurasi, Tautan Bagikan & Tamu (PRD Bag. 6; SRS 3.4–3.6, 3.8) | 15% | 98.0% | 14.70% | CRUDS lengkap, ekspor CSV aman, token SHA-256 sekali tampil, 404 identik; `GET /public/shares/{token}` belum memakai pagination 50 item/halaman (SRS `REQ-TMU-04`) |
| 6 | Admin API & Audit Logs (PRD Bag. 3, 6) | 10% | 98.0% | 9.80% | Seluruh resource admin + `DELETE /admin/shares/{share}` + `AuditLogResource` + filter tanggal siap; masih memakai custom `JwtGuard` dan belum menerapkan `code` pada error RFC 7807 |
| 7 | Keamanan Error RFC 7807 & Testing/CI (PRD Bag. 9, 10; SRS 4.4, 5.3) | 10% | 80.0% | 8.00% | 118/118 Pest tests & Pint lulus; `ApiProblem` belum menyertakan kolom `code` & `retry_after` (`503 AI_UNAVAILABLE`, `429 AI_QUOTA_EXCEEDED`), serta ~193 backlog anotasi tipe PHPStan level 7 pada file warisan |
| 8 | Dokumentasi & Kontrak OpenAPI 3 (PRD Bag. 10) | 10% | 100.0% | 10.00% | `README.md`, `openapi.yaml`, `docs/API_AUDIT.md`, dan `docs/ARCHITECTURE.md` telah selaras penuh dengan `PRD-ADOUBLEE-API v0.1` dan `SRS-ADOUBLEE-v0.1` |
| | **Total Tertimbang** | **100%** | — | **85.05%** | **Kesesuaian penuh v0.1 ≈ 85.1% (kualitas kode eksisting = 97.5%)** |

---

## 3. Daftar Gap PRD & SRS v0.1 yang Belum Diimplementasi di Kode

| ID | Referensi | Gap terhadap Spesifikasi v0.1 | Status |
|---|---|---|---|
| GAP-01 | PRD Bag. 6; SRS `REQ-PRF-04` | Endpoint `DELETE /api/v1/me` (hapus akun permanen + semua berkas dengan konfirmasi kata sandi; tolak `409 CONFLICT` jika ada analisis `queued`/`processing`) belum ada | Pending |
| GAP-02 | PRD Bag. 6; SRS `REQ-PRF-03` | Endpoint `POST /api/v1/me/password` (ganti kata sandi via `current_password` + `password` dan cabut refresh token lain) belum ada | Pending |
| GAP-03 | PRD Bag. 5, 7, 8; SRS `REQ-ANA-02..07` | Pemisahan 1 job `ProcessAnalysis` menjadi `DetectDuplicates` dan `SummarizeReport`, serta penambahan kolom `analyses.ai_status` (`pending`, `ok`, `failed`, `quota_exceeded`) & `analyses.ai_error` belum ada | Pending |
| GAP-04 | PRD Bag. 9; SRS Bag. 4.4 | `ApiProblem` belum mengembalikan field `code` (`VALIDATION_FAILED`, `SOURCE_NOT_PUBLIC`, `SOURCE_UNSUPPORTED`, `SOURCE_LIMIT`, `AI_CONSENT_REQUIRED`, `AI_QUOTA_EXCEEDED`, `AI_UNAVAILABLE`, `CONFLICT`) dan `retry_after` | Pending |
| GAP-05 | PRD Bag. 8; SRS `REQ-SMB-05` | Default `config/adoublee.php` & `.env.example` masih 10 MB (`10240 KB`), 10.000 baris, 50 kolom, timeout 15s (target: **5 MB**, **5.000 baris**, **30 kolom**, XLSX uncompressed maks **100 MB**, timeout **10s**) | Pending |
| GAP-06 | PRD Bag. 8; SRS `REQ-ANA-06` | Kuota AI masih **20/user/hari**; belum ada target **10/user/hari**, **200/hari global (WIB)**, dan rate limit **8 req/menit** | Pending |
| GAP-07 | PRD Bag. 8; SRS `REQ-SMB-02..04` | Validasi tautan belum memblokir redirect ke `accounts.google.com`, belum memverifikasi whitelist `Content-Type` (`text/csv`, `text/plain`, `application/octet-stream`, MIME XLSX), belum menolak `text/html` / body `<!doctype`/`<html` (`SOURCE_NOT_PUBLIC`), dan belum mengecek minimal header + 1 baris data | Pending |
| GAP-08 | PRD Bag. 6, 12; SRS 3.3.2 | `PATCH /api/v1/analyses/{id}` belum mewajibkan `ai_consent` dikirim ulang ketika `config_id` berubah; `POST /analyses/{id}/retry` belum mendukung retry ringkasan AI saja saat `ai_status` gagal/kuota habis | Pending |
| GAP-09 | SRS `REQ-TMU-04` | `GET /api/v1/public/shares/{token}` saat ini mengembalikan array `groups` dibatasi 500 item, belum cursor pagination maksimal 50 item/halaman | Pending |
| GAP-10 | PRD Bag. 1, 10, 12 | Keputusan paket `PHP-Open-Source-Saver/jwt-auth` (saat ini custom `JwtService` HS256), target database **MySQL 8** di produksi, dan verifikasi **Wasmer edge** (koneksi MySQL + queue worker terus-menerus) belum final | Pending |

---

## 4. Riwayat Perbaikan Kualitas Kode Desember 2026 (Selesai)

Seluruh temuan audit internal bulan Desember 2026 tetap tersimpan dan lulus pengujian:

| ID | Area | Temuan & Perbaikan | Status |
|---|---|---|---|
| AUD-01 | Config & Routes | Menghubungkan `PUBLIC_SHARE_RATE_LIMIT` dan `AI_MAX_RETRIES` di `config/adoublee.php` & rate limiter | Diperbaiki |
| AUD-02 | Routes | Membatasi `Route::apiResource` user & admin hanya pada aksi yang terimplementasi (selain itu `405`) | Diperbaiki |
| AUD-03 | Admin Shares | Mengimplementasikan `DELETE /api/v1/admin/shares/{share}` lengkap dengan audit log | Diperbaiki |
| AUD-04 | RFC 7807 | Menstandarisasi respons `application/problem+json` melalui `ApiProblem::respond()` | Diperbaiki |
| AUD-05 | Queue Job | Mengoreksi `ProcessAnalysis::$backoff` dari `5000` detik menjadi `5` detik | Diperbaiki |
| AUD-06 | Admin Analyses | Memperbaiki `AnalysisService::update()` agar memakai `Config` milik pemilik analisis | Diperbaiki |
| AUD-07 | Analysis Engine | Menyimpan `key_value` gabungan (`col1 \| col2`) untuk deteksi duplikat multi-kolom | Diperbaiki |
| AUD-08 | XLSX Parser | Menambahkan decoding entitas XML, penggabungan rich text shared strings, dan pemetaan kolom *sparse* | Diperbaiki |
| AUD-09 | Report Export | Menambahkan sanitasi *formula injection* (`=`, `+`, `-`, `@`, `\t`, `\r`) pada ekspor CSV | Diperbaiki |
| AUD-10 | Security SSRF | Memperkuat pemeriksaan IPv6 & mapped-IPv4 berbasis `inet_pton()` | Diperbaiki |
| AUD-11 | Data Exposure | Menyembunyikan `storage_path` dari `SourceResource` dan menghilangkan `token_hash` dari `ShareResource` | Diperbaiki |
| AUD-12 | Admin Audit | Menambahkan `AuditLogResource` (dengan `actor` nullable) dan filter tanggal `from`/`to` | Diperbaiki |
| AUD-13 | AI Client | Menambahkan retry otomatis di `OpenAiSummarizer` dan memperbaiki `instanceof ResponseException` (Guzzle 8) | Diperbaiki |
| AUD-14 | Validasi & Hygiene | Mengekstrak 6 FormRequest admin, mewajibkan `file`/`source_url` di `StoreSourceRequest`, menghapus duplikasi middleware/`APP_URL`, catch redundan, dan unused DI | Diperbaiki |
| AUD-15 | Testing | Menambah cakupan test Pest dari 92 → **118 tests** (**495 assertions**, 100% PASS) | Diperbaiki |
| AUD-16 | Static Analysis | ~193 pre-existing error anotasi tipe PHPStan level 7 pada file warisan (file baru Desember = 0 error) | Terdokumentasi (backlog) |

---

## 5. Hasil Verifikasi Otomatis Terakhir

- **Pest Test Suite (`php artisan test`)**: **118 passed / 118 total** (**495 assertions**, durasi ~6.9s)
- **Laravel Pint (`php vendor/bin/pint --test`)**: **PASSED (0 style issues)**
- **PHPStan Level 7 (file baru & modifikasi inti Desember)**: **PASSED (0 errors)**
  - `app/Http/Resources/Api/V1/AuditLogResource.php`
  - `app/Http/Requests/Api/V1/Admin/*`
  - `app/Services/Ai/OpenAiSummarizer.php`

---

## 6. Peta Jalan Penyelarasan Kode (Menuju 100% PRD & SRS v0.1)

Selaras dengan **PRD Bagian 13 (Rencana Pengerjaan)**:

1. **Fase 0 — Verifikasi Infrastruktur**: uji koneksi **MySQL 8**, batas memori, dan dukungan queue worker terus-menerus pada **Wasmer edge** (tentukan host worker terpisah bila diperlukan).
2. **Fase 1 — Autentikasi & Akun**: implementasikan `DELETE /api/v1/me` dan `POST /api/v1/me/password`, serta evaluasi migrasi ke `PHP-Open-Source-Saver/jwt-auth` sesuai keputusan PRD.
3. **Fase 2 — Hardening Sumber Data**: selaraskan batas (`5 MB`, `5.000` baris, `30` kolom, `100 MB` XLSX uncompressed, timeout `10s`), validasi `Content-Type`, blokir redirect `accounts.google.com` & HTML (`SOURCE_NOT_PUBLIC`), dan cek minimal header + 1 baris data.
4. **Fase 3 — Split Job Analisis & Kuota AI**: pisahkan `ProcessAnalysis` menjadi `DetectDuplicates` dan `SummarizeReport`, tambahkan kolom `ai_status` & `ai_error`, kuota AI (`10/user/hari`, `200/hari` global WIB, `8 req/menit`), kewajiban `ai_consent` ulang saat `config_id` berubah, dan dukungan retry AI saja.
5. **Fase 4–5 — Standarisasi Error & Pagination Publik**: tambahkan `code` + `retry_after` pada `ApiProblem` (`429 AI_QUOTA_EXCEEDED`, `503 AI_UNAVAILABLE`, dll.) serta cursor pagination 50 item/halaman pada `GET /public/shares/{token}`.
6. **Fase 6 — Kualitas Kode & Rilis**: selesaikan backlog anotasi tipe PHPStan level 7 pada file lama, lengkapi uji otomatis seluruh gap di atas, dan terbitkan dokumen kebijakan privasi lengkap (mengacu 7 poin SRS Bagian 6).
