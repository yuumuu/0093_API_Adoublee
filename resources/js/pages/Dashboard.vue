<script setup lang="ts">
import {
    Badge,
    Button,
    DataTable,
    DonutChart,
    GroupedBarChart,
    StatCard,
    Tabs,
    UiProgress,
    type DataTableColumn,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AnalysisItem, DashboardSummary, SharedData } from '@/types';
import { aiStatusMeta, analysisStatusMeta } from '@/utils/format';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowRight, FileText, FileUp, Play, SlidersHorizontal } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    filters: {
        range: '7d' | '30d' | 'all';
    };
    summary: DashboardSummary;
}>();

const isAdmin = computed(() => Boolean(usePage<SharedData>().props.auth?.user?.is_admin));

const isNavigating = ref(false);
const rangeTabs = [
    { key: '7d', label: '7 Hari' },
    { key: '30d', label: '30 Hari' },
    { key: 'all', label: 'Semua Waktu' },
];

function changeRange(nextRange: string) {
    router.get(
        '/dashboard',
        { range: nextRange },
        {
            preserveState: true,
            preserveScroll: true,
            onStart: () => {
                isNavigating.value = true;
            },
            onFinish: () => {
                isNavigating.value = false;
            },
        },
    );
}

const chartMode = ref<'daily' | 'weekly'>('daily');
const chartModeTabs = [
    { key: 'daily', label: '7 Hari' },
    { key: 'weekly', label: '6 Minggu' },
];

const chartData = computed(() =>
    chartMode.value === 'daily' ? props.summary.daily_activity : props.summary.weekly_activity,
);

const activityCategories = computed(() => chartData.value.map((b) => b.short_label || b.label));
const activitySeries = computed(() => [
    { name: 'Analisis Selesai', data: chartData.value.map((b) => b.analyses_done), color: '#15803d' },
    { name: 'Grup Duplikat', data: chartData.value.map((b) => b.duplicate_groups), color: '#f38f02' },
]);

const statusColorMap: Record<string, string> = {
    done: '#15803d',
    processing: '#f38f02',
    queued: '#64748b',
    failed: '#e11d48',
};

const statusDonutItems = computed(() =>
    props.summary.status_breakdown
        .filter((s) => s.count > 0)
        .map((s) => ({
            label: s.label,
            value: s.count,
            color: statusColorMap[s.key] ?? '#64748b',
        })),
);

const sourceComp = computed(() => props.summary.source_composition);
const filePct = computed(() =>
    sourceComp.value.total_count > 0
        ? Math.round((sourceComp.value.file_count / sourceComp.value.total_count) * 100)
        : 0,
);
const linkPct = computed(() => (sourceComp.value.total_count > 0 ? 100 - filePct.value : 0));

const maxReportDup = computed(() =>
    Math.max(...props.summary.top_reports.map((r) => r.duplicate_group_count), 1),
);

const dataHealthMeta = computed(() => {
    const h = props.summary.data_health;
    if (h.status === 'critical') {
        return {
            badge: 'Perlu Pembersihan',
            variant: 'danger' as const,
            message: `${h.affected_rows.toLocaleString('id-ID')} baris terdeteksi terlibat duplikasi dari ${h.total_rows_scanned.toLocaleString('id-ID')} baris terindeks.`,
            markerPct: Math.min(35, Math.max(4, h.clean_rate_pct * 0.4)),
        };
    }
    if (h.status === 'watch') {
        return {
            badge: 'Perlu Perhatian',
            variant: 'warning' as const,
            message: `Tingkat kebersihan data berada di ${h.clean_rate_pct}%. Pertimbangkan meninjau laporan duplikasi tertinggi.`,
            markerPct: Math.min(68, Math.max(38, h.clean_rate_pct * 0.72)),
        };
    }
    return {
        badge: 'Sehat',
        variant: 'success' as const,
        message:
            h.total_rows_scanned === 0
                ? 'Belum ada baris data terindeks. Unggah CSV/XLSX atau tautan Google Sheets untuk memulai.'
                : `${h.clean_rate_pct}% baris data dalam kondisi bersih tanpa indikasi duplikasi.`,
        markerPct: Math.min(97, Math.max(72, h.clean_rate_pct)),
    };
});

