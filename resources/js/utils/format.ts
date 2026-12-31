import type { AiStatus, AnalysisStatus } from '@/types';

export type BadgeTone = 'neutral' | 'success' | 'warning' | 'danger' | 'info';

export interface StatusMeta {
    label: string;
    variant: BadgeTone;
    dot: string;
}

export function formatRupiah(value: number | string | null | undefined): string {
    const num = Number(value ?? 0);
    if (!Number.isFinite(num)) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(num);
}

export function formatDateId(
    iso: string | Date | null | undefined,
    variant: 'short' | 'long' = 'short',
): string {
    if (!iso) return '-';
    const d = iso instanceof Date ? iso : new Date(iso);
    if (Number.isNaN(d.getTime())) return '-';
    return d.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: variant === 'long' ? 'long' : 'short',
        year: 'numeric',
    });
}

export function formatNumber(value: number | null | undefined): string {
    return (value ?? 0).toLocaleString('id-ID');
}

export function formatShortDate(iso: string | null | undefined): string {
    if (!iso) return '-';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '-';
    return d.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

export function formatDateTimeWib(iso: string | null | undefined): string {
    if (!iso) return '-';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '-';
    const formatted = d.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
        timeZone: 'Asia/Jakarta',
    });
    return `${formatted} WIB`;
}

export function analysisStatusMeta(status: AnalysisStatus | string | null | undefined): StatusMeta {
    switch (status) {
        case 'done':
            return { label: 'Selesai', variant: 'success', dot: 'bg-emerald-500' };
        case 'processing':
            return { label: 'Diproses', variant: 'warning', dot: 'bg-amber-500' };
        case 'queued':
            return { label: 'Menunggu', variant: 'neutral', dot: 'bg-slate-400' };
        case 'failed':
            return { label: 'Gagal', variant: 'danger', dot: 'bg-rose-500' };
        default:
            return { label: status || '-', variant: 'neutral', dot: 'bg-slate-400' };
    }
}

export function aiStatusMeta(aiStatus: AiStatus | string | null | undefined): StatusMeta {
    switch (aiStatus) {
        case 'ok':
            return { label: 'AI Selesai', variant: 'success', dot: 'bg-emerald-500' };
        case 'pending':
            return { label: 'Menunggu AI', variant: 'neutral', dot: 'bg-slate-400' };
        case 'failed':
            return { label: 'AI Gagal', variant: 'danger', dot: 'bg-rose-500' };
        case 'quota_exceeded':
            return { label: 'Kuota AI Habis', variant: 'warning', dot: 'bg-amber-500' };
        default:
            return { label: 'Menunggu AI', variant: 'neutral', dot: 'bg-slate-400' };
    }
}

export function canRetryAnalysis(a: { status: string; ai_status?: string | null }): boolean {
    if (a.status === 'failed') return true;
    return a.status === 'done' && (a.ai_status === 'failed' || a.ai_status === 'quota_exceeded');
}

export function retryLabel(a: { status: string; ai_status?: string | null }): string {
    if (a.status === 'failed') return 'Ulangi Pemeriksaan';
    return 'Ulangi Ringkasan AI';
}
