# **Product Requirement Document: Adoublee Backend API**

## **PRD-ADOUBLEE-API v0.1**

Haidar Yahya Mudhofar

31 Desember 2026

# **1\. Ringkasan**

Backend Adoublee adalah REST API berbasis Laravel dengan basis data MySQL. API ini melayani aplikasi Android (peran Pengguna dan Tamu) serta antarmuka admin berbasis web (peran Admin). API menangani akun dengan JWT, sumber data berupa berkas atau tautan Google Sheets publik, konfigurasi kolom kunci, analisis duplikasi yang berjalan di antrean, laporan dengan ringkasan AI, tautan bagikan hanya-baca, histori, profil, serta pengelolaan penuh oleh admin.

Keputusan teknis v0.1: \- Autentikasi: PHP-Open-Source-Saver/jwt-auth dengan refresh token yang diputar dan dicabut. \- Layanan AI: Gemini API tier gratis (model Flash), dibalik antarmuka AiSummarizer. \- Deployment: Wasmer edge. Dukungan queue worker dan koneksi MySQL harus diuji sebelum implementasi (lihat Bagian 12).

Dokumen ini adalah PRD untuk backend. Kebutuhan aplikasi Android dicatat di SRS Adoublee v0.1. Kontrak endpoint pada Bagian 6 harus sama dengan endpoint yang diasumsikan SRS (Bagian 4.3). Setiap perubahan harus dicatat di kedua dokumen.

# **2\. Tujuan dan Metrik Keberhasilan**

| Tujuan | Metrik |
| :---- | :---- |
| Aplikasi Android dapat menjalankan alur utama end-to-end | Semua endpoint pada Bagian 6 lulus uji otomatis |
| Data pengguna terlindungi | Tidak ada endpoint yang mengembalikan data milik pengguna lain. Diuji untuk setiap resource |
| Respons cepat | p95 endpoint CRUD di bawah 500 ms dengan 50 pengguna konkuren |
| Analisis tidak memblokir pengguna | Permintaan analisis langsung dijawab 202 dengan status antre |
| Tautan publik aman | Token minimal 128 bit, dan respons tidak bocor saat tautan tidak valid |

# **3\. Peran dan Hak Akses**

| Peran | Sumber autentikasi | Hak akses |
| :---- | :---- | :---- |
| Admin | JWT, role admin | Seluruh data semua pengguna melalui /api/v1/admin/\* (CRUD penuh) dan pencatatan audit |
| Pengguna (user) | JWT, role user | Hanya data miliknya: sumber, konfigurasi, analisis, laporan, tautan, histori, dan profil |
| Tamu (guest) | Tidak ada | Hanya GET /api/v1/public/shares/{token} |

Kebijakan akses diimplementasikan dengan Policy Laravel. Admin dilewatkan melalui Gate::before. Setiap resource milik pengguna diperiksa kepemilikannya. Jika tidak cocok, API mengembalikan 404 (bukan 403\) agar keberadaan data tidak bocor.

# **4\. Ruang Lingkup**

**Termasuk** \- Registrasi, masuk, perbarui token, dan keluar dengan JWT akses dan token penyegar. \- Ubah kata sandi dan hapus akun. \- CRUD sumber data: unggah berkas CSV/XLSX, atau tautan Google Sheets publik, atau tautan langsung ke berkas CSV/XLSX publik melalui HTTPS. \- CRUD konfigurasi analisis. \- CRUD analisis, termasuk antrean, status deteksi dan status AI, serta coba ulang. \- CRUD laporan, pencarian kelompok duplikat dengan pagination, dan ekspor CSV. \- CRUD tautan bagikan dengan masa berlaku 1, 7, atau 30 hari, serta pencabutan. \- Histori dan profil pengguna. \- Pengelolaan admin dan log audit.

**Tidak termasuk (v0.1)** \- Antarmuka web admin (dokumen terpisah). \- Spreadsheet privat dan OAuth Google. \- Ubah email dan reset kata sandi yang lupa. \- Notifikasi push. \- Ekspor PDF. \- Pembayaran dan langganan.

# **5\. Alur Utama**

1. Pengguna mengirim sumber: berkas (multipart/form-data) atau tautan (JSON). Untuk berkas, backend memeriksa batas dan mengembalikan daftar kolom serta jumlah baris. Untuk tautan, backend mengambil data lebih dulu, lalu memeriksanya dengan aturan di Bagian 8\.

2. Pengguna membuat analisis dengan source\_id, config\_id, dan ai\_consent: true. Tanpa persetujuan, backend menolak dengan 422\. Jika valid, backend mengembalikan 202 Accepted dengan status queued.