const aiQuotaVariant = computed<'success' | 'warning' | 'danger'>(() => {
    const pct = props.summary.ai_quota.pct;
    if (pct >= 100) return 'danger';
    if (pct >= 75) return 'warning';
    return 'success';
});

const recentColumns = computed<DataTableColumn[]>(() => {
    const cols: DataTableColumn[] = [
        { key: 'created_at', label: 'Tanggal', nowrap: true },
        { key: 'label', label: 'Label Analisis', minWidth: '180px' },
    ];
    if (isAdmin.value) {
        cols.push({ key: 'owner', label: 'Pemilik', nowrap: true });
    }
    cols.push(
        { key: 'source', label: 'Sumber', minWidth: '140px' },
        { key: 'config', label: 'Config', minWidth: '130px' },
        { key: 'duplicates', label: 'Duplikat', align: 'right', nowrap: true },
        { key: 'status', label: 'Status', nowrap: true },
        { key: 'ai_status', label: 'AI', nowrap: true },
        { key: 'actions', label: 'Aksi', align: 'right', nowrap: true },
    );
    return cols;
});

const recentRows = computed(() => props.summary.recent_analyses as unknown as Record<string, unknown>[]);
const asAnalysis = (row: Record<string, unknown>) => row as unknown as AnalysisItem;

function formatTrendLabel(pct: number | null | undefined, prevLabel: string | null): string | undefined {
    if (pct === null || pct === undefined || !prevLabel) return undefined;
    if (pct === 0) return `Sama dengan ${prevLabel}`;
    return `dari ${prevLabel}`;
}

