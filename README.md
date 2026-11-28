# Adoublee REST API

REST API berbasis **Laravel 13** untuk mendeteksi duplikasi data tabular (CSV, XLSX, dan tautan HTTPS / Google Sheets) dengan normalisasi kolom kunci, ringkasan AI opsional, tautan berbagi publik, serta kontrol akses pengguna dan admin.

## Persyaratan

- PHP >= 8.3 (ekstensi `zip`, `mbstring`, `pdo_sqlite` / `pdo_mysql`)
- Composer
- SQLite / MySQL / PostgreSQL

## Setup Lokal

```bash
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

Kredensial admin development default (dari `.env`):
- Email: `admin@adoublee.test`
- Password: `password`

## Variabel Environment Penting

| Variabel | Default | Keterangan |
|---|---|---|
| `JWT_SECRET` | `""` | Secret penandatangan token JWT HS256 |
| `JWT_ACCESS_TTL_MINUTES` | `15` | Masa berlaku access token (menit) |
| `JWT_REFRESH_TTL_DAYS` | `30` | Masa berlaku refresh token (hari) |
| `AI_PROVIDER` | `openai` | `openai` atau `fake` (untuk testing) |
| `AI_BASE_URL` | `https://api.openai.com/v1` | Endpoint OpenAI-compatible |
| `AI_API_KEY` | `""` | API key penyedia AI |
| `AI_MODEL` | `gpt-4o-mini` | Model AI untuk ringkasan |
| `AI_REQUESTS_PER_USER_PER_DAY` | `20` | Kuota permintaan AI per user/hari |
| `MAX_UPLOAD_SIZE_KB` | `10240` | Batas unggahan berkas (10 MB) |
| `MAX_ROWS` | `10000` | Batas maksimal baris data |
| `MAX_COLUMNS` | `50` | Batas maksimal kolom data |
| `LOGIN_FAILURE_LIMIT` | `5` | Batas gagal login per email/IP |
| `LOGIN_FAILURE_DECAY_MINUTES` | `15` | Jendela waktu rate limit login |
| `PUBLIC_SHARE_RATE_LIMIT` | `60` | Batas akses share publik per menit/IP |

## Menjalankan Server & Queue Worker

```bash
php artisan serve
php artisan queue:work
```

## Ringkasan Endpoint (`/api/v1`)

- **Auth**: `POST /auth/register`, `POST /auth/login`, `POST /auth/refresh`, `POST /auth/logout`
- **Profil & Riwayat**: `GET/PATCH /me`, `GET /history`, `DELETE /history/{analysis}`
- **Sources**: `GET/POST /sources`, `GET/PATCH/DELETE /sources/{source}`
- **Configs**: `GET/POST /configs`, `GET/PATCH/DELETE /configs/{config}`
- **Analyses**: `GET/POST /analyses`, `GET/PATCH/DELETE /analyses/{analysis}`, `POST /analyses/{analysis}/retry`
- **Reports**: `GET /reports`, `GET/PATCH/DELETE /reports/{report}`, `GET /reports/{report}/groups`, `GET /reports/{report}/export?format=csv`
- **Shares**: `GET/POST /shares`, `GET/PATCH /shares/{share}`, `POST /shares/{share}/revoke`
- **Publik**: `GET /public/shares/{token}`
- **Admin**: `admin/users` (+ `toggle-active`), `admin/sources`, `admin/analyses`, `admin/reports`, `admin/shares` (+ `revoke`), `GET /admin/audit-logs`

Spesifikasi lengkap tersedia di [`openapi.yaml`](./openapi.yaml).

## Contoh Alur `curl`

```bash
# 1. Login -> dapatkan JWT
TOKEN=$(curl -s -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@adoublee.test","password":"password"}' | jq -r .access_token)

# 2. Unggah sumber CSV
curl -s -X POST http://localhost:8000/api/v1/sources \
  -H "Authorization: Bearer $TOKEN" \
  -F "file=@data.csv"

# 3. Buat konfigurasi
curl -s -X POST http://localhost:8000/api/v1/configs \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Cek Email","key_columns":["email"],"normalize_case":true,"normalize_trim":true}'

# 4. Jalankan analisis
curl -s -X POST http://localhost:8000/api/v1/analyses \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"source_id":1,"config_id":1,"ai_consent":true}'

# 5. Lihat laporan & buat share publik
curl -s http://localhost:8000/api/v1/reports/1 -H "Authorization: Bearer $TOKEN"
curl -s -X POST http://localhost:8000/api/v1/shares \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"report_id":1,"expires_in_days":7}'
```

## Menjalankan Test

```bash
php artisan test
```

## Arsitektur Singkat

- **Guard & Policy**: `JwtGuard` + `JwtService` (HS256) dengan `Gate::before` untuk bypass admin, serta `scopeOwned()` / `authorizeOr404()` agar resource milik user lain selalu mengembalikan `404`.
- **Service & Job**: Logika bisnis berada di `app/Services/*`, eksekusi analisis berjalan asinkron melalui `ProcessAnalysis` job.
- **Error Format**: Seluruh error API menggunakan format **RFC 7807** (`application/problem+json`) melalui `App\Http\Support\ApiProblem`.
