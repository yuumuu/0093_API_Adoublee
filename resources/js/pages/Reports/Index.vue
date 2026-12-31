<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    DataTable,
    StatCard,
    type DataTableColumn,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Paginated, ReportItem, SharedData } from '@/types';
import { aiStatusMeta, formatNumber, formatShortDate } from '@/utils/format';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Download, Eye, FileText, Search, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    reports: Paginated<ReportItem>;
    summaryStats: {
        total: number;
        total_groups: number;
        total_affected_rows: number;
        with_ai_summary: number;
    };
    filters: {
        search: string;
    };
}>();

const isAdmin = computed(() => Boolean(usePage<SharedData>().props.auth?.user?.is_admin));

const search = ref(props.filters.search ?? '');
const isFiltering = ref(false);

let searchTimer: ReturnType<typeof setTimeout> | null = null;
function onSearchInput(val: string) {
    search.value = val;
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(
            '/reports',
            { search: val || undefined },
            {
                preserveState: true,
                preserveScroll: true,
                onStart: () => {
                    isFiltering.value = true;
                },
                onFinish: () => {
                    isFiltering.value = false;
                },
            },
        );
    }, 300);
}

const deleteTarget = ref<ReportItem | null>(null);
const isDeleting = ref(false);

function confirmDelete() {
    if (!deleteTarget.value) return;
    isDeleting.value = true;
    router.delete(`/reports/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deleteTarget.value = null;
        },
    });
}

const columns = computed<DataTableColumn[]>(() => {
    const cols: DataTableColumn[] = [
        { key: 'title', label: 'Judul Laporan', minWidth: '220px' },
    ];
    if (isAdmin.value) {
        cols.push({ key: 'owner', label: 'Pemilik', nowrap: true });
    }
    cols.push(
        { key: 'duplicate_group_count', label: 'Grup Duplikat', align: 'right', nowrap: true },
        { key: 'affected_row_count', label: 'Baris Terdampak', align: 'right', nowrap: true },
        { key: 'ai_status', label: 'Ringkasan AI', nowrap: true },
        { key: 'created_at', label: 'Dibuat', nowrap: true },
        { key: 'actions', label: 'Aksi', align: 'right', nowrap: true },
    );
    return cols;
});

const rows = computed(() => props.reports.data as unknown as Record<string, unknown>[]);
const asReport = (row: Record<string, unknown>) => row as unknown as ReportItem;
</script>

<template>
    <Head title="Reports" />

    <AppLayout
        title="Reports"
        icon="report"
        :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: 'Reports' }]"
    >
        <!-- Top Filter Strip -->
        <div class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] px-4 md:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative w-full sm:w-72">
                    <Search class="w-3.5 h-3.5 text-[var(--text-muted)] absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                    <input
                        :value="search"
                        type="search"
                        placeholder="Cari judul laporan..."
                        aria-label="Cari judul laporan"
                        class="w-full h-[var(--control-sm)] pl-8 pr-3 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:ring-2 focus:ring-[var(--brand-accent)]"
                        @input="onSearchInput(($event.target as HTMLInputElement).value)"
                    />
                </div>
                <Badge variant="neutral" size="sm" class="tabular-nums">
                    {{ formatNumber(summaryStats.total) }} laporan
                </Badge>
            </div>

            <Link href="/analyses">
                <Button variant="primary" size="sm">Jalankan Analisis Baru</Button>
            </Link>
        </div>

        <div class="max-w-[1440px] mx-auto px-4 md:px-6 py-5 space-y-5">
            <div>
                <h1 class="text-[16px] font-semibold text-[var(--text-primary)]">Laporan Duplikasi</h1>
                <p class="text-[12px] text-[var(--text-secondary)]">
                    Arsip hasil deteksi duplikasi lengkap dengan ringkasan AI, ekspor CSV, dan opsi berbagi tautan publik.
                </p>
            </div>

            <!-- 4 KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <StatCard
                    title="Total Laporan"
                    :value="formatNumber(summaryStats.total)"
                    :numeric-value="summaryStats.total"
                    subtitle="Laporan tersimpan"
                    tone="brand"
                    sticker="report"
                />
                <StatCard
                    title="Total Grup Duplikat"
                    :value="formatNumber(summaryStats.total_groups)"
                    :numeric-value="summaryStats.total_groups"
                    subtitle="Akumulasi seluruh laporan"
                    tone="warning"
                    sticker="warning"
                />
                <StatCard
                    title="Total Baris Terdampak"
                    :value="formatNumber(summaryStats.total_affected_rows)"
                    :numeric-value="summaryStats.total_affected_rows"
                    subtitle="Perlu ditinjau / dibersihkan"
                    tone="danger"
                    sticker="scan"
                />
                <StatCard
                    title="Dengan Ringkasan AI"
                    :value="formatNumber(summaryStats.with_ai_summary)"
                    :numeric-value="summaryStats.with_ai_summary"
                    subtitle="Tersedia narasi AI"
                    tone="success"
                    sticker="checklist"
                />
            </div>

            <!-- Tabel Laporan -->
            <section
                class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden bg-[var(--bg-canvas)] transition-opacity duration-150"
                :class="isFiltering ? 'opacity-65 pointer-events-none' : ''"
            >
                <DataTable
                    :columns="columns"
                    :rows="rows"
                    row-key="id"
                    :searchable="false"
                    :pagination="reports"
                    empty-title="Belum ada laporan"
                    empty-description="Laporan dibuat otomatis begitu sebuah analisis deteksi duplikasi selesai."
                    empty-sticker="report"
                    class="!border-0 !rounded-none"
                >
                    <template #empty>
                        <Link href="/analyses">
                            <Button variant="primary" size="sm">Buka Halaman Analyses</Button>
                        </Link>
                    </template>

                    <template #cell-title="{ row }">
                        <div class="min-w-0 max-w-[280px]">
                            <Link
                                :href="`/reports/${asReport(row).id}`"
                                class="font-medium text-[var(--text-primary)] hover:text-[var(--link-fg)] hover:underline truncate block"
                            >
                                {{ asReport(row).title }}
                            </Link>
                            <div v-if="asReport(row).analysis" class="text-[11px] text-[var(--text-muted)] truncate">
                                Analisis #{{ asReport(row).analysis!.id }} &middot; {{ asReport(row).analysis!.label }}
                            </div>
                        </div>
                    </template>

                    <template #cell-owner="{ row }">
                        <Badge v-if="asReport(row).user" variant="neutral" size="sm">
                            {{ asReport(row).user!.email }}
                        </Badge>
                        <span v-else class="text-[var(--text-muted)]">-</span>
                    </template>

                    <template #cell-duplicate_group_count="{ row }">
                        <span
                            class="font-sans tabular-nums font-semibold"
                            :class="asReport(row).duplicate_group_count > 0 ? 'text-[var(--amber-fg)]' : 'text-[var(--in-fg)]'"
                        >
                            {{ formatNumber(asReport(row).duplicate_group_count) }}
                        </span>
                    </template>

                    <template #cell-affected_row_count="{ row }">
                        <span class="font-sans tabular-nums text-[var(--text-secondary)]">
                            {{ formatNumber(asReport(row).affected_row_count) }}
                        </span>
                    </template>

                    <template #cell-ai_status="{ row }">
                        <Badge v-if="asReport(row).ai_generated" variant="warning" size="sm">
                            <template #default>
                                <span class="inline-flex items-center gap-1">
                                    <FileText class="w-3 h-3" aria-hidden="true" />
                                    AI Tersedia
                                </span>
                            </template>
                        </Badge>
                        <Badge
                            v-else-if="asReport(row).analysis?.ai_status"
                            :variant="aiStatusMeta(asReport(row).analysis!.ai_status).variant"
                            size="sm"
                            dot
                        >
                            {{ aiStatusMeta(asReport(row).analysis!.ai_status).label }}
                        </Badge>
                        <span v-else class="text-[11.5px] text-[var(--text-muted)]">-</span>
                    </template>

                    <template #cell-created_at="{ row }">
                        <span class="text-[var(--text-secondary)] whitespace-nowrap tabular-nums">
                            {{ formatShortDate(asReport(row).created_at) }}
                        </span>
                    </template>

                    <template #cell-actions="{ row }">
                        <div class="inline-flex items-center justify-end gap-1.5 flex-nowrap whitespace-nowrap">
                            <Link :href="`/reports/${asReport(row).id}`">
                                <Button size="xs" variant="secondary">
                                    <template #icon-left><Eye class="w-3.5 h-3.5" aria-hidden="true" /></template>
                                    Buka
                                </Button>
                            </Link>
                            <a :href="`/reports/${asReport(row).id}/export`">
                                <Button size="xs" variant="ghost" aria-label="Unduh CSV">
                                    <template #icon-left><Download class="w-3.5 h-3.5" aria-hidden="true" /></template>
                                </Button>
                            </a>
                            <Button
                                size="xs"
                                variant="ghost"
                                class="text-rose-600 hover:bg-rose-500/10"
                                aria-label="Hapus laporan"
                                @click="deleteTarget = asReport(row)"
                            >
                                <template #icon-left><Trash2 class="w-3.5 h-3.5" aria-hidden="true" /></template>
                            </Button>
                        </div>
                    </template>
                </DataTable>
            </section>
        </div>

        <AlertDialog
            :open="deleteTarget !== null"
            title="Hapus Laporan?"
            :description="`Laporan &quot;${deleteTarget?.title ?? ''}&quot; beserta seluruh tautan berbagi terkait akan dihapus permanen.`"
            confirm-label="Ya, Hapus"
            variant="danger"
            :loading="isDeleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AppLayout>
</template>