3. Worker antrean menjalankan DetectDuplicates: parsing, normalisasi, dan deteksi duplikat. Setelah selesai, laporan langsung dibuat dengan summary kosong. Status deteksi menjadi done.

4. Job SummarizeReport berjalan terpisah untuk memanggil layanan AI. Jika gagal, laporan tetap ada dan ai\_status menjadi failed atau quota\_exceeded.

5. Aplikasi memeriksa status secara berkala dengan GET /api/v1/analyses/{id}.

6. Pengguna membuka laporan, menambahkan judul atau catatan, lalu membuat tautan bagikan.

7. Tamu membuka tautan melalui GET /api/v1/public/shares/{token} tanpa autentikasi.

# **6\. Kontrak Endpoint**

Semua endpoint berada di bawah /api/v1. Format respons JSON. Kesalahan memakai RFC 7807 (application/problem+json) dengan kolom code (lihat Bagian 9). Daftar memakai cursor pagination dengan per\_page maksimal 50\.

| Metode dan path | Peran | Keterangan |
| :---- | :---- | :---- |
| POST /auth/register | Tamu | Mendaftar. Mengembalikan pengguna dan token |
| POST /auth/login | Tamu | Masuk. Mengembalikan access\_token, refresh\_token, expires\_in |
| POST /auth/refresh | Pemegang refresh token | Memutar token. Token lama dicabut |
| POST /auth/logout | Pengguna | Mencabut refresh token |
| GET, PATCH /me | Pengguna | Profil (nama) |
| DELETE /me | Pengguna | Menghapus akun dengan konfirmasi kata sandi. Ditolak 409 jika ada analisis antre atau berjalan |
| POST /me/password | Pengguna | Mengganti kata sandi dengan current\_password dan password. Refresh token lain dicabut |
| GET /history | Pengguna | Daftar analisis dengan pencarian sumber dan tanggal |
| DELETE /history/{analysis} | Pengguna | Menyembunyikan item histori. Laporan tidak ikut terhapus |
| GET, POST /sources | Pengguna | Daftar dengan pencarian. Tambah berkas atau tautan |
| GET, PATCH, DELETE /sources/{id} | Pengguna | Detail dengan daftar kolom. Ubah nama. Hapus (409 jika ada analisis antre atau berjalan) |
| GET, POST /configs | Pengguna | Daftar dengan pencarian nama. Buat konfigurasi |
| GET, PATCH, DELETE /configs/{id} | Pengguna | Ubah atau hapus konfigurasi. Analisis lama tidak berubah |
| GET, POST /analyses | Pengguna | Daftar dengan filter status, sumber, dan tanggal. Buat analisis (202) |
| GET, PATCH, DELETE /analyses/{id} | Pengguna | Detail. Ubah label atau config\_id (jika config\_id berubah, analisis diantrikan ulang dan ai\_consent wajib dikirim). Hapus beserta laporan dan tautannya |
| POST /analyses/{id}/retry | Pengguna | Deteksi ulang jika status \= failed. Ringkasan ulang jika ai\_status adalah failed atau quota\_exceeded. Tidak meminta persetujuan ulang selama konfigurasi tidak berubah |
| GET /reports | Pengguna | Daftar dengan pencarian judul dan tanggal |
| GET, PATCH, DELETE /reports/{id} | Pengguna | Detail ringkasan. Ubah judul dan catatan. Hapus (mencabut tautannya) |
| GET /reports/{id}/groups | Pengguna | Kelompok duplikat dengan cursor pagination |
| GET /reports/{id}/export?format=csv | Pengguna | Mengunduh berkas CSV. Format lain ditolak |
| GET, POST /shares | Pengguna | Daftar dengan pencarian. Buat tautan (expires\_in\_days ∈ {1, 7, 30}) |
| GET, PATCH /shares/{id} | Pengguna | Detail. Ubah masa berlaku (dihitung ulang dari sekarang) |
| POST /shares/{id}/revoke | Pengguna | Mencabut tautan |
| GET /public/shares/{token} | Tamu | Laporan hanya-baca. Tautan tidak valid, kedaluwarsa, atau dicabut mengembalikan 404 dengan pesan yang sama |
| /admin/users | Admin | CRUD pengguna. Nonaktifkan dan aktifkan akun |
| /admin/sources, /admin/analyses, /admin/reports, /admin/shares | Admin | Baca dan ubah seluruh data. Hapus dicatat di audit log |
| GET /admin/audit-logs | Admin | Log tindakan admin dan kegagalan masuk |

