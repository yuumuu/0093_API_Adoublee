import type { TimelineTone } from '@/components/ui/kit';
import { formatDateId, formatRupiah } from '@/utils/format';

export const AUDIT_ENTITY_LABELS: Record<string, string> = {
    Transaction: 'Transaksi',
    Account: 'Akun Kas',
    Category: 'Kategori',
    FundSource: 'Sumber Dana',
    Budget: 'Anggaran',
    AccountingPeriod: 'Periode Buku',
    ReportTemplate: 'Template Laporan',
    SchoolProfile: 'Profil Sekolah',
    AppSetting: 'Pengaturan Umum',
    User: 'Pengguna',
    OcrScan: 'Pindai Kuitansi',
    Attachment: 'Lampiran Bukti',
};

export const AUDIT_ACTION_LABELS: Record<string, string> = {
    'transaction.created': 'Tambah Transaksi',
    'transaction.updated': 'Ubah Transaksi',
    'transaction.voided': 'Batalkan Transaksi',
    'transaction.transfer_created': 'Catat Transfer',
    'transaction.transfer_voided': 'Batalkan Transfer',
    'account.created': 'Tambah Akun Kas',
    'account.updated': 'Ubah Akun Kas',
    'account.deleted': 'Hapus Akun Kas',
    'category.created': 'Tambah Kategori',
    'category.updated': 'Ubah Kategori',
    'category.deleted': 'Hapus Kategori',
    'fund_source.created': 'Tambah Sumber Dana',
    'fund_source.updated': 'Ubah Sumber Dana',
    'fund_source.deleted': 'Hapus Sumber Dana',
    'budget.created': 'Atur Anggaran',
    'budget.updated': 'Ubah Anggaran',
    'budget.deleted': 'Hapus Anggaran',
    'accounting_period.closed': 'Tutup Periode',
    'accounting_period.reopened': 'Buka Kembali Periode',
    'report_template.created': 'Tambah Template Laporan',
    'report_template.updated': 'Ubah Template Laporan',
    'report_template.duplicated': 'Duplikat Template Laporan',
    'report_template.deleted': 'Hapus Template Laporan',
    'report_template.default_changed': 'Ubah Template Utama',
    'school_profile.updated': 'Ubah Profil Sekolah',
    'system_setting.updated': 'Ubah Pengaturan Sistem',
    'setting.updated': 'Ubah Pengaturan Umum',
    'app_setting.updated': 'Ubah Pengaturan Umum',
    'user.created': 'Tambah Pengguna',
    'user.updated': 'Ubah Pengguna',
    'user.activated': 'Aktifkan Pengguna',
    'user.deactivated': 'Nonaktifkan Pengguna',
    'ocr_scan.created': 'Unggah Foto Kuitansi',
    'ocr_scan.confirmed': 'Konfirmasi Pindai Kuitansi',
    'ocr_scan.discarded': 'Buang Draf Kuitansi',
    'attachment.uploaded': 'Unggah Lampiran',
    'attachment.deleted': 'Hapus Lampiran',
};

export const AUDIT_FIELD_LABELS: Record<string, string> = {
    trx_date: 'Tanggal Transaksi',
    type: 'Jenis',
    amount: 'Nominal',
    description: 'Uraian',
    counterparty: 'Pihak Terkait',
    reference_no: 'Nomor Bukti',
    status: 'Status',
    source: 'Cara Pencatatan',
    void_reason: 'Alasan Pembatalan',
    account_id: 'Akun Kas',
    category_id: 'Kategori',
    fund_source_id: 'Sumber Dana',
    opening_balance: 'Saldo Awal',
    opening_date: 'Tanggal Saldo Awal',
    period: 'Periode',
    period_type: 'Jenis Periode',
    period_key: 'Periode',
    reopen_reason: 'Alasan Buka Kembali',
    notes: 'Catatan',
    keywords: 'Kata Kunci Saran',
    is_active: 'Status Aktif',
    is_default: 'Template Utama',
    role: 'Peran',
    position: 'Jabatan',
    name: 'Nama',
    email: 'Email',
    address: 'Alamat',
    treasurer_name: 'Nama Bendahara',
    principal_name: 'Nama Kepala Sekolah',
    transfer_group_id: 'Grup Transfer',
    transfer_pair_id: 'Transaksi Pasangan',
    closed_by: 'Ditutup Oleh',
    reopened_by: 'Dibuka Oleh',
    sidebar_brand_mode: 'Tampilan Nama Sidebar',
    system_short_code: 'Inisial Lencana Sidebar',
    default_table_density: 'Kerapatan Tabel Bawaan',
    table_striped: 'Baris Tabel Belang',
    auto_reference_no: 'Nomor Bukti Otomatis',
    system_name: 'Nama Sistem',
    default_theme: 'Tema Bawaan',
    default_icon_pack: 'Paket Ikon Bawaan',
    ocr_driver: 'Penyedia Pembacaan',
    ocr_execution_mode: 'Mode Pemrosesan',
    ocr_confidence_threshold: 'Ambang Keyakinan',
    gemini_model: 'Model AI',
    gemini_timeout: 'Batas Waktu Koneksi (dtk)',
    gemini_api_key_status: 'Status Kunci API',
    maintenance_notice: 'Pesan Pengumuman',
    receipt_required_threshold: 'Ambang Wajib Bukti',
    max_upload_size_mb: 'Batas Ukuran Berkas (MB)',
    max_scan_photos: 'Batas Foto per Pindai',
    cash_negative_policy: 'Kebijakan Kas Negatif',
    allow_future_transaction_date: 'Izinkan Tanggal Mendatang',
    ocr_enabled: 'Pembacaan Otomatis',
    ocr_draft_retention_days: 'Masa Simpan Draf (Hari)',
    receipt_type: 'Jenis Kuitansi',
    original_name: 'Nama Berkas',
    size: 'Ukuran Berkas',
    config: 'Susunan Laporan',
};

