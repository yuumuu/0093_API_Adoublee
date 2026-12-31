<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    Checkbox,
    Input,
    Modal,
    StatCard,
    Tag,
    UiAlert,
    UiSelect,
    type UiSelectOption,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AiQuotaStatus, AnalysisItem, ConfigOption, SharedData } from '@/types';
import {
    aiStatusMeta,
    analysisStatusMeta,
    canRetryAnalysis,
    formatDateTimeWib,
    formatNumber,
    retryLabel,
} from '@/utils/format';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    Clock,
    FileBarChart2,
    FileText,
    Pencil,
    RefreshCw,
    Trash2,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    analysis: AnalysisItem;
    configs: ConfigOption[];
    aiQuota: AiQuotaStatus;
}>();

const isAdmin = computed(() => Boolean(usePage<SharedData>().props.auth?.user?.is_admin));

const isActive = computed(
    () =>
        props.analysis.status === 'queued' ||
        props.analysis.status === 'processing' ||
        (props.analysis.status === 'done' && props.analysis.ai_status === 'pending'),
);

let pollTimer: ReturnType<typeof setInterval> | null = null;
function syncPolling() {
    if (isActive.value) {
        if (!pollTimer) {
            pollTimer = setInterval(() => {
                router.reload({ only: ['analysis', 'aiQuota'] });
            }, 3500);
        }
    } else if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
}

watch(isActive, syncPolling);
onMounted(syncPolling);
onBeforeUnmount(() => {
    if (pollTimer) clearInterval(pollTimer);
});

const statusMeta = computed(() => analysisStatusMeta(props.analysis.status));
const aiMeta = computed(() => aiStatusMeta(props.analysis.ai_status));
const retryable = computed(() => canRetryAnalysis(props.analysis));

const retrying = ref(false);
function triggerRetry() {
    retrying.value = true;
    router.post(
        `/analyses/${props.analysis.id}/retry`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                retrying.value = false;
            },
        },
    );
}

// Modal Edit Label & Konfigurasi
const editOpen = ref(false);
const editForm = useForm({
    label: props.analysis.label,
    config_id: props.analysis.config_id ? String(props.analysis.config_id) : '',
    ai_consent: false,
});

const configOptions = computed<UiSelectOption[]>(() =>
    props.configs.map((c) => ({
        value: String(c.id),
        label: c.name,
    })),
);

const configChanged = computed(
    () => editForm.config_id !== '' && Number(editForm.config_id) !== props.analysis.config_id,
);

function openEdit() {
    editForm.clearErrors();
    editForm.label = props.analysis.label;
    editForm.config_id = props.analysis.config_id ? String(props.analysis.config_id) : '';
    editForm.ai_consent = false;
    editOpen.value = true;
}