# **7\. Model Data**

| Tabel | Kolom utama | Relasi |
| :---- | :---- | :---- |
| users | id, name, email (unik), password, role (admin, user), is\_active, timestamps | Memiliki banyak sources, configs, analyses, shares |
| refresh\_tokens | id, user\_id, token\_hash (unik), expires\_at, revoked\_at | Milik users |
| sources | id, user\_id, type (file, link), name, original\_name, storage\_path, source\_url, sheet\_gid, columns (JSON), row\_count, timestamps | Milik users. Dipakai analyses |
| configs | id, user\_id, name, key\_columns (JSON), normalize\_case (bool), normalize\_trim (bool), timestamps | Milik users. Dipakai analyses |
| analyses | id, user\_id, source\_id (nullable), config\_id (nullable), label, status (queued, processing, done, failed), ai\_status (pending, ok, failed, quota\_exceeded), ai\_error (nullable), ai\_consent\_at, error\_message (nullable), hidden\_at (nullable), started\_at, finished\_at, timestamps | Milik sources dan configs. Memiliki satu report |
| reports | id, analysis\_id (unik), user\_id, title, notes, summary (nullable), duplicate\_group\_count, affected\_row\_count, ai\_model (nullable), timestamps | Milik analyses. Memiliki banyak report\_groups dan shares |
| report\_groups | id, report\_id, key\_value, row\_numbers (JSON), row\_count | Milik reports |
| shares | id, user\_id, report\_id, token\_hash (unik), expires\_at, revoked\_at, timestamps | Milik reports |
| audit\_logs | id, actor\_id (nullable), action, target\_type, target\_id, ip, created\_at | Mencatat tindakan admin dan kegagalan masuk |

Aturan data: \- Token tautan dan token penyegar hanya disimpan sebagai hash SHA-256. Token asli dikembalikan sekali saat dibuat. \- status pada analyses hanya menggambarkan deteksi duplikat. Status AI berada di ai\_status. Keduanya terpisah. \- Laporan dibuat setelah deteksi selesai, sehingga kegagalan AI tidak menghilangkan hasil deteksi. \- Penghapusan sumber ditolak (409) jika ada analisis dengan status queued atau processing. \- Menghapus analisis menghapus laporan, kelompok laporan, dan tautannya. Menghapus sumber tidak menghapus analisis yang sudah selesai (source\_id menjadi null). \- Menghapus konfigurasi tidak mengubah analisis yang sudah dibuat (config\_id menjadi null, dan nama konfigurasi disalin ke analyses.label saat analisis dibuat). \- Menghapus akun menghapus seluruh data dan berkas milik pengguna secara permanen.

# **8\. Pemrosesan Analisis**

**Pengambilan data** \- Berkas: dibaca dari disk privat. Nama berkas disanitasi. Tipe diperiksa dengan ekstensi dan MIME, dengan ukuran maksimal 5 MB. \- Tautan Google Sheets publik: ID dan gid diambil dari URL, lalu diubah menjadi URL ekspor CSV https\://docs.google.com/spreadsheets/d/{id}/export?format=csv\&gid={gid}. Pola ini harus diuji dengan beberapa sheet publik sebelum diandalkan. \- Tautan berkas CSV atau XLSX publik: diambil langsung. \- Validasi respons sebelum data dipakai: \- Hanya HTTPS. Redirect maksimal 3 kali, dan setiap tujuan diperiksa ulang. Redirect ke accounts.google.com ditolak. \- Content-Type harus text/csv, text/plain, application/octet-stream, atau MIME XLSX. text/html ditolak, dan body yang diawali \<\!doctype atau \<html juga ditolak. Keduanya menghasilkan kode SOURCE\_NOT\_PUBLIC. \- Struktur minimal: ada baris header dan satu baris data. \- Perlindungan SSRF: DNS dicek agar tidak mengarah ke alamat privat, loopback, atau link-local. Timeout 10 detik. Pembacaan dihentikan saat melewati 5 MB.

**Batas dan parsing** \- Batas: 5.000 baris dan 30 kolom. Untuk XLSX, ukuran isi tidak terkompresi maksimal 100 MB, dan jumlah baris serta kolom dicek dari metadata sheet sebelum parsing penuh. \- CSV dibaca secara streaming, sehingga tidak dimuat seluruhnya ke memori. \- Melampaui batas membuat analisis gagal dengan kode SOURCE\_LIMIT dan alasan yang jelas. \- Normalisasi kolom kunci sesuai konfigurasi (trim dan huruf kecil). \- Baris dikelompokkan berdasarkan nilai kunci gabungan. Kelompok dengan lebih dari satu baris menjadi kelompok duplikat. \- Target: deteksi 5.000 baris selesai dalam 10 detik untuk CSV dan 20 detik untuk XLSX, tidak termasuk waktu AI.