const MONEY_FIELDS = new Set(['amount', 'opening_balance', 'receipt_required_threshold']);
const DATE_FIELDS = new Set(['trx_date', 'opening_date']);

const ENUM_VALUE_LABELS: Record<string, Record<string, string>> = {
    type: {
        in: 'Kas Masuk',
        out: 'Kas Keluar',
        bank: 'Rekening Bank',
        cash: 'Kas Tunai',
    },
    status: {
        posted: 'Aktif',
        void: 'Dibatalkan',
        open: 'Terbuka',
        closed: 'Tertutup',
        needs_review: 'Perlu Diperiksa',
        confirmed: 'Dikonfirmasi',
        discarded: 'Dibuang',
        failed: 'Gagal Diproses',
    },
    source: {
        manual: 'Input Manual',
        ocr: 'Pindai Kuitansi',
        transfer: 'Transfer Antar Akun',
    },
    period_type: {
        monthly: 'Bulanan',
        yearly: 'Tahunan',
    },
    role: {
        admin: 'Admin Sistem',
        bendahara: 'Bendahara',
        pembaca: 'Pembaca',
    },
    cash_negative_policy: {
        warn: 'Peringatan dan konfirmasi',
        block: 'Blokir simpan',
    },
    receipt_type: {
        struk: 'Struk',
        nota_cetak: 'Nota Cetak',
        tulis_tangan: 'Tulis Tangan',
        bukti_transfer: 'Bukti Transfer',
        lainnya: 'Lainnya',
    },
};

export function formatReceiptTypeLabel(value: string | null | undefined): string {
    if (!value) return '-';
    return ENUM_VALUE_LABELS.receipt_type[value] ?? value;
}

export function formatAuditEntity(entityLabel: string): string {
    return AUDIT_ENTITY_LABELS[entityLabel] ?? entityLabel;
}

export function formatAuditAction(action: string): string {
    return AUDIT_ACTION_LABELS[action] ?? action.replace(/[._]/g, ' ');
}

export function auditActionTone(action: string): TimelineTone {
    if (action.includes('void') || action.includes('delete') || action.includes('deactivat') || action.includes('discard')) {
        return 'danger';
    }
    if (action.includes('update') || action.includes('reopen') || action.includes('changed')) {
        return 'warning';
    }
    if (action.includes('transfer') || action.includes('closed') || action.includes('uploaded')) {
        return 'info';
    }
    return 'success';
}

export function auditActionDotClass(action: string): string {
    const tone = auditActionTone(action);
    if (tone === 'danger') return 'bg-rose-500';
    if (tone === 'warning') return 'bg-amber-500';
    if (tone === 'info') return 'bg-blue-500';
    return 'bg-emerald-500';
}

export function formatAuditValue(field: string, value: unknown): string {
    if (value === null || value === undefined || value === '') return '-';
    if (typeof value === 'boolean') return value ? 'Ya' : 'Tidak';

    if (MONEY_FIELDS.has(field) && (typeof value === 'number' || (typeof value === 'string' && /^-?\d+$/.test(value)))) {
        return formatRupiah(Number(value));
    }

    if (DATE_FIELDS.has(field) && typeof value === 'string' && /^\d{4}-\d{2}-\d{2}/.test(value)) {
        return formatDateId(value.slice(0, 10), 'long');
    }

    if (typeof value === 'string' && ENUM_VALUE_LABELS[field]?.[value]) {
        return ENUM_VALUE_LABELS[field][value];
    }

    if ((field === 'account_id' || field === 'category_id' || field === 'fund_source_id' || field === 'closed_by' || field === 'reopened_by' || field === 'transfer_pair_id') && (typeof value === 'number' || typeof value === 'string')) {
        return `#${value}`;
    }

    if (typeof value === 'object') {
        try {
            return JSON.stringify(value, null, 2);
        } catch {
            return String(value);
        }
    }

    return String(value);
}
