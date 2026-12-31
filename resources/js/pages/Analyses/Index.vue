<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    Checkbox,
    DataTable,
    Drawer,
    Input,
    StatCard,
    Tabs,
    UiAlert,
    UiSelect,
    type DataTableColumn,
    type UiSelectOption,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AiQuotaStatus, AnalysisItem, ConfigOption, Paginated, SharedData, SourceOption } from '@/types';
import {
    aiStatusMeta,
    analysisStatusMeta,
    canRetryAnalysis,
    formatDateTimeWib,
    formatNumber,
    formatShortDate,
    retryLabel,
} from '@/utils/format';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { AlertTriangle, Eye, FileBarChart2, FileText, Play, Plus, RefreshCw, Trash2 } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    analyses: Paginated<AnalysisItem>;
    sources: SourceOption[];
    configs: ConfigOption[];
    hasActiveJobs: boolean;
    summaryStats: {
        total: number;
        done: number;
        active: number;
        failed: number;
        ai_attention: number;
    };
    aiQuota: AiQuotaStatus;
    filters: {
        status: string;
        ai_status: string;
    };
}>();

const isAdmin = computed(() => Boolean(usePage<SharedData>().props.auth?.user?.is_admin));

const statusFilter = ref(props.filters.status ?? '');
const aiStatusFilter = ref(props.filters.ai_status ?? '');
const isFiltering = ref(false);

const statusTabs = [
    { key: '', label: 'Semua' },
    { key: 'queued', label: 'Antre' },
    { key: 'processing', label: 'Diproses' },
    { key: 'done', label: 'Selesai' },
    { key: 'failed', label: 'Gagal' },
];

const aiStatusOptions: UiSelectOption[] = [
    { value: '', label: 'Semua Status AI' },
    { value: 'pending', label: 'Menunggu AI' },
    { value: 'ok', label: 'AI Selesai' },
    { value: 'failed', label: 'AI Gagal' },
    { value: 'quota_exceeded', label: 'Kuota Habis' },
];

function applyFilters(nextStatus = statusFilter.value, nextAiStatus = aiStatusFilter.value) {
    statusFilter.value = nextStatus;
    aiStatusFilter.value = nextAiStatus;
    router.get(
        '/analyses',
        {
            status: nextStatus || undefined,
            ai_status: nextAiStatus || undefined,
        },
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
}

// Auto-polling ketika ada job aktif atau ringkasan AI masih pending
let pollTimer: ReturnType<typeof setInterval> | null = null;
function syncPolling() {
    if (props.hasActiveJobs) {
        if (!pollTimer) {
            pollTimer = setInterval(() => {
                router.reload({
                    only: ['analyses', 'hasActiveJobs', 'summaryStats', 'aiQuota'],
                });
            }, 4000);
        }
    } else if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
}

watch(() => props.hasActiveJobs, syncPolling);
onMounted(syncPolling);
onBeforeUnmount(() => {
    if (pollTimer) clearInterval(pollTimer);
});

// Drawer Buat Analisis Baru
const createDrawerOpen = ref(false);
const createForm = useForm({
    source_id: props.sources[0] ? String(props.sources[0].id) : '',
    config_id: props.configs[0] ? String(props.configs[0].id) : '',
    label: '',
    ai_consent: false,
});

const sourceOptions = computed<UiSelectOption[]>(() =>
    props.sources.map((s) => ({
        value: String(s.id),
        label: s.name,
        description: `${formatNumber(s.row_count)} baris`,
    })),
);

const configOptions = computed<UiSelectOption[]>(() =>
    props.configs.map((c) => ({
        value: String(c.id),
        label: c.name,
    })),
);

function openCreate() {
    createForm.clearErrors();
    createForm.source_id = props.sources[0] ? String(props.sources[0].id) : '';
    createForm.config_id = props.configs[0] ? String(props.configs[0].id) : '';
    createForm.label = '';
    createForm.ai_consent = false;
    createDrawerOpen.value = true;
}

function submitCreate() {
    createForm.post('/analyses', {
        preserveScroll: true,
        onSuccess: () => {
            createDrawerOpen.value = false;
            createForm.reset();
            createForm.ai_consent = false;
        },
    });
}

// Retry handler
const retryingId = ref<number | null>(null);
function triggerRetry(item: AnalysisItem) {
    retryingId.value = item.id;
    router.post(
        `/analyses/${item.id}/retry`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                retryingId.value = null;
            },
        },
    );
}