**Ringkasan AI (SummarizeReport)** \- Payload hanya berisi jumlah baris, jumlah kelompok duplikat, jumlah baris terdampak, statistik per kolom kunci, konfigurasi, dan sampel maksimal 20 baris. Seluruh berkas tidak pernah dikirim. \- Layanan: Gemini API tier gratis dengan model Flash. Pemanggilan melalui antarmuka AiSummarizer agar penyedia dapat diganti. Timeout 30 detik dengan satu kali coba ulang. \- Kunci API hanya dibaca dari konfigurasi server. \- Kuota: 10 ringkasan per pengguna per hari, dan 200 ringkasan per hari untuk seluruh sistem (zona waktu WIB). Laju permintaan ke AI maksimal 8 per menit. Batas 250 per hari dan 10 per menit dari Gemini API gratis menjadi acuan. \- Jika kuota pengguna atau sistem habis, ai\_status menjadi quota\_exceeded dan API membalas 429 dengan kode AI\_QUOTA\_EXCEEDED dan retry\_after. \- Jika AI gagal, ai\_status menjadi failed dan ai\_error terisi. Hasil deteksi tetap tersimpan. \- Ringkasan diberi label bahwa dibuat oleh AI dan dapat mengandung kesalahan.

**Antrean dan deployment** \- Job memakai driver antrean database. Percobaan maksimal 2 kali dengan jeda. \- Worker queue:work harus berjalan terus-menerus. Dukungan proses latar belakang di Wasmer edge belum terverifikasi. Jika tidak didukung, worker dijalankan di host terpisah (misalnya VPS kecil atau laptop saat demo). \- Analisis yang gagal dapat diantrikan ulang melalui POST /analyses/{id}/retry.

# **9\. Persyaratan Keamanan**

* Login dibatasi 5 percobaan gagal per 15 menit per akun dan per IP. Kegagalan dicatat di audit\_logs.

* Kata sandi di-hash dengan bcrypt atau argon2id.

* Access token berumur 15 menit. Refresh token berumur 30 hari, diputar setiap kali dipakai, dan dicabut saat keluar atau saat kata sandi diganti.

* Validasi input dilakukan dengan Form Request. Semua query memakai Eloquent atau query builder berparameter.

* Respons error memakai RFC 7807 dengan kolom code. Kode yang dipakai: VALIDATION\_FAILED, SOURCE\_NOT\_PUBLIC, SOURCE\_UNSUPPORTED, SOURCE\_LIMIT, AI\_CONSENT\_REQUIRED, AI\_QUOTA\_EXCEEDED, AI\_UNAVAILABLE, dan CONFLICT. Stack trace tidak pernah dikirim ke klien.

* Endpoint publik tautan dibatasi 60 permintaan per menit per IP.

* Kredensial basis data dan kunci AI tidak masuk ke repositori. Gunakan .env dan .env.example tanpa nilai rahasia.

* Data mentah berkas dan kunci API tidak boleh tercatat di log.

* Admin menjalankan aksi ubah dan hapus dengan audit log.

* Kebijakan privasi mengikuti outline yang disepakati di SRS Bagian 6\.

# **10\. Persyaratan Nonfungsional**

* Respons CRUD p95 di bawah 500 ms dengan 50 pengguna konkuren.

* Unggah berkas 5 MB selesai dalam 15 detik pada koneksi 4G, diukur dari sisi klien.

* Setiap endpoint memiliki uji otomatis untuk kasus sukses, validasi gagal, tidak terautentikasi, dan tidak berwenang.

* Cakupan uji untuk logika analisis (normalisasi, deteksi duplikat, batas, dan validasi sumber) minimal 80%.

* Log aplikasi dengan level yang jelas. Tidak ada data mentah berkas atau kunci API dalam log.

* Dokumentasi API dalam format OpenAPI 3 dan dapat dibuka dari server lokal.

* Basis data MySQL 8\. Migrasi dan seeder untuk akun admin awal.

# **11\. Kriteria Penerimaan**

1. Pengguna dapat mendaftar, masuk, memperbarui token, dan keluar. Refresh token lama tidak dapat dipakai lagi setelah diputar.

