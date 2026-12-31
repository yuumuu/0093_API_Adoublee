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
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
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
        $adminEmail = (string) config('adoublee.admin_email', 'admin@adoublee.test');
        $admin = User::where('email', $adminEmail)->first();

        $rina = User::updateOrCreate(
            ['email' => 'rina@adoublee.test'],
            [
                'name' => 'Rina Pratama',
                'password' => Hash::make('password'),
                'role' => 'user',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $budi = User::updateOrCreate(
            ['email' => 'budi@adoublee.test'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => 'user',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        User::updateOrCreate(
            ['email' => 'siti@adoublee.test'],
            [
                'name' => 'Siti Nonaktif',
                'password' => Hash::make('password'),
                'role' => 'user',
                'is_active' => false,
                'email_verified_at' => now(),
            ],
        );

        $pelangganPath = "sources/users/{$rina->id}/pelanggan_q4_2026.csv";
        $pelangganCsv = implode("\n", [
            'id,nama,email,telepon',
            '1,Andi Wijaya,andi@contoh.id,081234567890',
            '2,Andi W.,  ANDI@CONTOH.ID ,081234567890',
            '3,Sari Lestari,sari@contoh.id,081300000001',
            '4,Doni Pratama,doni@contoh.id,081400000002',
            '5,Doni P.,doni@contoh.id,081400000002',
            '6,Doni Dup, DONI@CONTOH.ID ,081400000002',
            '7,Nadia Putri,nadia@contoh.id,081500000003',
            '8,Reza Hakim,reza@contoh.id,081600000004',
            '9,Reza H.,reza@contoh.id,081699999999',
            '10,Tia Amalia,tia@contoh.id,081700000005',
            '11,Fajar Nugroho,fajar@contoh.id,081800000006',
            '12,Gina Maheswari,gina@contoh.id,081900000007',
        ])."\n";
        Storage::disk('private')->put($pelangganPath, $pelangganCsv);

        $mahasiswaPath = "sources/users/{$rina->id}/mahasiswa_pam_2026.csv";
        $mahasiswaCsv = implode("\n", [
            'nim,nama,prodi,email',
            '20260001,Raka Saputra,Informatika,raka@kampus.ac.id',
            '20260001,Raka S.,Informatika,raka2@kampus.ac.id',
            '20260002,Intan Permata,Sistem Informasi,intan@kampus.ac.id',
            '20260003,Yoga Mahendra,Informatika,yoga@kampus.ac.id',
            '20260003,Yoga M.,Informatika,yoga@kampus.ac.id',
            '20260004,Lia Rahmawati,Teknik Komputer,lia@kampus.ac.id',
            '20260005,Bima Arya,Sistem Informasi,bima@kampus.ac.id',
            '20260006,Dina Kartika,Informatika,dina@kampus.ac.id',
            '20260007,Hafiz Ramadhan,Informatika,hafiz@kampus.ac.id',
            '20260008,Maya Kusuma,Sistem Informasi,maya@kampus.ac.id',
        ])."\n";
        Storage::disk('private')->put($mahasiswaPath, $mahasiswaCsv);

        $vendorPath = "sources/users/{$budi->id}/vendor_2026.csv";
        $vendorCsv = implode("\n", [
            'kode_vendor,nama_vendor,email',
            'VND-001,PT Sinar Jaya,halo@sinarjaya.co.id',
            'vnd-001,PT Sinar Jaya Abadi,billing@sinarjaya.co.id',
            'VND-002,CV Maju Bersama,cs@majubersama.co.id',
            'VND-003,PT Karya Mandiri,info@karyamandiri.co.id',
            'VND-004,CV Bintang Timur,admin@bintangtimur.co.id',
            'VND-005,PT Nusa Indah,sales@nusaindah.co.id',
        ])."\n";
        Storage::disk('private')->put($vendorPath, $vendorCsv);

        $sourcePelanggan = Source::updateOrCreate(
            ['user_id' => $rina->id, 'name' => 'Pelanggan Q4 2026'],
            [
                'type' => 'file',
                'original_name' => 'pelanggan_q4_2026.csv',
                'storage_path' => $pelangganPath,
                'source_url' => null,
                'sheet_gid' => null,
                'columns' => ['id', 'nama', 'email', 'telepon'],
                'row_count' => 12,
                'status' => 'ready',
            ],
        );

        $sourceMahasiswa = Source::updateOrCreate(
            ['user_id' => $rina->id, 'name' => 'Data Mahasiswa PAM 2026'],
            [
                'type' => 'file',
                'original_name' => 'mahasiswa_pam_2026.csv',
                'storage_path' => $mahasiswaPath,
                'source_url' => null,
                'sheet_gid' => null,
                'columns' => ['nim', 'nama', 'prodi', 'email'],
                'row_count' => 10,
                'status' => 'ready',
            ],
        );

        $sourceSheets = Source::updateOrCreate(
            ['user_id' => $rina->id, 'name' => 'Google Sheets Peserta Seminar'],
            [
                'type' => 'link',
                'original_name' => null,
                'storage_path' => null,
                'source_url' => 'https://docs.google.com/spreadsheets/d/1DemoAdoubleePublicSheet2026/edit#gid=0',
                'sheet_gid' => '0',
                'columns' => ['nama', 'email', 'kota'],
                'row_count' => 8,
                'status' => 'ready',
            ],
        );

        $sourceVendor = Source::updateOrCreate(
            ['user_id' => $budi->id, 'name' => 'Daftar Vendor 2026'],
            [
                'type' => 'file',
                'original_name' => 'vendor_2026.csv',
                'storage_path' => $vendorPath,
                'source_url' => null,
                'sheet_gid' => null,
                'columns' => ['kode_vendor', 'nama_vendor', 'email'],
                'row_count' => 6,
                'status' => 'ready',
            ],
        );

        $configEmail = Config::updateOrCreate(
            ['user_id' => $rina->id, 'name' => 'Cek Duplikat Email'],
            [
                'key_columns' => ['email'],
                'normalize_case' => true,
                'normalize_trim' => true,
            ],
        );

        Config::updateOrCreate(
            ['user_id' => $rina->id, 'name' => 'Cek Email & Telepon'],
            [
                'key_columns' => ['email', 'telepon'],
                'normalize_case' => true,
                'normalize_trim' => true,
            ],
        );

        $configNim = Config::updateOrCreate(
            ['user_id' => $rina->id, 'name' => 'Cek NIM Mahasiswa'],
            [
                'key_columns' => ['nim'],
                'normalize_case' => true,
                'normalize_trim' => true,
            ],
        );

        $configVendor = Config::updateOrCreate(
            ['user_id' => $budi->id, 'name' => 'Cek Kode Vendor'],
            [
                'key_columns' => ['kode_vendor'],
                'normalize_case' => true,
                'normalize_trim' => true,
            ],
        );

        // 1. Analisis selesai + AI OK
        $analysisPelanggan = Analysis::updateOrCreate(
            ['user_id' => $rina->id, 'label' => 'Audit Pelanggan Q4 2026'],
            [
                'source_id' => $sourcePelanggan->id,
                'config_id' => $configEmail->id,
                'status' => 'done',
                'ai_status' => 'ok',
                'ai_error' => null,
                'ai_retry_after_at' => null,
                'ai_consent_at' => now()->subDays(2),
                'error_message' => null,
                'started_at' => now()->subDays(2)->addSeconds(2),
                'finished_at' => now()->subDays(2)->addSeconds(6),
            ],
        );

        $reportPelanggan = Report::updateOrCreate(
            ['analysis_id' => $analysisPelanggan->id],
            [
                'user_id' => $rina->id,
                'title' => 'Laporan Duplikat Pelanggan Q4 2026',
                'notes' => 'Prioritaskan penggabungan data Doni Pratama sebelum kirim invoice.',
                'summary' => 'Ditemukan 3 kelompok duplikasi email yang memengaruhi 7 dari 12 baris data pelanggan. Pola utama berupa perbedaan huruf kapital dan spasi di awal/akhir alamat email (contoh: andi@contoh.id dan doni@contoh.id). Disarankan melakukan normalisasi serta verifikasi nomor telepon sebelum menghapus baris duplikat.',
                'duplicate_group_count' => 3,
                'affected_row_count' => 7,
                'ai_model' => 'gemini-2.5-flash',
            ],
        );

        $this->syncReportGroups($reportPelanggan, [
            ['key_value' => 'andi@contoh.id', 'row_numbers' => [1, 2], 'row_count' => 2],
            ['key_value' => 'doni@contoh.id', 'row_numbers' => [4, 5, 6], 'row_count' => 3],
            ['key_value' => 'reza@contoh.id', 'row_numbers' => [8, 9], 'row_count' => 2],
        ]);

        // 2. Analisis selesai + AI gagal
        $analysisMahasiswa = Analysis::updateOrCreate(
            ['user_id' => $rina->id, 'label' => 'Audit Mahasiswa PAM 2026'],
            [
                'source_id' => $sourceMahasiswa->id,
                'config_id' => $configNim->id,
                'status' => 'done',
                'ai_status' => 'failed',
                'ai_error' => 'Timeout menghubungi penyedia AI.',
                'ai_retry_after_at' => null,
                'ai_consent_at' => now()->subDay(),
                'error_message' => 'Timeout menghubungi penyedia AI.',
                'started_at' => now()->subDay()->addSeconds(1),
                'finished_at' => now()->subDay()->addSeconds(4),
            ],
        );

        $reportMahasiswa = Report::updateOrCreate(
            ['analysis_id' => $analysisMahasiswa->id],
            [
                'user_id' => $rina->id,
                'title' => 'Laporan Duplikat Mahasiswa PAM 2026',
                'notes' => 'Ringkasan AI gagal dimuat, klik Retry Ringkasan untuk mencoba ulang.',
                'summary' => null,
                'duplicate_group_count' => 2,
                'affected_row_count' => 4,
                'ai_model' => null,
            ],
        );

        $this->syncReportGroups($reportMahasiswa, [
            ['key_value' => '20260001', 'row_numbers' => [1, 2], 'row_count' => 2],
            ['key_value' => '20260003', 'row_numbers' => [4, 5], 'row_count' => 2],
        ]);

        // 3. Analisis selesai + Kuota AI habis
        $retryAt = now('Asia/Jakarta')->endOfDay()->utc();
        $analysisSheets = Analysis::updateOrCreate(
            ['user_id' => $rina->id, 'label' => 'Audit Peserta Seminar (Sheets)'],
            [
                'source_id' => $sourceSheets->id,
                'config_id' => $configEmail->id,
                'status' => 'done',
                'ai_status' => 'quota_exceeded',
                'ai_error' => 'Batas permintaan AI per pengguna per hari tercapai.',
                'ai_retry_after_at' => $retryAt,
                'ai_consent_at' => now()->subHours(5),
                'error_message' => 'Batas permintaan AI per pengguna per hari tercapai.',
                'started_at' => now()->subHours(5)->addSeconds(2),
                'finished_at' => now()->subHours(5)->addSeconds(5),
            ],
        );

        $reportSheets = Report::updateOrCreate(
            ['analysis_id' => $analysisSheets->id],
            [
                'user_id' => $rina->id,
                'title' => 'Laporan Peserta Seminar (Google Sheets)',
                'notes' => null,
                'summary' => null,
                'duplicate_group_count' => 1,
                'affected_row_count' => 2,
                'ai_model' => null,
            ],
        );

        $this->syncReportGroups($reportSheets, [
            ['key_value' => 'peserta@seminar.id', 'row_numbers' => [2, 6], 'row_count' => 2],
        ]);

        // 4. Analisis gagal (untuk uji Retry Deteksi)
        Analysis::updateOrCreate(
            ['user_id' => $rina->id, 'label' => 'Audit Gagal (Kolom Tidak Cocok)'],
            [
                'source_id' => $sourcePelanggan->id,
                'config_id' => $configNim->id,
                'status' => 'failed',
                'ai_status' => 'pending',
                'ai_error' => null,
                'ai_retry_after_at' => null,
                'ai_consent_at' => now()->subHours(2),
                'error_message' => 'Kolom kunci tidak ditemukan pada sumber: nim',
                'started_at' => now()->subHours(2)->addSeconds(1),
                'finished_at' => now()->subHours(2)->addSeconds(2),
            ],
        );

        // 5. Analisis milik Budi (untuk uji isolasi 404 & tampilan Admin)
        $analysisVendor = Analysis::updateOrCreate(
            ['user_id' => $budi->id, 'label' => 'Audit Vendor 2026'],
            [
                'source_id' => $sourceVendor->id,
                'config_id' => $configVendor->id,
                'status' => 'done',
                'ai_status' => 'ok',
                'ai_error' => null,
                'ai_retry_after_at' => null,
                'ai_consent_at' => now()->subDays(3),
                'error_message' => null,
                'started_at' => now()->subDays(3)->addSeconds(1),
                'finished_at' => now()->subDays(3)->addSeconds(4),
            ],
        );

        $reportVendor = Report::updateOrCreate(
            ['analysis_id' => $analysisVendor->id],
            [
                'user_id' => $budi->id,
                'title' => 'Laporan Duplikat Vendor 2026',
                'notes' => 'Periksa ulang kode VND-001 dengan tim pengadaan.',
                'summary' => 'Terdapat 1 kelompok duplikasi kode vendor (VND-001) yang memengaruhi 2 baris akibat perbedaan huruf besar/kecil.',
                'duplicate_group_count' => 1,
                'affected_row_count' => 2,
                'ai_model' => 'gemini-2.5-flash',
            ],
        );

        $this->syncReportGroups($reportVendor, [
            ['key_value' => 'VND-001', 'row_numbers' => [1, 2], 'row_count' => 2],
        ]);

        // Shares: aktif, kedaluwarsa, dan dicabut
        Share::updateOrCreate(
            ['token_hash' => hash('sha256', self::DEMO_PUBLIC_SHARE_TOKEN)],
            [
                'user_id' => $rina->id,
                'report_id' => $reportPelanggan->id,
                'expires_at' => now()->addDays(30),
                'revoked_at' => null,
            ],
        );

        Share::updateOrCreate(
            ['token_hash' => hash('sha256', self::DEMO_EXPIRED_SHARE_TOKEN)],
            [
                'user_id' => $rina->id,
                'report_id' => $reportMahasiswa->id,
                'expires_at' => now()->subDays(2),
                'revoked_at' => null,
            ],
        );

        Share::updateOrCreate(
            ['token_hash' => hash('sha256', self::DEMO_REVOKED_SHARE_TOKEN)],
            [
                'user_id' => $rina->id,
                'report_id' => $reportSheets->id,
                'expires_at' => now()->addDays(7),
                'revoked_at' => now()->subDay(),
            ],
        );

        // Audit logs demo (idempoten)
        $this->seedAuditLog($admin?->id, 'admin.user.created', User::class, $rina->id, '127.0.0.1');
        $this->seedAuditLog($rina->id, 'source.created', Source::class, $sourcePelanggan->id, '127.0.0.1');
        $this->seedAuditLog($rina->id, 'analysis.created', Analysis::class, $analysisPelanggan->id, '127.0.0.1');
        $this->seedAuditLog($rina->id, 'share.created', Share::class, 1, '127.0.0.1');
        $this->seedAuditLog(null, 'login.failed', User::class, 0, '192.0.2.10');
    }

    /**
     * @param  array<int, array{key_value: string, row_numbers: array<int, int>, row_count: int}>  $groups
     */
    private function syncReportGroups(Report $report, array $groups): void
    {
        ReportGroup::where('report_id', $report->id)->delete();

        foreach ($groups as $group) {
            ReportGroup::create([
                'report_id' => $report->id,
                'key_value' => $group['key_value'],
                'row_numbers' => $group['row_numbers'],
                'row_count' => $group['row_count'],
            ]);
        }
    }

    private function seedAuditLog(?int $actorId, string $action, string $targetType, int $targetId, string $ip): void
    {
        AuditLog::firstOrCreate(
            [
                'actor_id' => $actorId,
                'action' => $action,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'ip' => $ip,
            ],
            [
                'created_at' => now()->subHours(1),
            ],
        );
    }
}