// Delete handler
const deleteTarget = ref<AnalysisItem | null>(null);
const isDeleting = ref(false);
function confirmDelete() {
    if (!deleteTarget.value) return;
    isDeleting.value = true;
    router.delete(`/analyses/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deleteTarget.value = null;
        },
    });
}

const columns = computed<DataTableColumn[]>(() => {
    const cols: DataTableColumn[] = [
        { key: 'label', label: 'Analisis & Sumber', minWidth: '220px' },
    ];
    if (isAdmin.value) {
        cols.push({ key: 'owner', label: 'Pemilik', nowrap: true });
    }
    cols.push(
        { key: 'status', label: 'Status Deteksi', nowrap: true },
        { key: 'ai_status', label: 'Status AI', nowrap: true },
        { key: 'result', label: 'Temuan', align: 'right', nowrap: true },
        { key: 'created_at', label: 'Waktu', nowrap: true },
        { key: 'actions', label: 'Aksi', align: 'right', nowrap: true },
    );
    return cols;
});

const rows = computed(() => props.analyses.data as unknown as Record<string, unknown>[]);
const asAnalysis = (row: Record<string, unknown>) => row as unknown as AnalysisItem;
</script>

<template>
    <Head title="Analyses" />

    <AppLayout
        title="Analyses"
        icon="scan"
        :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: 'Analyses' }]"
    >
        <!-- Top Filter Strip -->
        <div class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] px-4 md:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <Tabs
                    :model-value="statusFilter"
                    :items="statusTabs"
                    variant="pills"
                    @update:model-value="(val) => applyFilters(val, aiStatusFilter)"
                />
                <div class="w-44">
                    <UiSelect
                        :model-value="aiStatusFilter"
                        :options="aiStatusOptions"
                        placeholder="Semua Status AI"
                        size="sm"
                        aria-label="Filter status AI"
                        @update:model-value="(val) => applyFilters(statusFilter, val)"
                    />
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span
                    v-if="hasActiveJobs"
                    class="inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] border border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] px-2 py-1 text-[11px] font-medium text-[var(--link-fg)]"
                >
                    <RefreshCw class="w-3 h-3 animate-spin" aria-hidden="true" />
                    <span>Pembaruan otomatis</span>
                </span>
                <span
                    class="inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] border border-[var(--amber-border)] bg-[var(--amber-soft)] px-2.5 py-1 text-[11px] font-medium text-[var(--amber-fg)] tabular-nums"
                >
                    <FileText class="w-3.5 h-3.5 text-[var(--amber-accent)] shrink-0" aria-hidden="true" />
                    <span>
                        {{ aiQuota.scope === 'global' ? 'Kuota AI Global' : 'Kuota AI' }}:
                        {{ aiQuota.used }}/{{ aiQuota.limit }} ({{ aiQuota.timezone ?? 'WIB' }})
                    </span>
                </span>
                <Button variant="primary" size="sm" @click="openCreate">
                    <template #icon-left>
                        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Analisis Baru
                </Button>
            </div>
        </div>

        <div class="max-w-[1440px] mx-auto px-4 md:px-6 py-5 space-y-5">
            <div>
                <h1 class="text-[16px] font-semibold text-[var(--text-primary)]">Analisis Duplikasi</h1>
                <p class="text-[12px] text-[var(--text-secondary)]">
                    Setiap pemeriksaan berjalan dalam 2 langkah otomatis: mencari baris ganda terlebih dahulu, lalu menyusun ringkasan AI secara terpisah.
                </p>
            </div>

            <!-- 4 KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <StatCard
                    title="Total Analisis"
                    :value="formatNumber(summaryStats.total)"
                    :numeric-value="summaryStats.total"
                    subtitle="Seluruh pekerjaan tercatat"
                    tone="brand"
                    sticker="scan"
                />
                <StatCard
                    title="Deteksi Selesai"
                    :value="formatNumber(summaryStats.done)"
                    :numeric-value="summaryStats.done"
                    subtitle="Laporan duplikasi siap dibuka"
                    tone="success"
                    sticker="checklist"
                />
                <StatCard
                    title="Sedang Berjalan"
                    :value="formatNumber(summaryStats.active)"
                    :numeric-value="summaryStats.active"
                    subtitle="Antre, proses, atau menunggu AI"
                    tone="warning"
                    sticker="calendar"
                />
                <StatCard
                    title="Perlu Perhatian"
                    :value="formatNumber(summaryStats.failed + summaryStats.ai_attention)"
                    :numeric-value="summaryStats.failed + summaryStats.ai_attention"
                    :subtitle="`${summaryStats.failed} gagal · ${summaryStats.ai_attention} AI perlu retry`"
                    tone="danger"
                    sticker="warning"
                />
            </div>

            <UiAlert v-if="!aiQuota.allowed" variant="warning" title="Kuota Ringkasan AI Tercapai">
                {{ aiQuota.reason || 'Batas permintaan AI harian tercapai.' }}
                <span v-if="aiQuota.retry_after_at" class="font-medium">
                    Dapat dicoba kembali setelah {{ formatDateTimeWib(aiQuota.retry_after_at) }}.
                </span>
            </UiAlert>

            <!-- Tabel Analisis -->
            <section
                class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden bg-[var(--bg-canvas)] transition-opacity duration-150"
                :class="isFiltering ? 'opacity-65 pointer-events-none' : ''"
            >
                <DataTable
                    :columns="columns"
                    :rows="rows"
                    row-key="id"
                    :searchable="false"
                    :pagination="analyses"
                    empty-title="Belum ada analisis"
                    empty-description="Jalankan analisis pertama dengan memilih sumber data dan konfigurasi kolom kunci."
                    empty-sticker="scan"
                    class="!border-0 !rounded-none"
                >
                    <template #empty>
                        <Button variant="primary" size="sm" @click="openCreate">
                            <template #icon-left>
                                <Play class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            Jalankan Analisis Pertama
                        </Button>
                    </template>

                    <template #cell-label="{ row }">
                        <div class="min-w-0 max-w-[260px]">
                            <Link
                                :href="`/analyses/${asAnalysis(row).id}`"
                                class="font-medium text-[var(--text-primary)] hover:text-[var(--link-fg)] hover:underline truncate block"
                            >
                                {{ asAnalysis(row).label }}
                            </Link>
                            <div class="text-[11px] text-[var(--text-muted)] truncate">
                                {{ asAnalysis(row).source?.name ?? '-' }} &middot; {{ asAnalysis(row).config?.name ?? '-' }}
                            </div>
                        </div>
                    </template>

                    <template #cell-owner="{ row }">
                        <Badge v-if="asAnalysis(row).user" variant="neutral" size="sm">
                            {{ asAnalysis(row).user!.email }}
                        </Badge>
                        <span v-else class="text-[var(--text-muted)]">-</span>
                    </template>

                    <template #cell-status="{ row }">
                        <div class="space-y-1">
                            <Badge :variant="analysisStatusMeta(asAnalysis(row).status).variant" size="sm" dot>
                                {{ analysisStatusMeta(asAnalysis(row).status).label }}
                            </Badge>
                            <div
                                v-if="asAnalysis(row).status === 'failed' && asAnalysis(row).error_message"
                                class="text-[10.5px] text-rose-600 dark:text-rose-400 max-w-[200px] truncate"
                                :title="asAnalysis(row).error_message ?? undefined"
                            >
                                {{ asAnalysis(row).error_message }}
                            </div>
                        </div>
                    </template>

                    <template #cell-ai_status="{ row }">
                        <div v-if="asAnalysis(row).status !== 'failed'" class="space-y-1 max-w-[220px]">
                            <Badge :variant="aiStatusMeta(asAnalysis(row).ai_status).variant" size="sm" dot>
                                {{ aiStatusMeta(asAnalysis(row).ai_status).label }}
                            </Badge>
                            <div
                                v-if="asAnalysis(row).ai_error && (asAnalysis(row).ai_status === 'failed' || asAnalysis(row).ai_status === 'quota_exceeded')"
                                class="text-[10.5px] text-[var(--amber-fg)] flex items-start gap-1 leading-snug"
                                :title="asAnalysis(row).ai_error ?? undefined"
                            >
                                <AlertTriangle class="w-3 h-3 shrink-0 mt-0.5" aria-hidden="true" />
                                <span class="truncate block max-w-[190px]">{{ asAnalysis(row).ai_error }}</span>
                            </div>
                            <div
                                v-if="asAnalysis(row).ai_status === 'quota_exceeded' && asAnalysis(row).ai_retry_after_at"
                                class="text-[10px] text-[var(--text-muted)] tabular-nums"
                            >
                                Ulangi: {{ formatDateTimeWib(asAnalysis(row).ai_retry_after_at) }}
                            </div>
                        </div>
                        <span v-else class="text-[11.5px] text-[var(--text-muted)]">-</span>
                    </template>

                    <template #cell-result="{ row }">
                        <div v-if="asAnalysis(row).report" class="text-right font-sans tabular-nums">
                            <div
                                class="text-[12.5px] font-semibold"
                                :class="(asAnalysis(row).report?.duplicate_group_count ?? 0) > 0 ? 'text-[var(--amber-fg)]' : 'text-[var(--in-fg)]'"
                            >
                                {{ formatNumber(asAnalysis(row).report?.duplicate_group_count) }} grup
                            </div>
                            <div class="text-[10.5px] text-[var(--text-muted)]">
                                {{ formatNumber(asAnalysis(row).report?.affected_row_count) }} baris
                            </div>
                        </div>
                        <span v-else class="text-[12px] text-[var(--text-muted)]">-</span>
                    </template>

                    <template #cell-created_at="{ row }">
                        <span class="text-[var(--text-secondary)] whitespace-nowrap tabular-nums">
                            {{ formatShortDate(asAnalysis(row).created_at) }}
                        </span>
                    </template>

                    <template #cell-actions="{ row }">
                        <div class="inline-flex items-center justify-end gap-1.5 flex-nowrap whitespace-nowrap">
                            <Button
                                v-if="canRetryAnalysis(asAnalysis(row))"
                                size="xs"
                                variant="secondary"
                                :loading="retryingId === asAnalysis(row).id"
                                @click="triggerRetry(asAnalysis(row))"
                            >
                                <template #icon-left>
                                    <RefreshCw class="w-3 h-3" aria-hidden="true" />
                                </template>
                                {{ retryLabel(asAnalysis(row)) }}
                            </Button>
                            <Link v-if="asAnalysis(row).report" :href="`/reports/${asAnalysis(row).report!.id}`">
                                <Button size="xs" variant="secondary">
                                    <template #icon-left><FileBarChart2 class="w-3 h-3" aria-hidden="true" /></template>
                                    Laporan
                                </Button>
                            </Link>
                            <Link :href="`/analyses/${asAnalysis(row).id}`">
                                <Button size="xs" variant="ghost" aria-label="Detail analisis">
                                    <template #icon-left><Eye class="w-3.5 h-3.5" aria-hidden="true" /></template>
                                </Button>
                            </Link>
                            <Button
                                size="xs"
                                variant="ghost"
                                class="text-rose-600 hover:bg-rose-500/10"
                                :disabled="asAnalysis(row).status === 'processing'"
                                aria-label="Hapus analisis"
                                @click="deleteTarget = asAnalysis(row)"
                            >
                                <template #icon-left><Trash2 class="w-3.5 h-3.5" aria-hidden="true" /></template>
                            </Button>
                        </div>
                    </template>
                </DataTable>
            </section>
        </div>

        <!-- Drawer Analisis Baru -->
        <Drawer
            :open="createDrawerOpen"
            title="Jalankan Analisis Baru"
            description="Sistem akan mencari baris ganda terlebih dahulu, lalu membuat ringkasan AI secara terpisah."
            size="md"
            @close="createDrawerOpen = false"
        >
            <form id="create-analysis-form" class="p-4 space-y-4" @submit.prevent="submitCreate">
                <UiAlert v-if="sources.length === 0 || configs.length === 0" variant="warning" title="Prasyarat Belum Lengkap">
                    Pastikan Anda sudah memiliki minimal 1 <strong>Sumber Data</strong> dan 1 <strong>Konfigurasi</strong> sebelum menjalankan analisis.
                </UiAlert>

                <UiSelect
                    id="an-source"
                    v-model="createForm.source_id"
                    label="Sumber Data"
                    :options="sourceOptions"
                    placeholder="Pilih sumber data..."
                    searchable
                    required
                    :error="createForm.errors.source_id"
                />

                <UiSelect
                    id="an-config"
                    v-model="createForm.config_id"
                    label="Konfigurasi Kolom Kunci"
                    :options="configOptions"
                    placeholder="Pilih konfigurasi..."
                    searchable
                    required
                    :error="createForm.errors.config_id"
                />

                <Input
                    id="an-label"
                    v-model="createForm.label"
                    label="Label Analisis (Opsional)"
                    placeholder="Kosongkan untuk memakai nama konfigurasi"
                    :error="createForm.errors.label"
                />

                <div class="rounded-[var(--radius-md)] border border-[var(--amber-border)] bg-[var(--amber-soft)] p-3.5 space-y-2.5">
                    <div class="flex items-center gap-2 text-[12px] font-semibold text-[var(--amber-fg)]">
                        <FileText class="w-4 h-4 text-[var(--amber-accent)] shrink-0" aria-hidden="true" />
                        <span>Persetujuan Ringkasan AI &amp; Kuota</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-[var(--amber-fg)] opacity-90">
                        Maksimal <strong>20 baris sampel</strong> dari data sumber akan dikirim ke layanan AI hanya untuk menyusun ringkasan laporan.
                        Kuota saat ini: <strong>{{ aiQuota.used }}/{{ aiQuota.limit }} ringkasan/hari ({{ aiQuota.timezone ?? 'WIB' }})</strong>.
                    </p>
                    <Checkbox
                        id="an-ai-consent"
                        v-model="createForm.ai_consent"
                        label="Saya menyetujui pengiriman maks. 20 baris sampel ke AI untuk ringkasan laporan."
                        :error="createForm.errors.ai_consent"
                    />
                </div>
            </form>

            <template #footer>
                <div class="flex items-center justify-end gap-2 w-full">
                    <Button variant="secondary" @click="createDrawerOpen = false">Batal</Button>
                    <Button
                        type="submit"
                        form="create-analysis-form"
                        variant="primary"
                        :loading="createForm.processing"
                        :disabled="sources.length === 0 || configs.length === 0"
                    >
                        <template #icon-left>
                            <Play class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Antrekan Analisis
                    </Button>
                </div>
            </template>
        </Drawer>

        <!-- AlertDialog Hapus -->
        <AlertDialog
            :open="deleteTarget !== null"
            title="Hapus Analisis?"
            :description="`Analisis &quot;${deleteTarget?.label ?? ''}&quot; beserta laporan terkait akan dihapus permanen.`"
            confirm-label="Ya, Hapus"
            variant="danger"
            :loading="isDeleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AppLayout>
</template>