function formatDate(iso: string | null): string {
    if (!iso) return '-';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '-';
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(d);
}
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout
        title="Dashboard"
        icon="dashboard"
        :breadcrumbs="[{ label: 'Dashboard' }]"
    >
        <!-- Top Context Filter Strip (persis PeriodAccountFilterBar di kas-sekolah) -->
        <div class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] px-4 md:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <Tabs
                :model-value="filters.range"
                :items="rangeTabs"
                variant="pills"
                @update:model-value="changeRange"
            />

            <div class="flex flex-wrap items-center gap-2">
                <Badge v-if="isAdmin" variant="brand" size="sm">
                    Mode Pemantauan Admin
                </Badge>
                <span
                    class="inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] border border-[var(--amber-border)] bg-[var(--amber-soft)] px-2.5 py-1 text-[11.5px] font-medium text-[var(--amber-fg)] font-sans tabular-nums"
                >
                    <FileText class="w-3.5 h-3.5 text-[var(--amber-accent)] shrink-0" aria-hidden="true" />
                    <span>
                        {{ summary.ai_quota.scope === 'global' ? 'Kuota AI Global' : 'Kuota AI' }}:
                        {{ summary.ai_quota.used }}/{{ summary.ai_quota.limit }} hari ini ({{ summary.ai_quota.timezone ?? 'WIB' }})
                    </span>
                </span>
                <Badge v-if="summary.active_jobs_count > 0" variant="warning" size="sm" dot>
                    {{ summary.active_jobs_count }} proses aktif
                </Badge>
            </div>
        </div>

        <div
            class="p-4 md:p-5 space-y-5 transition-opacity duration-150"
            :class="isNavigating ? 'opacity-60 pointer-events-none' : ''"
        >
            <!-- Page Header & Quick Action Bar -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-[16px] font-semibold text-[var(--text-primary)]">
                        Ringkasan Workspace &middot; {{ summary.period_label }}
                    </h1>
                    <p class="text-[12px] text-[var(--text-secondary)]">
                        {{ isAdmin ? 'Statistik gabungan lintas pengguna dari seluruh sumber, analisis, dan laporan di sistem' : 'Statistik dihitung langsung dari sumber, analisis, dan laporan aktif Anda' }}
                        (<span class="tabular-nums">{{ summary.configs_count }}</span> konfigurasi,
                        <span class="tabular-nums">{{ summary.active_shares_count }}</span> tautan share aktif).
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link href="/configs">
                        <Button variant="ghost" size="sm">
                            <template #icon-left>
                                <SlidersHorizontal class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            Configs
                        </Button>
                    </Link>
                    <Link href="/sources">
                        <Button variant="secondary" size="sm">
                            <template #icon-left>
                                <FileUp class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            Unggah Sumber
                        </Button>
                    </Link>
                    <Link href="/analyses">
                        <Button variant="primary" size="sm">
                            <template #icon-left>
                                <Play class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            Jalankan Analisis
                        </Button>
                    </Link>
                </div>
            </div>

            <!-- 4 Kartu KPI dengan Stiker, Tren & Sparkline 7 Hari -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <StatCard
                    title="Total Sumber Data"
                    :value="summary.sources_count.toLocaleString('id-ID')"
                    :numeric-value="summary.sources_count"
                    :sparkline="summary.sparklines.sources"
                    :subtitle="`${summary.total_rows_indexed.toLocaleString('id-ID')} baris terindeks`"
                    tone="brand"
                    sticker="empty-folder"
                />
                <StatCard
                    title="Analisis Dijalankan"
                    :value="summary.analyses_count.toLocaleString('id-ID')"
                    :numeric-value="summary.analyses_count"
                    :trend="summary.comparison.analyses_change_pct ?? undefined"
                    :trend-label="formatTrendLabel(summary.comparison.analyses_change_pct, summary.comparison.prev_label)"
                    :sparkline="summary.sparklines.analyses"
                    tone="warning"
                    sticker="scan"
                />
                <StatCard
                    title="Grup Duplikat"
                    :value="summary.duplicate_groups_total.toLocaleString('id-ID')"
                    :numeric-value="summary.duplicate_groups_total"
                    :trend="summary.comparison.duplicates_change_pct ?? undefined"
                    :trend-label="formatTrendLabel(summary.comparison.duplicates_change_pct, summary.comparison.prev_label)"
                    :sparkline="summary.sparklines.duplicates"
                    :subtitle="`${summary.affected_rows_total.toLocaleString('id-ID')} baris terdampak`"
                    invert-trend
                    tone="danger"
                    sticker="warning"
                />
                <StatCard
                    title="Laporan Terbit"
                    :value="summary.reports_count.toLocaleString('id-ID')"
                    :numeric-value="summary.reports_count"
                    :sparkline="summary.sparklines.reports"
                    :subtitle="`${summary.active_shares_count} tautan share aktif`"
                    tone="success"
                    sticker="report"
                />
            </div>

            <!-- Indikator Kesehatan Kualitas Data (persis Kesehatan Kas di kas-sekolah) -->
            <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-1 min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Kesehatan Kualitas Data</h2>
                        <Badge :variant="dataHealthMeta.variant" size="sm" dot>
                            {{ dataHealthMeta.badge }}
                        </Badge>
                    </div>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        {{ dataHealthMeta.message }}
                    </p>
                    <p class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums">
                        Skor kebersihan: <strong class="text-[var(--text-secondary)]">{{ summary.data_health.clean_rate_pct }}%</strong>
                        &middot; {{ summary.data_health.total_rows_scanned.toLocaleString('id-ID') }} total baris
                    </p>
                </div>

                <div class="w-full md:w-[300px] shrink-0 space-y-1.5">
                    <div class="relative h-2.5 w-full rounded-full overflow-hidden flex">
                        <div class="w-[35%] bg-rose-500/80" title="Perlu Pembersihan (< 70%)" />
                        <div class="w-[35%] bg-amber-400/85" title="Perlu Perhatian (70%–90%)" />
                        <div class="w-[30%] bg-emerald-600/85" title="Sehat (≥ 90%)" />
                        <span
                            class="absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-3.5 h-3.5 rounded-full bg-white border-2 border-[var(--text-primary)] shadow-sm transition-all duration-300"
                            :style="{ left: `${dataHealthMeta.markerPct}%` }"
                            aria-hidden="true"
                        />
                    </div>
                    <div class="flex items-center justify-between text-[10.5px] text-[var(--text-muted)] font-sans tabular-nums">
                        <span>0%</span>
                        <span>50%</span>
                        <span>70%</span>
                        <span>100%</span>
                    </div>
                </div>
            </section>

            <!-- Grid Grafik Aktivitas & Komposisi Sumber -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <section class="lg:col-span-2 border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-[13.5px] font-semibold">Aktivitas Analisis &amp; Temuan Duplikat</h3>
                            <p class="text-[11.5px] text-[var(--text-muted)]">
                                Perbandingan analisis selesai (Deep Forest) dan grup duplikat ditemukan (Honey Amber).
                            </p>
                        </div>
                        <Tabs
                            :model-value="chartMode"
                            variant="pills"
                            :items="chartModeTabs"
                            @update:model-value="(val) => (chartMode = val as 'daily' | 'weekly')"
                        />
                    </div>

                    <GroupedBarChart
                        :categories="activityCategories"
                        :series="activitySeries"
                        :height="210"
                        empty-text="Belum ada aktivitas analisis pada rentang waktu ini."
                    />
                </section>

                <!-- Komposisi Sumber Data & 5 Sumber Terbaru -->
                <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] overflow-hidden flex flex-col">
                    <div class="flex items-center justify-between px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                        <h3 class="text-[13.5px] font-semibold">Sumber Data</h3>
                        <Link
                            href="/sources"
                            class="inline-flex items-center gap-1 text-[11.5px] font-medium text-[var(--link-fg)] hover:underline"
                        >
                            <span>Kelola</span>
                            <ArrowRight class="w-3 h-3" aria-hidden="true" />
                        </Link>
                    </div>

                    <div v-if="sourceComp.total_count > 0" class="px-4 py-2.5 border-b border-[var(--border-subtle)] space-y-1.5">
                        <div class="h-2 w-full rounded-full overflow-hidden flex bg-[var(--bg-subtle)]">
                            <div
                                class="h-full bg-[#15803d] transition-all duration-300"
                                :style="{ width: `${filePct}%` }"
                                :title="`Berkas: ${sourceComp.file_count}`"
                            />
                            <div
                                class="h-full bg-[#f38f02] transition-all duration-300"
                                :style="{ width: `${linkPct}%` }"
                                :title="`Tautan: ${sourceComp.link_count}`"
                            />
                        </div>
                        <div class="flex items-center justify-between text-[10.5px] text-[var(--text-secondary)] font-sans tabular-nums">
                            <span class="inline-flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-[#15803d]" aria-hidden="true" />
                                Berkas {{ sourceComp.file_count }} ({{ filePct }}%)
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-[#f38f02]" aria-hidden="true" />
                                Tautan {{ sourceComp.link_count }} ({{ linkPct }}%)
                            </span>
                        </div>
                    </div>

                    <div v-if="summary.recent_sources.length === 0" class="py-8 px-4 text-center text-[12.5px] text-[var(--text-muted)]">
                        Belum ada sumber data terunggah.
                    </div>
                    <div v-else class="divide-y divide-[var(--border-subtle)] flex-1">
                        <Link
                            v-for="src in summary.recent_sources"
                            :key="src.id"
                            href="/sources"
                            class="block px-4 py-2.5 hover:bg-[var(--bg-hover)] transition"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2 text-[13px] font-medium min-w-0">
                                    <span
                                        class="w-2 h-2 rounded-full shrink-0"
                                        :class="src.type === 'file' ? 'bg-[#15803d]' : 'bg-[#f38f02]'"
                                    />
                                    <span class="truncate">{{ src.name }}</span>
                                </span>
                                <span class="text-[12px] font-semibold font-sans tabular-nums text-[var(--text-primary)] shrink-0">
                                    {{ src.row_count.toLocaleString('id-ID') }}
                                </span>
                            </div>
                            <div class="mt-0.5 flex items-center justify-between gap-2 text-[11px] text-[var(--text-muted)] font-sans tabular-nums">
                                <span class="truncate">
                                    {{ src.type === 'file' ? 'Berkas' : 'Tautan HTTPS' }}
                                    <template v-if="isAdmin && src.user"> &middot; {{ src.user.email }}</template>
                                </span>
                                <span class="shrink-0">{{ src.columns_count }} kolom</span>
                            </div>
                        </Link>
                    </div>
                </section>
            </div>

            <!-- Grid Donut Status & Top Laporan Duplikasi -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-[13.5px] font-semibold">Distribusi Status Analisis</h3>
                            <p class="text-[11.5px] text-[var(--text-muted)]">Proporsi status seluruh pekerjaan analisis pada periode ini.</p>
                        </div>
                        <Link href="/analyses" class="text-[11.5px] font-medium text-[var(--link-fg)] hover:underline whitespace-nowrap">
                            Rincian
                        </Link>
                    </div>

                    <DonutChart
                        :items="statusDonutItems"
                        center-label="Total Analisis"
                        :size="168"
                        :thickness="24"
                        empty-text="Belum ada analisis pada periode ini."
                    />
                </section>

                <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] overflow-hidden flex flex-col">
                    <div class="flex items-center justify-between px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                        <div>
                            <h3 class="text-[13.5px] font-semibold">Laporan Duplikasi Terbanyak</h3>
                            <p class="text-[11.5px] text-[var(--text-muted)]">Daftar laporan dengan temuan grup ganda tertinggi.</p>
                        </div>
                        <Link href="/reports" class="text-[11.5px] font-medium text-[var(--link-fg)] hover:underline whitespace-nowrap">
                            Semua
                        </Link>
                    </div>

                    <div v-if="summary.top_reports.length === 0" class="py-8 px-4 text-center text-[12.5px] text-[var(--text-muted)]">
                        Belum ada laporan duplikasi pada periode ini.
                    </div>
                    <div v-else class="divide-y divide-[var(--border-subtle)] flex-1">
                        <Link
                            v-for="rep in summary.top_reports"
                            :key="rep.id"
                            :href="`/reports/${rep.id}`"
                            class="block px-4 py-3 space-y-1.5 hover:bg-[var(--bg-hover)] transition"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-medium text-[13px] text-[var(--text-primary)] truncate">{{ rep.title }}</div>
                                    <div v-if="isAdmin && rep.user" class="text-[10.5px] text-[var(--text-muted)] truncate">{{ rep.user.email }}</div>
                                </div>
                                <span class="text-[12.5px] font-semibold font-sans tabular-nums text-[var(--amber-fg)] shrink-0">
                                    {{ rep.duplicate_group_count.toLocaleString('id-ID') }} grup
                                </span>
                            </div>
                            <div class="flex items-center gap-2 text-[11px] font-sans tabular-nums">
                                <div class="flex-1 h-1.5 rounded-full bg-[var(--bg-subtle)] overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-[var(--amber-accent)]"
                                        :style="{ width: `${rep.duplicate_group_count > 0 ? Math.max(6, Math.round((rep.duplicate_group_count / maxReportDup) * 100)) : 0}%` }"
                                    />
                                </div>
                                <span class="text-[var(--text-muted)] shrink-0">
                                    {{ rep.affected_row_count.toLocaleString('id-ID') }} baris
                                </span>
                            </div>
                        </Link>
                    </div>
                </section>
            </div>

            <!-- Kartu Pemantauan Kuota AI Harian (persis Pemantauan Anggaran kas-sekolah) -->
            <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-[13.5px] font-semibold">Pemantauan Kuota Ringkasan AI Hari Ini</h3>
                        <p class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums">
                            Terpakai {{ summary.ai_quota.used }} dari batas {{ summary.ai_quota.limit }} ringkasan/hari ({{ summary.ai_quota.pct }}%) &middot; reset harian {{ summary.ai_quota.timezone ?? 'WIB' }}.
                            Maksimal 20 baris sampel dikirim hanya saat Anda menyetujuinya.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1 rounded-[var(--radius-sm)] border border-[var(--amber-border)] bg-[var(--amber-soft)] px-2 py-0.5 text-[11px] font-semibold text-[var(--amber-fg)] font-sans tabular-nums">
                            Sisa {{ Math.max(0, summary.ai_quota.limit - summary.ai_quota.used) }}
                        </span>
                        <Link href="/analyses">
                            <Button variant="secondary" size="xs">Analisis Baru</Button>
                        </Link>
                    </div>
                </div>
                <UiProgress :value="summary.ai_quota.pct" :variant="aiQuotaVariant" show-actual-value :max-decimals="0" />
            </section>

            <!-- Tabel Analisis Terbaru (DataTable UI-Kit persis kas-sekolah) -->
            <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden bg-[var(--bg-canvas)]">
                <div class="flex items-center justify-between px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                    <h3 class="text-[13.5px] font-semibold">Analisis Terbaru</h3>
                    <Link
                        href="/analyses"
                        class="inline-flex items-center gap-1 text-[12px] font-medium text-[var(--link-fg)] hover:underline"
                    >
                        <span>Semua analisis</span>
                        <ArrowRight class="w-3.5 h-3.5" aria-hidden="true" />
                    </Link>
                </div>

                <DataTable
                    :columns="recentColumns"
                    :rows="recentRows"
                    row-key="id"
                    :searchable="false"
                    empty-title="Belum ada analisis"
                    empty-description="Unggah berkas CSV/XLSX atau tautan Google Sheets lalu buat konfigurasi untuk mulai mendeteksi duplikat."
                    empty-sticker="empty-folder"
                    class="!border-0 !rounded-none"
                >
                    <template #empty>
                        <Link href="/sources">
                            <Button variant="primary" size="sm">
                                <template #icon-left>
                                    <FileUp class="w-3.5 h-3.5" aria-hidden="true" />
                                </template>
                                Unggah Sumber Pertama
                            </Button>
                        </Link>
                    </template>

                    <template #cell-created_at="{ row }">
                        <span class="font-sans tabular-nums whitespace-nowrap text-[var(--text-secondary)]">
                            {{ formatDate(asAnalysis(row).created_at) }}
                        </span>
                    </template>

                    <template #cell-label="{ row }">
                        <Link :href="`/analyses/${asAnalysis(row).id}`" class="font-medium text-[var(--text-primary)] hover:text-[var(--link-fg)] hover:underline">
                            {{ asAnalysis(row).label }}
                        </Link>
                    </template>

                    <template #cell-owner="{ row }">
                        <Badge v-if="asAnalysis(row).user" variant="neutral" size="sm">
                            {{ asAnalysis(row).user!.email }}
                        </Badge>
                        <span v-else class="text-[var(--text-muted)]">-</span>
                    </template>

                    <template #cell-source="{ row }">
                        <span class="text-[var(--text-secondary)]">{{ asAnalysis(row).source?.name ?? '-' }}</span>
                    </template>

                    <template #cell-config="{ row }">
                        <span class="text-[var(--text-secondary)]">{{ asAnalysis(row).config?.name ?? '-' }}</span>
                    </template>

                    <template #cell-duplicates="{ row }">
                        <span
                            v-if="asAnalysis(row).report"
                            class="font-sans tabular-nums font-semibold"
                            :class="(asAnalysis(row).report?.duplicate_group_count ?? 0) > 0 ? 'text-[var(--amber-fg)]' : 'text-[var(--in-fg)]'"
                        >
                            {{ (asAnalysis(row).report?.duplicate_group_count ?? 0).toLocaleString('id-ID') }} grup
                        </span>
                        <span v-else class="text-[var(--text-muted)]">-</span>
                    </template>

                    <template #cell-status="{ row }">
                        <Badge :variant="analysisStatusMeta(asAnalysis(row).status).variant" size="sm" dot>
                            {{ analysisStatusMeta(asAnalysis(row).status).label }}
                        </Badge>
                    </template>

                    <template #cell-ai_status="{ row }">
                        <Badge
                            v-if="asAnalysis(row).status !== 'failed'"
                            :variant="aiStatusMeta(asAnalysis(row).ai_status).variant"
                            size="sm"
                            dot
                        >
                            {{ aiStatusMeta(asAnalysis(row).ai_status).label }}
                        </Badge>
                        <span v-else class="text-[var(--text-muted)] text-[12px]">-</span>
                    </template>

                    <template #cell-actions="{ row }">
                        <div class="inline-flex items-center justify-end gap-1.5 flex-nowrap whitespace-nowrap">
                            <Link v-if="asAnalysis(row).report" :href="`/reports/${asAnalysis(row).report!.id}`">
                                <Button size="xs" variant="secondary">Laporan</Button>
                            </Link>
                            <Link :href="`/analyses/${asAnalysis(row).id}`">
                                <Button size="xs" variant="ghost">Detail</Button>
                            </Link>
                        </div>
                    </template>
                </DataTable>
            </section>
        </div>
    </AppLayout>
</template>