2. Pengguna A tidak dapat membaca, mengubah, atau menghapus sumber, analisis, laporan, atau tautan milik pengguna B. Respons 404\.

3. Unggah CSV 5.000 baris dan 10 kolom mengembalikan daftar kolom dan jumlah baris.

4. Tautan Google Sheets publik diterima. Tautan privat (termasuk yang mengarah ke halaman login), skema HTTP, dan alamat privat ditolak dengan kode yang sesuai.

5. Membuat analisis tanpa ai\_consent ditolak dengan 422 AI\_CONSENT\_REQUIRED. Dengan persetujuan, respons 202 dengan status queued.

6. Setelah deteksi selesai, status \= done dan laporan dapat dibuka. Kelompok duplikat dapat dipaginasi walaupun ringkasan AI belum tersedia.

7. Jika AI gagal, ai\_status dan ai\_error terisi. Retry ringkasan tidak meminta persetujuan ulang selama konfigurasi tidak berubah.

8. Jika kuota ringkasan habis, API membalas 429 AI\_QUOTA\_EXCEEDED dengan retry\_after.

9. Tautan dibuat dengan masa berlaku 1, 7, atau 30 hari. Nilai lain ditolak. Token asli hanya muncul sekali.

10. GET /public/shares/{token} mengembalikan laporan tanpa autentikasi. Token dicabut, kedaluwarsa, atau salah menghasilkan respons 404 yang identik.

11. Penghapusan sumber dengan analisis antre ditolak dengan 409\.

12. Pengguna dapat mengganti kata sandi dengan memasukkan kata sandi lama, dan dapat menghapus akun dengan konfirmasi kata sandi.

13. Admin dapat melihat dan mengubah seluruh data. Setiap aksi ubah dan hapus tercatat di audit log.

# **12\. Risiko dan Keputusan**

| No | Hal | Status | Tindakan |
| :---- | :---- | :---- | :---- |
| 1 | Penyedia AI | Diputuskan: Gemini API tier gratis (model Flash) | Pantau batas kuota di AI Studio. Kuota sudah disesuaikan |
| 2 | Paket JWT | Diputuskan: PHP-Open-Source-Saver/jwt-auth | Cek rilis terbaru dan kompatibilitas versi Laravel sebelum dipasang |
| 3 | Pola URL ekspor Google Sheets | Terbuka | Uji dengan beberapa sheet publik di Fase 2 dan catat hasilnya |
| 4 | Hosting Wasmer edge: queue worker | Terbuka, perlu verifikasi | Uji di Fase 0\. Jika tidak didukung, worker dijalankan di host terpisah |
| 5 | Hosting Wasmer edge: koneksi MySQL | Terbuka, perlu verifikasi | Uji koneksi dari runtime edge sebelum Fase 1 |
| 6 | Batas nilai | Diputuskan (5 MB, 5.000 baris, 30 kolom, 10 AI per pengguna per hari, 200 per hari global, 8 per menit) | Sesuaikan setelah pengujian di Wasmer |
| 7 | Kebijakan privasi | Outline disepakati (SRS Bagian 6\) | Dokumen lengkap disiapkan sebelum demo |
| 8 | Ekspor PDF | Di luar v0.1 | Keputusan setelah v0.1 |
| 9 | Mengubah konfigurasi analisis | Diputuskan: analisis diantrikan ulang saat config\_id berubah | Konsisten dengan SRS |

# **13\. Rencana Pengerjaan**

| Fase | Isi | Keluaran |
| :---- | :---- | :---- |
| 0 | Verifikasi Wasmer edge: queue worker, koneksi MySQL, dan batas memori | Catatan hasil uji. Keputusan hosting worker |
| 1 | Proyek Laravel, MySQL, JWT, peran, registrasi dan login, refresh, logout | Auth lulus uji |
| 2 | Sumber data (berkas dan tautan), validasi redirect dan Content-Type, konfigurasi | CRUDS sumber dan konfigurasi. Uji Google Sheets publik |
| 3 | Analisis, job DetectDuplicates, job SummarizeReport, adapter Gemini, kuota, status, retry | Analisis berjalan end-to-end |
| 4 | Laporan, ekspor CSV, tautan bagikan, endpoint publik | Alur bagikan lulus uji |
| 5 | Histori, profil, ubah kata sandi, hapus akun, admin, audit log | Seluruh endpoint pada Bagian 6 tersedia |
| 6 | Uji, OpenAPI, README (termasuk cara menjalankan worker) | Cakupan uji dan dokumentasi terpenuhi |

