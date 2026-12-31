<?php

namespace Database\Seeders;

use App\Models\Analysis;
use App\Models\AuditLog;
use App\Models\Config;
use App\Models\Report;
use App\Models\ReportGroup;
use App\Models\Share;
use App\Models\Source;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public const DEMO_PUBLIC_SHARE_TOKEN = 'AdoubleeDemoPublicShareToken202600000001';

    public const DEMO_EXPIRED_SHARE_TOKEN = 'AdoubleeDemoExpiredShareToken20260000002';

    public const DEMO_REVOKED_SHARE_TOKEN = 'AdoubleeDemoRevokedShareToken20260000003';

    public function run(): void
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $adminEmail = (string) config('adoublee.admin_email', 'admin@adoublee.test');

        $admin = User::where('email', $adminEmail)->first();
        if (! $admin instanceof User) {
            $admin = User::updateOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => (string) config('adoublee.admin_name', 'Administrator'),
                    'password' => Hash::make((string) config('adoublee.admin_password', 'password')),
                    'role' => 'admin',
                    'is_active' => true,
                    'email_verified_at' => $now->subDays(45),
                ],
            );
        }

        $users = ['admin' => $admin];

        $userSpecs = [
            'rina' => ['name' => 'Rina Pratama', 'email' => 'rina@adoublee.test', 'active' => true, 'days_ago' => 44],
            'budi' => ['name' => 'Budi Santoso', 'email' => 'budi@adoublee.test', 'active' => true, 'days_ago' => 41],
            'dewi' => ['name' => 'Dewi Kusuma', 'email' => 'dewi@adoublee.test', 'active' => true, 'days_ago' => 35],
            'fajar' => ['name' => 'Fajar Nugroho', 'email' => 'fajar@adoublee.test', 'active' => true, 'days_ago' => 28],
            'nadia' => ['name' => 'Nadia Putri', 'email' => 'nadia@adoublee.test', 'active' => true, 'days_ago' => 21],
            'hendra' => ['name' => 'Hendra Wijaya', 'email' => 'hendra@adoublee.test', 'active' => true, 'days_ago' => 14],
            'siti' => ['name' => 'Siti Nonaktif', 'email' => 'siti@adoublee.test', 'active' => false, 'days_ago' => 38],
        ];

        foreach ($userSpecs as $key => $spec) {
            $user = User::updateOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'password' => Hash::make('password'),
                    'role' => 'user',
                    'is_active' => $spec['active'],
                    'email_verified_at' => $now->subDays($spec['days_ago']),
                ],
            );
            $this->stampTimestamps('users', $user->id, $now->subDays($spec['days_ago'])->utc());
            $users[$key] = $user;
        }

        // 16 sumber data: 11 file CSV nyata di disk private + 5 tautan Google Sheets/HTTPS
        $sourceSpecs = [
            'pelanggan' => ['owner' => 'rina', 'name' => 'Pelanggan Q4 2026', 'type' => 'file', 'file' => 'pelanggan_q4_2026.csv', 'columns' => ['id', 'nama', 'email', 'telepon'], 'rows' => 1240, 'days_ago' => 0, 'hour' => 9],
            'mahasiswa' => ['owner' => 'rina', 'name' => 'Data Mahasiswa PAM 2026', 'type' => 'file', 'file' => 'mahasiswa_pam_2026.csv', 'columns' => ['nim', 'nama', 'prodi', 'email'], 'rows' => 980, 'days_ago' => 1, 'hour' => 11],
            'monitoring_harian' => ['owner' => 'admin', 'name' => 'Snapshot CRM Nasional', 'type' => 'file', 'file' => 'snapshot_crm_nasional.csv', 'columns' => ['id', 'nama', 'email', 'kota'], 'rows' => 3450, 'days_ago' => 2, 'hour' => 10],
            'vendor' => ['owner' => 'budi', 'name' => 'Daftar Vendor 2026', 'type' => 'file', 'file' => 'vendor_2026.csv', 'columns' => ['kode_vendor', 'nama_vendor', 'email'], 'rows' => 640, 'days_ago' => 3, 'hour' => 14],
            'transaksi_des' => ['owner' => 'dewi', 'name' => 'Transaksi Desember 2026', 'type' => 'file', 'file' => 'transaksi_desember_2026.csv', 'columns' => ['no_invoice', 'email', 'nominal', 'tanggal'], 'rows' => 2890, 'days_ago' => 4, 'hour' => 13],
            'sku_gudang' => ['owner' => 'fajar', 'name' => 'Katalog SKU Gudang A', 'type' => 'file', 'file' => 'katalog_sku_gudang_a.csv', 'columns' => ['kode_sku', 'nama_produk', 'kategori'], 'rows' => 1650, 'days_ago' => 5, 'hour' => 15],
            'alumni' => ['owner' => 'nadia', 'name' => 'Direktori Alumni 2020-2026', 'type' => 'file', 'file' => 'direktori_alumni.csv', 'columns' => ['nim', 'nama', 'email', 'angkatan'], 'rows' => 1420, 'days_ago' => 6, 'hour' => 16],
            'sheets_seminar' => ['owner' => 'rina', 'name' => 'Google Sheets Peserta Seminar', 'type' => 'link', 'url' => 'https://docs.google.com/spreadsheets/d/1DemoAdoubleePublicSheet2026/edit#gid=0', 'gid' => '0', 'columns' => ['nama', 'email', 'kota'], 'rows' => 860, 'days_ago' => 8, 'hour' => 10],
            'karyawan_cabang' => ['owner' => 'admin', 'name' => 'Data Karyawan Multi Cabang', 'type' => 'file', 'file' => 'karyawan_cabang.csv', 'columns' => ['nik', 'nama', 'email', 'cabang'], 'rows' => 1980, 'days_ago' => 11, 'hour' => 9],
            'sheets_mitra' => ['owner' => 'budi', 'name' => 'Google Sheets Mitra Distribusi', 'type' => 'link', 'url' => 'https://docs.google.com/spreadsheets/d/1DemoMitraDistribusi2026/edit#gid=101', 'gid' => '101', 'columns' => ['kode_vendor', 'nama_vendor', 'kota'], 'rows' => 520, 'days_ago' => 15, 'hour' => 11],
            'member_loyalty' => ['owner' => 'hendra', 'name' => 'Member Loyalty Retail', 'type' => 'file', 'file' => 'member_loyalty.csv', 'columns' => ['id', 'nama', 'email', 'telepon'], 'rows' => 2340, 'days_ago' => 19, 'hour' => 14],
            'sheets_beasiswa' => ['owner' => 'dewi', 'name' => 'Google Sheets Pendaftar Beasiswa', 'type' => 'link', 'url' => 'https://docs.google.com/spreadsheets/d/1DemoBeasiswa2026/edit#gid=0', 'gid' => '0', 'columns' => ['nik', 'nama', 'email'], 'rows' => 1120, 'days_ago' => 23, 'hour' => 10],
            'inventaris_lab' => ['owner' => 'fajar', 'name' => 'Inventaris Aset Lab', 'type' => 'file', 'file' => 'inventaris_aset_lab.csv', 'columns' => ['kode_sku', 'nama_aset', 'lokasi'], 'rows' => 480, 'days_ago' => 27, 'hour' => 13],
            'sheets_survei' => ['owner' => 'nadia', 'name' => 'Google Sheets Survei Kepuasan', 'type' => 'link', 'url' => 'https://docs.google.com/spreadsheets/d/1DemoSurvei2026/edit#gid=55', 'gid' => '55', 'columns' => ['email', 'nama', 'skor'], 'rows' => 760, 'days_ago' => 32, 'hour' => 16],
            'supplier_raw' => ['owner' => 'hendra', 'name' => 'Arsip Supplier Q3 2026', 'type' => 'file', 'file' => 'arsip_supplier_q3.csv', 'columns' => ['kode_vendor', 'nama_vendor', 'telepon'], 'rows' => 890, 'days_ago' => 36, 'hour' => 10],
            'sheets_arsip' => ['owner' => 'admin', 'name' => 'Arsip Leads Q2 (HTTPS CSV)', 'type' => 'link', 'url' => 'https://data.adoublee.example/exports/leads_q2_2026.csv', 'gid' => null, 'columns' => ['nama', 'email', 'telepon'], 'rows' => 1540, 'days_ago' => 40, 'hour' => 15],
        ];

        /** @var array<string, Source> $sources */
        $sources = [];
        foreach ($sourceSpecs as $key => $spec) {
            $owner = $users[$spec['owner']];
            $storagePath = null;
            $originalName = null;
            $sourceUrl = null;
            $sheetGid = null;

            if ($spec['type'] === 'file') {
                $originalName = $spec['file'];
                $storagePath = "sources/users/{$owner->id}/{$originalName}";
                Storage::disk('private')->put($storagePath, $this->buildSampleCsv($spec['columns'], $key));
            } else {
                $sourceUrl = $spec['url'];
                $sheetGid = $spec['gid'];
            }

            $source = Source::updateOrCreate(
                ['user_id' => $owner->id, 'name' => $spec['name']],
                [
                    'type' => $spec['type'],
                    'original_name' => $originalName,
                    'storage_path' => $storagePath,
                    'source_url' => $sourceUrl,
                    'sheet_gid' => $sheetGid,
                    'columns' => $spec['columns'],
                    'row_count' => $spec['rows'],
                    'status' => 'ready',
                ],
            );

            $createdAt = $now->subDays($spec['days_ago'])->setTime($spec['hour'], 15)->utc();
            $this->stampTimestamps('sources', $source->id, $createdAt);
            $sources[$key] = $source;
        }

        // 10 konfigurasi analisis (single-key & composite-key)
        $configSpecs = [
            'email_rina' => ['owner' => 'rina', 'name' => 'Cek Duplikat Email', 'keys' => ['email'], 'case' => true, 'trim' => true],
            'email_telp_rina' => ['owner' => 'rina', 'name' => 'Cek Email & Telepon', 'keys' => ['email', 'telepon'], 'case' => true, 'trim' => true],
            'nim_rina' => ['owner' => 'rina', 'name' => 'Cek NIM Mahasiswa', 'keys' => ['nim'], 'case' => true, 'trim' => true],
            'crm_admin' => ['owner' => 'admin', 'name' => 'Audit Email CRM Global', 'keys' => ['email'], 'case' => true, 'trim' => true],
            'nik_nama_admin' => ['owner' => 'admin', 'name' => 'Cek NIK & Nama Karyawan', 'keys' => ['nik', 'nama'], 'case' => true, 'trim' => true],
            'vendor_budi' => ['owner' => 'budi', 'name' => 'Cek Kode Vendor', 'keys' => ['kode_vendor'], 'case' => true, 'trim' => true],
            'invoice_dewi' => ['owner' => 'dewi', 'name' => 'Cek Nomor Invoice', 'keys' => ['no_invoice'], 'case' => true, 'trim' => true],
            'sku_fajar' => ['owner' => 'fajar', 'name' => 'Cek Kode SKU Ketat', 'keys' => ['kode_sku'], 'case' => false, 'trim' => true],
            'alumni_nadia' => ['owner' => 'nadia', 'name' => 'Cek NIM & Email Alumni', 'keys' => ['nim', 'email'], 'case' => true, 'trim' => true],
            'loyalty_hendra' => ['owner' => 'hendra', 'name' => 'Cek Member Telepon & Email', 'keys' => ['telepon', 'email'], 'case' => true, 'trim' => true],
        ];

        /** @var array<string, Config> $configs */
        $configs = [];
        foreach ($configSpecs as $key => $spec) {
            $owner = $users[$spec['owner']];
            $configs[$key] = Config::updateOrCreate(
                ['user_id' => $owner->id, 'name' => $spec['name']],
                [
                    'key_columns' => $spec['keys'],
                    'normalize_case' => $spec['case'],
                    'normalize_trim' => $spec['trim'],
                ],
            );
        }

        // 36 analisis tersebar di 45 hari terakhir (7 hari terakhir & 6 minggu penuh terisi)
        $analysisSpecs = [
            // Hari ini (0d)
            ['key' => 'pelanggan_q4', 'owner' => 'rina', 'source' => 'pelanggan', 'config' => 'email_rina', 'label' => 'Audit Pelanggan Q4 2026', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 0, 'hour' => 9, 'groups' => 6, 'rows' => 15, 'title' => 'Laporan Duplikat Pelanggan Q4 2026', 'notes' => 'Prioritaskan penggabungan data Doni Pratama sebelum kirim invoice.', 'summary' => 'Ditemukan 6 kelompok duplikasi email yang memengaruhi 15 baris pelanggan akibat perbedaan kapitalisasi dan spasi di tepi nilai.', 'sample_groups' => 6],
            ['key' => 'crm_today', 'owner' => 'admin', 'source' => 'monitoring_harian', 'config' => 'crm_admin', 'label' => 'Audit CRM Harian Nasional', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 0, 'hour' => 11, 'groups' => 24, 'rows' => 61, 'title' => 'Laporan Snapshot CRM Nasional', 'notes' => 'Lonjakan duplikat dari impor formulir landing page.', 'summary' => 'Terdapat 24 kelompok duplikasi email (61 baris terdampak) terutama dari sumber formulir kampanye akhir tahun.', 'sample_groups' => 6],
            ['key' => 'queue_live_1', 'owner' => 'fajar', 'source' => 'sku_gudang', 'config' => 'sku_fajar', 'label' => 'Validasi Ulang SKU Gudang A', 'status' => 'queued', 'ai_status' => 'pending', 'days_ago' => 0, 'hour' => 12],
            ['key' => 'proc_live_1', 'owner' => 'admin', 'source' => 'karyawan_cabang', 'config' => 'nik_nama_admin', 'label' => 'Sinkronisasi NIK Cabang Timur', 'status' => 'processing', 'ai_status' => 'pending', 'days_ago' => 0, 'hour' => 12],

            // 1 hari lalu
            ['key' => 'mahasiswa_pam', 'owner' => 'rina', 'source' => 'mahasiswa', 'config' => 'nim_rina', 'label' => 'Audit Mahasiswa PAM 2026', 'status' => 'done', 'ai_status' => 'failed', 'ai_error' => 'Timeout menghubungi penyedia AI.', 'days_ago' => 1, 'hour' => 10, 'groups' => 12, 'rows' => 28, 'title' => 'Laporan Duplikat Mahasiswa PAM 2026', 'notes' => 'Ringkasan AI gagal dimuat, klik Retry Ringkasan untuk mencoba ulang.', 'summary' => null, 'sample_groups' => 4],
            ['key' => 'loyalty_d1', 'owner' => 'hendra', 'source' => 'member_loyalty', 'config' => 'loyalty_hendra', 'label' => 'Pembersihan Member Loyalty', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 1, 'hour' => 15, 'groups' => 17, 'rows' => 42, 'title' => 'Laporan Member Loyalty Retail', 'notes' => null, 'summary' => 'Teridentifikasi 17 kelompok duplikat kombinasi telepon dan email (42 baris) pada pendaftar aplikasi ritel.', 'sample_groups' => 4],

            // 2 hari lalu
            ['key' => 'transaksi_d2', 'owner' => 'dewi', 'source' => 'transaksi_des', 'config' => 'invoice_dewi', 'label' => 'Audit Invoice Desember Batch 2', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 2, 'hour' => 9, 'groups' => 38, 'rows' => 96, 'title' => 'Laporan Duplikat Invoice Desember Batch 2', 'notes' => 'Wajib rekonsiliasi keuangan sebelum tutup buku.', 'summary' => 'Ditemukan 38 kelompok duplikasi nomor invoice (96 baris terdampak) yang mengindikasikan unggah ganda dari sistem kasir.', 'sample_groups' => 6],
            ['key' => 'sheets_d2', 'owner' => 'rina', 'source' => 'sheets_seminar', 'config' => 'email_rina', 'label' => 'Audit Peserta Seminar (Sheets)', 'status' => 'done', 'ai_status' => 'quota_exceeded', 'ai_error' => 'Batas permintaan AI per pengguna per hari tercapai.', 'days_ago' => 2, 'hour' => 16, 'groups' => 7, 'rows' => 16, 'title' => 'Laporan Peserta Seminar (Google Sheets)', 'notes' => null, 'summary' => null, 'sample_groups' => 3],

            // 3 hari lalu
            ['key' => 'vendor_budi', 'owner' => 'budi', 'source' => 'vendor', 'config' => 'vendor_budi', 'label' => 'Audit Vendor 2026', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 3, 'hour' => 11, 'groups' => 9, 'rows' => 21, 'title' => 'Laporan Duplikat Vendor 2026', 'notes' => 'Periksa ulang kode VND-001 dengan tim pengadaan.', 'summary' => 'Terdapat 9 kelompok duplikasi kode vendor (21 baris) akibat variasi huruf besar/kecil dan akhiran nama badan usaha.', 'sample_groups' => 3],
            ['key' => 'gagal_d3', 'owner' => 'rina', 'source' => 'pelanggan', 'config' => 'nim_rina', 'label' => 'Audit Gagal (Kolom Tidak Cocok)', 'status' => 'failed', 'ai_status' => 'pending', 'error_message' => 'Kolom kunci tidak ditemukan pada sumber: nim', 'days_ago' => 3, 'hour' => 14],
            ['key' => 'crm_d3', 'owner' => 'admin', 'source' => 'monitoring_harian', 'config' => 'crm_admin', 'label' => 'Cek Duplikat CRM Regional Jawa', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 3, 'hour' => 17, 'groups' => 15, 'rows' => 37, 'title' => 'Laporan CRM Regional Jawa', 'notes' => null, 'summary' => 'Sebanyak 15 grup email terdeteksi berulang pada wilayah operasional Jawa Barat dan Jawa Timur.', 'sample_groups' => 3],

            // 4 hari lalu
            ['key' => 'sku_d4', 'owner' => 'fajar', 'source' => 'sku_gudang', 'config' => 'sku_fajar', 'label' => 'Audit Katalog SKU Gudang A', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 4, 'hour' => 10, 'groups' => 19, 'rows' => 44, 'title' => 'Laporan Duplikat SKU Gudang A', 'notes' => 'Perbaiki kode barang sebelum stock opname.', 'summary' => 'Ditemukan 19 kode SKU duplikat (44 baris) yang sebagian besar berasal dari migrasi spreadsheet lama.', 'sample_groups' => 4],
            ['key' => 'queue_d4', 'owner' => 'nadia', 'source' => 'alumni', 'config' => 'alumni_nadia', 'label' => 'Antrean Validasi Alumni Batch B', 'status' => 'queued', 'ai_status' => 'pending', 'days_ago' => 4, 'hour' => 15],

            // 5 hari lalu
            ['key' => 'alumni_d5', 'owner' => 'nadia', 'source' => 'alumni', 'config' => 'alumni_nadia', 'label' => 'Audit Direktori Alumni 2026', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 5, 'hour' => 9, 'groups' => 14, 'rows' => 31, 'title' => 'Laporan Direktori Alumni 2026', 'notes' => null, 'summary' => 'Sebanyak 14 pasangan NIM dan email tercatat ganda pada angkatan 2021 dan 2023.', 'sample_groups' => 3],
            ['key' => 'proc_d5', 'owner' => 'dewi', 'source' => 'sheets_beasiswa', 'config' => 'crm_admin', 'label' => 'Verifikasi Beasiswa Tahap 2', 'status' => 'processing', 'ai_status' => 'pending', 'days_ago' => 5, 'hour' => 13],

            // 6 hari lalu
            ['key' => 'karyawan_d6', 'owner' => 'admin', 'source' => 'karyawan_cabang', 'config' => 'nik_nama_admin', 'label' => 'Audit Karyawan Cabang Barat', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 6, 'hour' => 11, 'groups' => 29, 'rows' => 68, 'title' => 'Laporan Karyawan Cabang Barat', 'notes' => 'Koordinasikan pembersihan NIK ganda ke HRD.', 'summary' => 'Terdeteksi 29 grup duplikasi kombinasi NIK dan nama (68 baris) akibat pencatatan ganda mutasi cabang.', 'sample_groups' => 5],
            ['key' => 'pelanggan_d6', 'owner' => 'rina', 'source' => 'pelanggan', 'config' => 'email_telp_rina', 'label' => 'Cek Email & Telepon Mingguan', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 6, 'hour' => 16, 'groups' => 4, 'rows' => 9, 'title' => 'Laporan Email & Telepon Mingguan', 'notes' => null, 'summary' => 'Hanya 4 kelompok duplikat ditemukan pada pencocokan ketat dua kolom kunci.', 'sample_groups' => 2],

            // Minggu ke-2 (7–13 hari lalu)
            ['key' => 'crm_d8', 'owner' => 'admin', 'source' => 'monitoring_harian', 'config' => 'crm_admin', 'label' => 'Audit CRM Pekan 4 Desember', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 8, 'hour' => 10, 'groups' => 22, 'rows' => 54, 'title' => 'Laporan CRM Pekan 4 Desember', 'notes' => null, 'summary' => 'Ditemukan 22 kelompok duplikat email pelanggan aktif pada pekan keempat.', 'sample_groups' => 3],
            ['key' => 'mitra_d9', 'owner' => 'budi', 'source' => 'sheets_mitra', 'config' => 'vendor_budi', 'label' => 'Cek Mitra Distribusi Online', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 9, 'hour' => 14, 'groups' => 8, 'rows' => 18, 'title' => 'Laporan Mitra Distribusi Online', 'notes' => null, 'summary' => 'Terdapat 8 kode mitra duplikat pada lembar kerja distribusi regional.', 'sample_groups' => 2],
            ['key' => 'transaksi_d10', 'owner' => 'dewi', 'source' => 'transaksi_des', 'config' => 'invoice_dewi', 'label' => 'Audit Invoice Desember Batch 1', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 10, 'hour' => 11, 'groups' => 16, 'rows' => 36, 'title' => 'Laporan Invoice Desember Batch 1', 'notes' => null, 'summary' => 'Sebanyak 16 nomor invoice muncul lebih dari sekali akibat sinkronisasi ulang ERP.', 'sample_groups' => 3],
            ['key' => 'gagal_d12', 'owner' => 'budi', 'source' => 'sheets_mitra', 'config' => 'vendor_budi', 'label' => 'Cek Sheet Mitra (Timeout)', 'status' => 'failed', 'ai_status' => 'pending', 'error_message' => 'Gagal membaca data: Timeout mengunduh tautan eksternal.', 'days_ago' => 12, 'hour' => 16],
            ['key' => 'loyalty_d13', 'owner' => 'hendra', 'source' => 'member_loyalty', 'config' => 'loyalty_hendra', 'label' => 'Audit Member Loyalty Awal Des', 'status' => 'done', 'ai_status' => 'failed', 'ai_error' => 'Penyedia AI mengembalikan HTTP 503.', 'days_ago' => 13, 'hour' => 15, 'groups' => 11, 'rows' => 25, 'title' => 'Laporan Member Loyalty Awal Desember', 'notes' => null, 'summary' => null, 'sample_groups' => 2],

            // Minggu ke-3 (14–20 hari lalu)
            ['key' => 'beasiswa_d15', 'owner' => 'dewi', 'source' => 'sheets_beasiswa', 'config' => 'crm_admin', 'label' => 'Audit Pendaftar Beasiswa 2026', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 15, 'hour' => 9, 'groups' => 13, 'rows' => 29, 'title' => 'Laporan Pendaftar Beasiswa 2026', 'notes' => 'Verifikasi pendaftar dengan email sama.', 'summary' => 'Ditemukan 13 grup email ganda dari peserta yang mengisi formulir pendaftaran lebih dari sekali.', 'sample_groups' => 2],
            ['key' => 'karyawan_d16', 'owner' => 'admin', 'source' => 'karyawan_cabang', 'config' => 'nik_nama_admin', 'label' => 'Audit Karyawan Tengah Bulan', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 16, 'hour' => 13, 'groups' => 11, 'rows' => 26, 'title' => 'Laporan Karyawan Tengah Bulan', 'notes' => null, 'summary' => 'Total 11 grup duplikat NIK dan nama ditemukan pada gabungan data kontrak.', 'sample_groups' => 2],
            ['key' => 'pelanggan_d18', 'owner' => 'rina', 'source' => 'pelanggan', 'config' => 'email_rina', 'label' => 'Audit Pelanggan Pekan 2 Des', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 18, 'hour' => 10, 'groups' => 9, 'rows' => 20, 'title' => 'Laporan Pelanggan Pekan 2 Desember', 'notes' => null, 'summary' => 'Duplikasi menurun dibandingkan pekan pertama setelah normalisasi impor CSV.', 'sample_groups' => 2],
            ['key' => 'sku_d20', 'owner' => 'fajar', 'source' => 'inventaris_lab', 'config' => 'sku_fajar', 'label' => 'Cek Inventaris Aset Lab', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 20, 'hour' => 15, 'groups' => 6, 'rows' => 13, 'title' => 'Laporan Inventaris Aset Lab', 'notes' => null, 'summary' => 'Ditemukan 6 kode aset lab tercatat ganda pada daftar ruang server.', 'sample_groups' => 2],

            // Minggu ke-4 (21–27 hari lalu)
            ['key' => 'survei_d22', 'owner' => 'nadia', 'source' => 'sheets_survei', 'config' => 'alumni_nadia', 'label' => 'Audit Survei Kepuasan Layanan', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 22, 'hour' => 10, 'groups' => 10, 'rows' => 24, 'title' => 'Laporan Survei Kepuasan Layanan', 'notes' => null, 'summary' => 'Sebanyak 10 responden mengirimkan survei ganda menggunakan email institusi yang sama.', 'sample_groups' => 2],
            ['key' => 'supplier_d24', 'owner' => 'hendra', 'source' => 'supplier_raw', 'config' => 'vendor_budi', 'label' => 'Audit Arsip Supplier Q3', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 24, 'hour' => 14, 'groups' => 7, 'rows' => 15, 'title' => 'Laporan Arsip Supplier Q3 2026', 'notes' => null, 'summary' => 'Terdapat 7 kode supplier duplikat dari konsolidasi arsip triwulan ketiga.', 'sample_groups' => 2],
            ['key' => 'crm_d26', 'owner' => 'admin', 'source' => 'monitoring_harian', 'config' => 'crm_admin', 'label' => 'Audit CRM Awal Desember', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 26, 'hour' => 11, 'groups' => 18, 'rows' => 45, 'title' => 'Laporan CRM Awal Desember', 'notes' => null, 'summary' => 'Ditemukan 18 kelompok duplikat email saat integrasi awal database pelanggan.', 'sample_groups' => 2],
            ['key' => 'gagal_d27', 'owner' => 'fajar', 'source' => 'inventaris_lab', 'config' => 'sku_fajar', 'label' => 'Audit Lab (Format Rusak)', 'status' => 'failed', 'ai_status' => 'pending', 'error_message' => 'Gagal membaca data: Berkas tidak memiliki baris data valid.', 'days_ago' => 27, 'hour' => 16],

            // Minggu ke-5 (28–34 hari lalu)
            ['key' => 'leads_d29', 'owner' => 'admin', 'source' => 'sheets_arsip', 'config' => 'crm_admin', 'label' => 'Audit Leads Q2 Arsip', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 29, 'hour' => 10, 'groups' => 14, 'rows' => 33, 'title' => 'Laporan Leads Q2 Arsip', 'notes' => null, 'summary' => 'Sebanyak 14 kelompok leads berulang ditemukan pada data kampanye Q2.', 'sample_groups' => 2],
            ['key' => 'mhs_d31', 'owner' => 'rina', 'source' => 'mahasiswa', 'config' => 'nim_rina', 'label' => 'Audit Mahasiswa Pra-UAS', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 31, 'hour' => 13, 'groups' => 5, 'rows' => 11, 'title' => 'Laporan Mahasiswa Pra-UAS', 'notes' => null, 'summary' => 'Ditemukan 5 NIM duplikat pada daftar hadir praktikum.', 'sample_groups' => 2],
            ['key' => 'vendor_d33', 'owner' => 'budi', 'source' => 'vendor', 'config' => 'vendor_budi', 'label' => 'Audit Vendor Akhir November', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 33, 'hour' => 15, 'groups' => 6, 'rows' => 14, 'title' => 'Laporan Vendor Akhir November', 'notes' => null, 'summary' => 'Terdapat 6 entri kode vendor berulang pada rekap akhir November.', 'sample_groups' => 2],

            // Minggu ke-6 (35–42 hari lalu)
            ['key' => 'crm_d36', 'owner' => 'admin', 'source' => 'monitoring_harian', 'config' => 'crm_admin', 'label' => 'Audit Baseline CRM November', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 36, 'hour' => 9, 'groups' => 11, 'rows' => 27, 'title' => 'Laporan Baseline CRM November', 'notes' => 'Baseline perbandingan kualitas data bulanan.', 'summary' => 'Audit baseline mencatat 11 kelompok email duplikat (27 baris) pada sistem CRM.', 'sample_groups' => 2],
            ['key' => 'beasiswa_d39', 'owner' => 'dewi', 'source' => 'sheets_beasiswa', 'config' => 'crm_admin', 'label' => 'Cek Awal Pendaftar Beasiswa', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 39, 'hour' => 11, 'groups' => 8, 'rows' => 17, 'title' => 'Laporan Awal Pendaftar Beasiswa', 'notes' => null, 'summary' => 'Ditemukan 8 email pendaftar yang dikirim ganda selama pembukaan gelombang pertama.', 'sample_groups' => 2],
            ['key' => 'loyalty_d41', 'owner' => 'hendra', 'source' => 'member_loyalty', 'config' => 'loyalty_hendra', 'label' => 'Audit Member Loyalty November', 'status' => 'done', 'ai_status' => 'ok', 'days_ago' => 41, 'hour' => 14, 'groups' => 9, 'rows' => 21, 'title' => 'Laporan Member Loyalty November', 'notes' => null, 'summary' => 'Terdapat 9 pasangan telepon dan email duplikat pada pendaftar gerai baru.', 'sample_groups' => 2],
        ];

        /** @var array<string, Analysis> $analyses */
        $analyses = [];
        /** @var array<string, Report> $reports */
        $reports = [];

        foreach ($analysisSpecs as $spec) {
            $owner = $users[$spec['owner']];
            $source = $sources[$spec['source']];
            $config = $configs[$spec['config']];
            $createdAt = $now->subDays($spec['days_ago'])->setTime($spec['hour'], 20)->utc();
            $isDone = $spec['status'] === 'done';
            $isFailed = $spec['status'] === 'failed';
            $isProcessing = $spec['status'] === 'processing';
            $aiStatus = $spec['ai_status'];

            $aiError = $spec['ai_error'] ?? null;
            $errorMessage = $spec['error_message'] ?? $aiError;
            $aiRetryAfterAt = $aiStatus === 'quota_exceeded' ? $now->endOfDay()->utc() : null;

            $analysis = Analysis::updateOrCreate(
                ['user_id' => $owner->id, 'label' => $spec['label']],
                [
                    'source_id' => $source->id,
                    'config_id' => $config->id,
                    'status' => $spec['status'],
                    'ai_status' => $aiStatus,
                    'ai_error' => $aiError,
                    'ai_retry_after_at' => $aiRetryAfterAt,
                    'ai_consent_at' => $createdAt,
                    'error_message' => $errorMessage,
                    'started_at' => ($isDone || $isFailed || $isProcessing) ? $createdAt->addSeconds(2) : null,
                    'finished_at' => ($isDone || $isFailed) ? $createdAt->addSeconds(6) : null,
                ],
            );
            $this->stampTimestamps('analyses', $analysis->id, $createdAt);
            $analyses[$spec['key']] = $analysis;

            if ($isDone && isset($spec['title'], $spec['groups'], $spec['rows'], $spec['sample_groups'])) {
                $summary = $spec['summary'] ?? null;
                $report = Report::updateOrCreate(
                    ['analysis_id' => $analysis->id],
                    [
                        'user_id' => $owner->id,
                        'title' => $spec['title'],
                        'notes' => $spec['notes'] ?? null,
                        'summary' => $summary,
                        'duplicate_group_count' => $spec['groups'],
                        'affected_row_count' => $spec['rows'],
                        'ai_model' => $summary !== null ? 'gemini-2.5-flash' : null,
                    ],
                );
                $this->stampTimestamps('reports', $report->id, $createdAt->addSeconds(7));
                $reports[$spec['key']] = $report;

                $this->syncSampleReportGroups($report, $spec['key'], (int) $spec['sample_groups']);
            }
        }

        // 10 tautan bagikan: 3 token deterministik + 7 tambahan
        $shareSpecs = [
            ['token' => self::DEMO_PUBLIC_SHARE_TOKEN, 'owner' => 'rina', 'report' => 'pelanggan_q4', 'expires' => $now->addDays(30), 'revoked' => null, 'days_ago' => 0],
            ['token' => self::DEMO_EXPIRED_SHARE_TOKEN, 'owner' => 'rina', 'report' => 'mahasiswa_pam', 'expires' => $now->subDays(2), 'revoked' => null, 'days_ago' => 9],
            ['token' => self::DEMO_REVOKED_SHARE_TOKEN, 'owner' => 'rina', 'report' => 'sheets_d2', 'expires' => $now->addDays(7), 'revoked' => $now->subDay(), 'days_ago' => 2],
            ['token' => 'AdoubleeDemoShareAdminCrm202600000000004', 'owner' => 'admin', 'report' => 'crm_today', 'expires' => $now->addDays(7), 'revoked' => null, 'days_ago' => 0],
            ['token' => 'AdoubleeDemoShareAdminKar202600000000005', 'owner' => 'admin', 'report' => 'karyawan_d6', 'expires' => $now->addDays(30), 'revoked' => null, 'days_ago' => 5],
            ['token' => 'AdoubleeDemoShareDewiInv202600000000006', 'owner' => 'dewi', 'report' => 'transaksi_d2', 'expires' => $now->addDays(7), 'revoked' => null, 'days_ago' => 2],
            ['token' => 'AdoubleeDemoShareBudiVnd202600000000007', 'owner' => 'budi', 'report' => 'vendor_budi', 'expires' => $now->addDays(1), 'revoked' => null, 'days_ago' => 3],
            ['token' => 'AdoubleeDemoShareFajarSku20260000000008', 'owner' => 'fajar', 'report' => 'sku_d4', 'expires' => $now->addDays(30), 'revoked' => null, 'days_ago' => 4],
            ['token' => 'AdoubleeDemoShareNadiaAlm20260000000009', 'owner' => 'nadia', 'report' => 'alumni_d5', 'expires' => $now->subDays(4), 'revoked' => null, 'days_ago' => 11],
            ['token' => 'AdoubleeDemoShareHendraLyl2026000000010', 'owner' => 'hendra', 'report' => 'loyalty_d1', 'expires' => $now->addDays(7), 'revoked' => $now->subHours(10), 'days_ago' => 1],
        ];

        foreach ($shareSpecs as $spec) {
            $share = Share::updateOrCreate(
                ['token_hash' => hash('sha256', $spec['token'])],
                [
                    'user_id' => $users[$spec['owner']]->id,
                    'report_id' => $reports[$spec['report']]->id,
                    'expires_at' => $spec['expires']->utc(),
                    'revoked_at' => $spec['revoked']?->utc(),
                ],
            );
            $this->stampTimestamps('shares', $share->id, $now->subDays($spec['days_ago'])->utc());
        }

        // 28 audit logs realistis tersebar 30 hari terakhir (idempoten)
        $auditSpecs = [
            ['actor' => 'admin', 'action' => 'admin.user.created', 'target' => User::class, 'target_id' => $users['rina']->id, 'ip' => '127.0.0.1', 'days_ago' => 29],
            ['actor' => 'admin', 'action' => 'admin.user.created', 'target' => User::class, 'target_id' => $users['budi']->id, 'ip' => '127.0.0.1', 'days_ago' => 27],
            ['actor' => 'admin', 'action' => 'admin.user.created', 'target' => User::class, 'target_id' => $users['dewi']->id, 'ip' => '127.0.0.1', 'days_ago' => 25],
            ['actor' => 'admin', 'action' => 'admin.user.toggle_active', 'target' => User::class, 'target_id' => $users['siti']->id, 'ip' => '127.0.0.1', 'days_ago' => 21],
            ['actor' => null, 'action' => 'login.failed', 'target' => User::class, 'target_id' => 0, 'ip' => '192.0.2.10', 'days_ago' => 19],
            ['actor' => null, 'action' => 'login.failed', 'target' => User::class, 'target_id' => 0, 'ip' => '198.51.100.24', 'days_ago' => 17],
            ['actor' => 'nadia', 'action' => 'source.created', 'target' => Source::class, 'target_id' => $sources['alumni']->id, 'ip' => '10.10.0.12', 'days_ago' => 16],
            ['actor' => 'fajar', 'action' => 'source.created', 'target' => Source::class, 'target_id' => $sources['sku_gudang']->id, 'ip' => '10.10.0.15', 'days_ago' => 15],
            ['actor' => 'dewi', 'action' => 'analysis.created', 'target' => Analysis::class, 'target_id' => $analyses['transaksi_d10']->id, 'ip' => '10.10.0.19', 'days_ago' => 10],
            ['actor' => 'budi', 'action' => 'analysis.retried', 'target' => Analysis::class, 'target_id' => $analyses['gagal_d12']->id, 'ip' => '10.10.0.21', 'days_ago' => 9],
            ['actor' => 'rina', 'action' => 'source.created', 'target' => Source::class, 'target_id' => $sources['sheets_seminar']->id, 'ip' => '127.0.0.1', 'days_ago' => 8],
            ['actor' => 'admin', 'action' => 'source.created', 'target' => Source::class, 'target_id' => $sources['karyawan_cabang']->id, 'ip' => '127.0.0.1', 'days_ago' => 7],
            ['actor' => 'admin', 'action' => 'analysis.created', 'target' => Analysis::class, 'target_id' => $analyses['karyawan_d6']->id, 'ip' => '127.0.0.1', 'days_ago' => 6],
            ['actor' => 'admin', 'action' => 'report.updated', 'target' => Report::class, 'target_id' => $reports['karyawan_d6']->id, 'ip' => '127.0.0.1', 'days_ago' => 6],
            ['actor' => 'nadia', 'action' => 'analysis.created', 'target' => Analysis::class, 'target_id' => $analyses['alumni_d5']->id, 'ip' => '10.10.0.12', 'days_ago' => 5],
            ['actor' => 'admin', 'action' => 'share.created', 'target' => Share::class, 'target_id' => 5, 'ip' => '127.0.0.1', 'days_ago' => 5],
            ['actor' => 'fajar', 'action' => 'analysis.created', 'target' => Analysis::class, 'target_id' => $analyses['sku_d4']->id, 'ip' => '10.10.0.15', 'days_ago' => 4],
            ['actor' => 'budi', 'action' => 'source.created', 'target' => Source::class, 'target_id' => $sources['vendor']->id, 'ip' => '10.10.0.21', 'days_ago' => 3],
            ['actor' => 'budi', 'action' => 'analysis.created', 'target' => Analysis::class, 'target_id' => $analyses['vendor_budi']->id, 'ip' => '10.10.0.21', 'days_ago' => 3],
            ['actor' => 'dewi', 'action' => 'analysis.created', 'target' => Analysis::class, 'target_id' => $analyses['transaksi_d2']->id, 'ip' => '10.10.0.19', 'days_ago' => 2],
            ['actor' => 'rina', 'action' => 'share.revoked', 'target' => Share::class, 'target_id' => 3, 'ip' => '127.0.0.1', 'days_ago' => 2],
            ['actor' => 'hendra', 'action' => 'user.password_updated', 'target' => User::class, 'target_id' => $users['hendra']->id, 'ip' => '10.10.0.33', 'days_ago' => 1],
            ['actor' => 'hendra', 'action' => 'share.revoked', 'target' => Share::class, 'target_id' => 10, 'ip' => '10.10.0.33', 'days_ago' => 1],
            ['actor' => 'rina', 'action' => 'analysis.created', 'target' => Analysis::class, 'target_id' => $analyses['mahasiswa_pam']->id, 'ip' => '127.0.0.1', 'days_ago' => 1],
            ['actor' => 'rina', 'action' => 'source.created', 'target' => Source::class, 'target_id' => $sources['pelanggan']->id, 'ip' => '127.0.0.1', 'days_ago' => 0],
            ['actor' => 'rina', 'action' => 'analysis.created', 'target' => Analysis::class, 'target_id' => $analyses['pelanggan_q4']->id, 'ip' => '127.0.0.1', 'days_ago' => 0],
            ['actor' => 'rina', 'action' => 'share.created', 'target' => Share::class, 'target_id' => 1, 'ip' => '127.0.0.1', 'days_ago' => 0],
            ['actor' => 'admin', 'action' => 'analysis.created', 'target' => Analysis::class, 'target_id' => $analyses['crm_today']->id, 'ip' => '127.0.0.1', 'days_ago' => 0],
        ];

        foreach ($auditSpecs as $spec) {
            $actorId = $spec['actor'] !== null ? $users[$spec['actor']]->id : null;
            $createdAt = $now->subDays($spec['days_ago'])->setTime(10, 0)->utc();

            $log = AuditLog::firstOrCreate(
                [
                    'actor_id' => $actorId,
                    'action' => $spec['action'],
                    'target_type' => $spec['target'],
                    'target_id' => $spec['target_id'],
                    'ip' => $spec['ip'],
                ],
                [
                    'created_at' => $createdAt,
                ],
            );

            DB::table('audit_logs')
                ->where('id', $log->id)
                ->update(['created_at' => $createdAt->toDateTimeString()]);
        }
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function buildSampleCsv(array $columns, string $prefix): string
    {
        $lines = [implode(',', $columns)];
        for ($i = 1; $i <= 12; $i++) {
            $row = [];
            foreach ($columns as $col) {
                $row[] = match ($col) {
                    'id' => (string) $i,
                    'nim' => sprintf('2026%04d', $i <= 3 ? 1 : ($i <= 5 ? 2 : $i)),
                    'nik' => sprintf('320101010101%04d', $i <= 2 ? 10 : $i),
                    'kode_vendor' => $i <= 2 ? ($i === 1 ? 'VND-001' : 'vnd-001') : sprintf('VND-%03d', $i),
                    'kode_sku' => $i <= 2 ? 'SKU-100' : sprintf('SKU-%03d', 100 + $i),
                    'no_invoice' => $i <= 3 ? 'INV-2026-001' : sprintf('INV-2026-%03d', $i),
                    'email' => $i <= 2 ? 'duplikat@contoh.id' : "{$prefix}{$i}@contoh.id",
                    'telepon' => $i <= 2 ? '081234567890' : sprintf('08120000%04d', $i),
                    'nominal' => (string) ($i * 150000),
                    'tanggal' => '2026-12-'.sprintf('%02d', min(28, $i)),
                    default => ucfirst($col)." {$i}",
                };
            }
            $lines[] = implode(',', $row);
        }

        return implode("\n", $lines)."\n";
    }

    private function syncSampleReportGroups(Report $report, string $keyPrefix, int $count): void
    {
        ReportGroup::where('report_id', $report->id)->delete();

        $sampleValues = [
            'andi@contoh.id',
            'doni@contoh.id',
            'reza@contoh.id',
            'nadia@contoh.id',
            'fajar@contoh.id',
            'rina@contoh.id',
        ];

        for ($i = 0; $i < $count; $i++) {
            $rowStart = ($i * 4) + 2;
            $rowCount = ($i % 3 === 1) ? 3 : 2;
            $rows = range($rowStart, $rowStart + $rowCount - 1);
            $label = $keyPrefix === 'pelanggan_q4'
                ? ($sampleValues[$i] ?? "pelanggan{$i}@contoh.id")
                : "{$keyPrefix}_key_{$i}";

            ReportGroup::create([
                'report_id' => $report->id,
                'key_value' => $label,
                'row_numbers' => $rows,
                'row_count' => $rowCount,
            ]);
        }
    }

    private function stampTimestamps(string $table, int $id, CarbonImmutable $timestamp): void
    {
        DB::table($table)
            ->where('id', $id)
            ->update([
                'created_at' => $timestamp->toDateTimeString(),
                'updated_at' => $timestamp->toDateTimeString(),
            ]);
    }
}