function submitEdit() {
    editForm.patch(`/analyses/${props.analysis.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

// Delete
const deleteOpen = ref(false);
const isDeleting = ref(false);
function confirmDelete() {
    isDeleting.value = true;
    router.delete(`/analyses/${props.analysis.id}`, {
        onFinish: () => {
            isDeleting.value = false;
            deleteOpen.value = false;
        },
    });
}

function stepCardClass(state: 'done' | 'active' | 'failed' | 'warning' | 'idle'): string {
    if (state === 'done') return 'border-emerald-500/35 bg-emerald-500/[0.04]';
    if (state === 'active') return 'border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)]';
    if (state === 'failed') return 'border-rose-500/40 bg-rose-500/[0.05]';
    if (state === 'warning') return 'border-[var(--amber-border)] bg-[var(--amber-soft)]';
    return 'border-[var(--border-default)] bg-[var(--bg-surface)]';
}

const detectStepState = computed<'done' | 'active' | 'failed' | 'idle'>(() => {
    if (props.analysis.status === 'done') return 'done';
    if (props.analysis.status === 'processing' || props.analysis.status === 'queued') return 'active';
    if (props.analysis.status === 'failed') return 'failed';
    return 'idle';
});

const aiStepState = computed<'done' | 'active' | 'failed' | 'warning' | 'idle'>(() => {
    if (props.analysis.status !== 'done') return 'idle';
    if (props.analysis.ai_status === 'ok') return 'done';
    if (props.analysis.ai_status === 'pending') return 'active';
    if (props.analysis.ai_status === 'quota_exceeded') return 'warning';
    if (props.analysis.ai_status === 'failed') return 'failed';
    return 'idle';
});
</script>

<template>
    <Head :title="`Analisis: ${analysis.label}`" />

    <AppLayout
        :title="analysis.label"
        icon="scan"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Analyses', href: '/analyses' },
            { label: `#${analysis.id}` },
        ]"
    >
        <!-- Top Action Strip -->
        <div class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] px-4 md:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <Link href="/analyses">
                    <Button variant="ghost" size="sm">
                        <template #icon-left><ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" /></template>
                        Kembali
                    </Button>
                </Link>
                <Badge v-if="isAdmin && analysis.user" variant="neutral" size="sm">
                    Pemilik: {{ analysis.user.email }}
                </Badge>
                <Badge :variant="statusMeta.variant" size="sm" dot>
                    Deteksi: {{ statusMeta.label }}
                </Badge>
                <Badge v-if="analysis.status !== 'failed'" :variant="aiMeta.variant" size="sm" dot>
                    AI: {{ aiMeta.label }}
                </Badge>
                <span v-if="isActive" class="inline-flex items-center gap-1 text-[11px] font-medium text-[var(--link-fg)]">
                    <RefreshCw class="w-3 h-3 animate-spin" aria-hidden="true" />
                    Memantau status...
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Button
                    v-if="analysis.status !== 'processing'"
                    variant="secondary"
                    size="sm"
                    @click="openEdit"
                >
                    <template #icon-left><Pencil class="w-3.5 h-3.5" aria-hidden="true" /></template>
                    Ubah Label / Config
                </Button>
                <Button
                    v-if="retryable"
                    variant="secondary"
                    size="sm"
                    :loading="retrying"
                    @click="triggerRetry"
                >
                    <template #icon-left><RefreshCw class="w-3.5 h-3.5" aria-hidden="true" /></template>
                    {{ retryLabel(analysis) }}
                </Button>
                <Link v-if="analysis.report" :href="`/reports/${analysis.report.id}`">
                    <Button variant="primary" size="sm">
                        <template #icon-left><FileBarChart2 class="w-3.5 h-3.5" aria-hidden="true" /></template>
                        Buka Laporan
                    </Button>
                </Link>
                <Button
                    variant="ghost"
                    size="sm"
                    class="text-rose-600 hover:bg-rose-500/10"
                    :disabled="analysis.status === 'processing'"
                    @click="deleteOpen = true"
                >
                    <template #icon-left><Trash2 class="w-3.5 h-3.5" aria-hidden="true" /></template>
                    Hapus
                </Button>
            </div>
        </div>

        <div class="max-w-[1200px] mx-auto px-4 md:px-6 py-5 space-y-5">
            <!-- Header -->
            <div>
                <h1 class="text-[18px] font-semibold text-[var(--text-primary)]">{{ analysis.label }}</h1>
                <p class="text-[12px] text-[var(--text-secondary)] mt-0.5 tabular-nums">
                    Dibuat {{ formatDateTimeWib(analysis.created_at) }}
                    <span v-if="analysis.source"> &middot; Sumber: <strong>{{ analysis.source.name }}</strong></span>
                </p>
            </div>

            <!-- Alert Error / Kuota AI -->
            <UiAlert v-if="analysis.status === 'failed'" variant="danger" title="Deteksi Duplikasi Gagal">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span>{{ analysis.error_message || 'Terjadi kesalahan saat memproses sumber data.' }}</span>
                    <Button size="xs" variant="secondary" :loading="retrying" @click="triggerRetry">
                        <template #icon-left><RefreshCw class="w-3 h-3" aria-hidden="true" /></template>
                        Retry Deteksi
                    </Button>
                </div>
            </UiAlert>

            <UiAlert
                v-else-if="analysis.status === 'done' && (analysis.ai_status === 'failed' || analysis.ai_status === 'quota_exceeded')"
                :variant="analysis.ai_status === 'quota_exceeded' ? 'warning' : 'danger'"
                :title="analysis.ai_status === 'quota_exceeded' ? 'Kuota Ringkasan AI Tercapai' : 'Ringkasan AI Gagal Dibuat'"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <div>{{ analysis.ai_error || 'Ringkasan AI tidak dapat dihasilkan saat ini. Laporan duplikasi tetap tersedia lengkap.' }}</div>
                        <div v-if="analysis.ai_retry_after_at" class="text-[11.5px] font-medium tabular-nums">
                            Waktu tunggu selesai: {{ formatDateTimeWib(analysis.ai_retry_after_at) }}
                        </div>
                    </div>
                    <Button size="xs" variant="secondary" :loading="retrying" @click="triggerRetry">
                        <template #icon-left><RefreshCw class="w-3 h-3" aria-hidden="true" /></template>
                        Retry AI
                    </Button>
                </div>
            </UiAlert>

            <!-- Pipeline 2 Tahap -->
            <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Tahapan Pemeriksaan</h2>
                    <span class="text-[11.5px] text-[var(--text-muted)] tabular-nums">
                        Kuota AI hari ini: {{ aiQuota.used }}/{{ aiQuota.limit }} ({{ aiQuota.timezone ?? 'WIB' }})
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <!-- Tahap 1 -->
                    <div class="rounded-[var(--radius-md)] border p-4 space-y-2.5" :class="stepCardClass(detectStepState)">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <CheckCircle2 v-if="detectStepState === 'done'" class="w-4 h-4 text-emerald-600 shrink-0" aria-hidden="true" />
                                <RefreshCw v-else-if="detectStepState === 'active'" class="w-4 h-4 text-[var(--brand-accent)] animate-spin shrink-0" aria-hidden="true" />
                                <AlertTriangle v-else-if="detectStepState === 'failed'" class="w-4 h-4 text-rose-600 shrink-0" aria-hidden="true" />
                                <Clock v-else class="w-4 h-4 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                                <div>
                                    <div class="text-[13px] font-semibold text-[var(--text-primary)]">1. Pencarian Data Ganda</div>
                                    <div class="text-[11px] text-[var(--text-muted)]">Mencocokkan baris sesuai aturan kolom</div>
                                </div>
                            </div>
                            <Badge :variant="statusMeta.variant" size="sm" dot>{{ statusMeta.label }}</Badge>
                        </div>

                        <div class="text-[11.5px] text-[var(--text-secondary)] space-y-1 tabular-nums">
                            <div>Mulai: <strong class="text-[var(--text-primary)]">{{ formatDateTimeWib(analysis.started_at) }}</strong></div>
                            <div>Selesai: <strong class="text-[var(--text-primary)]">{{ formatDateTimeWib(analysis.finished_at) }}</strong></div>
                        </div>
                    </div>

                    <!-- Tahap 2 -->
                    <div class="rounded-[var(--radius-md)] border p-4 space-y-2.5" :class="stepCardClass(aiStepState)">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <FileText v-if="aiStepState === 'done'" class="w-4 h-4 text-[var(--amber-accent)] shrink-0" aria-hidden="true" />
                                <RefreshCw v-else-if="aiStepState === 'active'" class="w-4 h-4 text-[var(--brand-accent)] animate-spin shrink-0" aria-hidden="true" />
                                <AlertTriangle v-else-if="aiStepState === 'failed' || aiStepState === 'warning'" class="w-4 h-4 text-[var(--amber-accent)] shrink-0" aria-hidden="true" />
                                <Clock v-else class="w-4 h-4 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                                <div>
                                    <div class="text-[13px] font-semibold text-[var(--text-primary)]">2. Ringkasan AI</div>
                                    <div class="text-[11px] text-[var(--text-muted)]">Menyusun ringkasan dari maks. 20 baris contoh</div>
                                </div>
                            </div>
                            <Badge :variant="aiMeta.variant" size="sm" dot>{{ aiMeta.label }}</Badge>
                        </div>

                        <div class="text-[11.5px] text-[var(--text-secondary)] space-y-1">
                            <div v-if="analysis.ai_status === 'ok'">Ringkasan AI berhasil ditambahkan ke laporan.</div>
                            <div v-else-if="analysis.status !== 'done'">Menunggu tahap deteksi duplikasi selesai.</div>
                            <div v-else-if="analysis.ai_status === 'pending'">Sedang memproses ringkasan dari maks. 20 baris sampel...</div>
                            <div v-else-if="analysis.ai_error">{{ analysis.ai_error }}</div>
                            <div v-if="analysis.ai_retry_after_at" class="tabular-nums text-[11px] text-[var(--text-muted)]">
                                Dapat diulang setelah: {{ formatDateTimeWib(analysis.ai_retry_after_at) }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Ringkasan Hasil (jika laporan sudah tersedia) -->
            <div v-if="analysis.report" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <StatCard
                    title="Grup Duplikat"
                    :value="formatNumber(analysis.report.duplicate_group_count)"
                    :numeric-value="analysis.report.duplicate_group_count"
                    subtitle="Kelompok nilai kunci ganda"
                    tone="warning"
                    sticker="warning"
                />
                <StatCard
                    title="Baris Terdampak"
                    :value="formatNumber(analysis.report.affected_row_count)"
                    :numeric-value="analysis.report.affected_row_count"
                    subtitle="Total baris dalam grup ganda"
                    tone="danger"
                    sticker="report"
                />
                <StatCard
                    title="Status Ringkasan AI"
                    :value="aiMeta.label"
                    subtitle="Terpisah dari deteksi duplikat"
                    :tone="analysis.ai_status === 'ok' ? 'success' : 'brand'"
                    sticker="checklist"
                />
            </div>

            <!-- Metadata Sumber & Konfigurasi -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 space-y-3">
                    <h3 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Sumber Data</h3>
                    <div v-if="analysis.source" class="space-y-2 text-[12.5px]">
                        <div class="flex items-center justify-between py-1 border-b border-[var(--border-subtle)]">
                            <span class="text-[var(--text-muted)]">Nama</span>
                            <span class="font-medium text-[var(--text-primary)]">{{ analysis.source.name }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-[var(--border-subtle)]">
                            <span class="text-[var(--text-muted)]">Jumlah Baris</span>
                            <span class="font-medium tabular-nums">{{ formatNumber(analysis.source.row_count) }}</span>
                        </div>
                        <div v-if="analysis.source.columns && analysis.source.columns.length > 0" class="pt-1 space-y-1.5">
                            <div class="text-[11.5px] text-[var(--text-muted)]">Kolom Sumber ({{ analysis.source.columns.length }})</div>
                            <div class="flex flex-wrap gap-1">
                                <Tag v-for="col in analysis.source.columns.slice(0, 12)" :key="col" variant="neutral" size="sm">
                                    {{ col }}
                                </Tag>
                                <Tag v-if="analysis.source.columns.length > 12" variant="brand" size="sm">
                                    +{{ analysis.source.columns.length - 12 }} lagi
                                </Tag>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-[12px] text-[var(--text-muted)]">Sumber sudah tidak tersedia.</p>
                </section>

                <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 space-y-3">
                    <h3 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Konfigurasi Deteksi</h3>
                    <div v-if="analysis.config" class="space-y-2 text-[12.5px]">
                        <div class="flex items-center justify-between py-1 border-b border-[var(--border-subtle)]">
                            <span class="text-[var(--text-muted)]">Nama</span>
                            <span class="font-medium text-[var(--text-primary)]">{{ analysis.config.name }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-[var(--border-subtle)]">
                            <span class="text-[var(--text-muted)]">Normalisasi</span>
                            <div class="inline-flex gap-1.5">
                                <Badge :variant="analysis.config.normalize_case ? 'success' : 'neutral'" size="sm">
                                    {{ analysis.config.normalize_case ? 'Abaikan huruf besar/kecil' : 'Bedakan huruf besar/kecil' }}
                                </Badge>
                                <Badge :variant="analysis.config.normalize_trim ? 'success' : 'neutral'" size="sm">
                                    {{ analysis.config.normalize_trim ? 'Hapus spasi berlebih' : 'Biarkan spasi' }}
                                </Badge>
                            </div>
                        </div>
                        <div v-if="analysis.config.key_columns && analysis.config.key_columns.length > 0" class="pt-1 space-y-1.5">
                            <div class="text-[11.5px] text-[var(--text-muted)]">Kolom Kunci</div>
                            <div class="flex flex-wrap gap-1">
                                <Tag v-for="col in analysis.config.key_columns" :key="col" variant="brand" size="sm">
                                    {{ col }}
                                </Tag>
                            </div>
                        </div>
                        <div v-if="analysis.ai_consent_at" class="flex items-center justify-between pt-2 border-t border-[var(--border-subtle)] text-[11.5px]">
                            <span class="text-[var(--text-muted)]">Persetujuan AI</span>
                            <span class="tabular-nums text-[var(--text-secondary)]">{{ formatDateTimeWib(analysis.ai_consent_at) }}</span>
                        </div>
                    </div>
                    <p v-else class="text-[12px] text-[var(--text-muted)]">Konfigurasi sudah tidak tersedia.</p>
                </section>
            </div>
        </div>

        <!-- Modal Edit Label & Konfigurasi -->
        <Modal
            :open="editOpen"
            title="Ubah Analisis"
            description="Perbarui label analisis atau ganti konfigurasi deteksi."
            size="md"
            @close="editOpen = false"
        >
            <form id="edit-analysis-form" class="space-y-4" @submit.prevent="submitEdit">
                <Input
                    id="edit-an-label"
                    v-model="editForm.label"
                    label="Label Analisis"
                    :error="editForm.errors.label"
                    required
                />

                <UiSelect
                    id="edit-an-config"
                    v-model="editForm.config_id"
                    label="Konfigurasi"
                    :options="configOptions"
                    placeholder="Pilih konfigurasi..."
                    searchable
                />

                <div
                    v-if="configChanged"
                    class="rounded-[var(--radius-md)] border border-[var(--amber-border)] bg-[var(--amber-soft)] p-3 space-y-2"
                >
                    <p class="text-[11.5px] text-[var(--amber-fg)] leading-relaxed">
                        Mengganti konfigurasi akan <strong>mengulang deteksi duplikasi</strong> dari awal dan memerlukan persetujuan ulang pengiriman maks. 20 baris sampel ke AI.
                    </p>
                    <Checkbox
                        id="edit-an-consent"
                        v-model="editForm.ai_consent"
                        label="Saya menyetujui pengiriman ulang sampel ke AI."
                        :error="editForm.errors.ai_consent"
                    />
                </div>
            </form>

            <template #footer>
                <div class="flex items-center justify-end gap-2">
                    <Button variant="secondary" @click="editOpen = false">Batal</Button>
                    <Button
                        type="submit"
                        form="edit-analysis-form"
                        variant="primary"
                        :loading="editForm.processing"
                    >
                        Simpan
                    </Button>
                </div>
            </template>
        </Modal>

        <!-- AlertDialog Hapus -->
        <AlertDialog
            :open="deleteOpen"
            title="Hapus Analisis?"
            :description="`Analisis &quot;${analysis.label}&quot; beserta laporannya akan dihapus permanen.`"
            confirm-label="Ya, Hapus"
            variant="danger"
            :loading="isDeleting"
            @confirm="confirmDelete"
            @cancel="deleteOpen = false"
        />
    </AppLayout>
</template>
