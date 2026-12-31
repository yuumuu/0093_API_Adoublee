<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    CopyButton,
    DataTable,
    Input,
    Modal,
    StatCard,
    Tag,
    Textarea,
    UiAlert,
    UiSelect,
    type DataTableColumn,
    type UiSelectOption,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Paginated, ReportGroupItem, ReportItem, SharedData } from '@/types';
import { aiStatusMeta, formatDateTimeWib, formatNumber } from '@/utils/format';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    Download,
    ExternalLink,
    FileText,
    Pencil,
    RefreshCw,
    Share2,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    report: ReportItem;
    groups: Paginated<ReportGroupItem>;
}>();

const page = usePage<SharedData>();
const createdShareUrl = computed(() => page.props.flash?.createdShareUrl ?? null);
const currentUser = computed(() => page.props.auth?.user ?? null);
const isAdmin = computed(() => Boolean(currentUser.value?.is_admin));
const canQuickShare = computed(() => !props.report.user_id || props.report.user_id === currentUser.value?.id);

// Edit Judul & Catatan Modal
const editOpen = ref(false);
const editForm = useForm({
    title: props.report.title,
    notes: props.report.notes ?? '',
});

function openEdit() {
    editForm.clearErrors();
    editForm.title = props.report.title;
    editForm.notes = props.report.notes ?? '';
    editOpen.value = true;
}

function submitEdit() {
    editForm.patch(`/reports/${props.report.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

// Bagikan Laporan Modal
const shareOpen = ref(false);
const shareForm = useForm({
    report_id: props.report.id,
    expires_in_days: '7',
});

const durationOptions: UiSelectOption[] = [
    { value: '1', label: '1 Hari', description: 'Cocok untuk review cepat' },
    { value: '7', label: '7 Hari', description: 'Rekomendasi standar tim' },
    { value: '30', label: '30 Hari', description: 'Tautan aktif satu bulan' },
];

function openShare() {
    shareForm.clearErrors();
    shareForm.report_id = props.report.id;
    shareForm.expires_in_days = '7';
    shareOpen.value = true;
}

function submitShare() {
    shareForm.transform((d) => ({
        report_id: Number(d.report_id),
        expires_in_days: Number(d.expires_in_days),
    })).post('/shares', {
        preserveScroll: true,
        onSuccess: () => {
            shareOpen.value = false;
        },
    });
}

// Retry AI Summary
const retryingAi = ref(false);
function retryAi() {
    if (!props.report.analysis_id) return;
    retryingAi.value = true;
    router.post(
        `/analyses/${props.report.analysis_id}/retry`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                retryingAi.value = false;
            },
        },
    );
}

// Hapus Laporan
const deleteOpen = ref(false);
const isDeleting = ref(false);
function confirmDelete() {
    isDeleting.value = true;
    router.delete(`/reports/${props.report.id}`, {
        onFinish: () => {
            isDeleting.value = false;
            deleteOpen.value = false;
        },
    });
}

const aiFailedOrQuota = computed(
    () =>
        props.report.analysis?.ai_status === 'failed' ||
        props.report.analysis?.ai_status === 'quota_exceeded',
);

const groupColumns: DataTableColumn[] = [
    { key: 'key_value', label: 'Nilai Kunci Duplikat', minWidth: '180px' },
    { key: 'row_count', label: 'Jumlah', align: 'right', nowrap: true },
    { key: 'row_numbers', label: 'Nomor Baris Terlibat', minWidth: '260px' },
];

const groupRows = computed(() => props.groups.data as unknown as Record<string, unknown>[]);
const asGroup = (row: Record<string, unknown>) => row as unknown as ReportGroupItem;
</script>

<template>
    <Head :title="report.title" />

    <AppLayout
        :title="report.title"
        icon="report"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Reports', href: '/reports' },
            { label: `#${report.id}` },
        ]"
    >
        <!-- Top Action Bar -->
        <div class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] px-4 md:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <Link href="/reports">
                    <Button variant="ghost" size="sm">
                        <template #icon-left><ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" /></template>
                        Kembali
                    </Button>
                </Link>
                <Badge v-if="isAdmin && report.user" variant="neutral" size="sm">
                    Pemilik: {{ report.user.email }}
                </Badge>
                <Badge v-if="report.ai_generated" variant="warning" size="sm">
                    <template #default>
                        <span class="inline-flex items-center gap-1">
                            <FileText class="w-3 h-3" aria-hidden="true" />
                            AI Ringkasan
                        </span>
                    </template>
                </Badge>
                <Badge v-else-if="report.analysis?.ai_status" :variant="aiStatusMeta(report.analysis.ai_status).variant" size="sm" dot>
                    {{ aiStatusMeta(report.analysis.ai_status).label }}
                </Badge>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Button v-if="canQuickShare" variant="primary" size="sm" @click="openShare">
                    <template #icon-left><Share2 class="w-3.5 h-3.5" aria-hidden="true" /></template>
                    Bagikan
                </Button>
                <Button variant="secondary" size="sm" @click="openEdit">
                    <template #icon-left><Pencil class="w-3.5 h-3.5" aria-hidden="true" /></template>
                    Ubah Judul &amp; Catatan
                </Button>
                <a :href="`/reports/${report.id}/export`">
                    <Button variant="secondary" size="sm">
                        <template #icon-left><Download class="w-3.5 h-3.5" aria-hidden="true" /></template>
                        Ekspor CSV
                    </Button>
                </a>
                <Button
                    variant="ghost"
                    size="sm"
                    class="text-rose-600 hover:bg-rose-500/10"
                    @click="deleteOpen = true"
                >
                    <template #icon-left><Trash2 class="w-3.5 h-3.5" aria-hidden="true" /></template>
                    Hapus
                </Button>
            </div>
        </div>

        <div class="max-w-[1280px] mx-auto px-4 md:px-6 py-5 space-y-5">
            <!-- Header -->
            <div>
                <h1 class="text-[18px] font-semibold text-[var(--text-primary)]">{{ report.title }}</h1>
                <p class="text-[12px] text-[var(--text-secondary)] mt-0.5 tabular-nums">
                    Dibuat {{ formatDateTimeWib(report.created_at) }}
                    <span v-if="report.analysis">
                        &middot;
                        <Link :href="`/analyses/${report.analysis.id}`" class="text-[var(--link-fg)] hover:underline">
                            Lihat Analisis #{{ report.analysis.id }}
                        </Link>
                    </span>
                </p>
            </div>

            <!-- One-Time Share URL Banner -->
            <UiAlert v-if="createdShareUrl" variant="success" title="Tautan Berbagi Siap Digunakan (Tampil Sekali)">
                <div class="space-y-2 mt-1">
                    <p class="text-[12px]">Salin tautan di bawah ini sekarang. Demi keamanan, tautan asli tidak disimpan di server.</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <code class="flex-1 min-w-[200px] px-2.5 py-1.5 rounded-[var(--radius-sm)] bg-[var(--bg-surface)] border border-[var(--border-default)] text-[12px] text-[var(--text-primary)] break-all">
                            {{ createdShareUrl }}
                        </code>
                        <CopyButton :text="createdShareUrl" label="Salin URL" variant="secondary" size="sm" />
                        <a :href="createdShareUrl" target="_blank" rel="noopener noreferrer">
                            <Button variant="primary" size="sm">
                                <template #icon-left><ExternalLink class="w-3.5 h-3.5" aria-hidden="true" /></template>
                                Pratinjau
                            </Button>
                        </a>
                    </div>
                </div>
            </UiAlert>

            <!-- 3 KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <StatCard
                    title="Grup Duplikat"
                    :value="formatNumber(report.duplicate_group_count)"
                    :numeric-value="report.duplicate_group_count"
                    subtitle="Kelompok nilai kunci identik"
                    tone="warning"
                    sticker="warning"
                />
                <StatCard
                    title="Baris Terdampak"
                    :value="formatNumber(report.affected_row_count)"
                    :numeric-value="report.affected_row_count"
                    subtitle="Total baris terdeteksi ganda"
                    tone="danger"
                    sticker="report"
                />
                <StatCard
                    title="Model Ringkasan AI"
                    :value="report.ai_model || (report.ai_generated ? 'AI Aktif' : 'Belum Tersedia')"
                    :subtitle="report.ai_generated ? 'Dihasilkan dari sampel maks. 20 baris' : 'Dapat dicoba ulang jika gagal'"
                    :tone="report.ai_generated ? 'success' : 'neutral'"
                    sticker="checklist"
                />
            </div>

            <!-- AI Summary Card + Mandatory Disclaimer -->
            <section
                v-if="report.ai_generated && report.summary"
                class="border border-[var(--amber-border)] rounded-[var(--radius-lg)] overflow-hidden bg-[var(--bg-surface)]"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-[var(--amber-border)] bg-[var(--amber-soft)]">
                    <div class="flex items-center gap-2">
                        <FileText class="w-4 h-4 text-[var(--amber-accent)] shrink-0" aria-hidden="true" />
                        <h2 class="text-[13.5px] font-semibold text-[var(--amber-fg)]">Ringkasan AI</h2>
                    </div>
                    <Badge v-if="report.ai_model" variant="neutral" size="sm">{{ report.ai_model }}</Badge>
                </div>

                <div class="p-4 text-[13.5px] leading-relaxed text-[var(--text-primary)] whitespace-pre-line">
                    {{ report.summary }}
                </div>

                <div class="px-4 py-2.5 border-t border-[var(--amber-border)] bg-[var(--amber-soft)]/50 flex items-start gap-2 text-[11.5px] text-[var(--amber-fg)]">
                    <AlertTriangle class="w-3.5 h-3.5 shrink-0 mt-0.5 text-[var(--amber-accent)]" aria-hidden="true" />
                    <span>
                        <strong>Perhatian:</strong> Ringkasan ini dibuat oleh AI berdasarkan sampel data dan dapat mengandung kesalahan. Selalu verifikasi kembali temuan pada tabel kelompok duplikasi di bawah.
                    </span>
                </div>
            </section>

            <!-- AI Retry Banner (jika summary kosong & gagal/kuota habis) -->
            <UiAlert
                v-else-if="aiFailedOrQuota"
                :variant="report.analysis?.ai_status === 'quota_exceeded' ? 'warning' : 'danger'"
                :title="report.analysis?.ai_status === 'quota_exceeded' ? 'Ringkasan AI Menunggu Reset Kuota' : 'Ringkasan AI Gagal Dibuat'"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <div>{{ report.analysis?.ai_error || 'Ringkasan AI belum tersedia, namun data duplikasi di bawah tetap akurat dan lengkap.' }}</div>
                        <div v-if="report.analysis?.ai_retry_after_at" class="text-[11.5px] font-medium tabular-nums">
                            Coba kembali setelah: {{ formatDateTimeWib(report.analysis.ai_retry_after_at) }}
                        </div>
                    </div>
                    <Button size="xs" variant="secondary" :loading="retryingAi" @click="retryAi">
                        <template #icon-left><RefreshCw class="w-3 h-3" aria-hidden="true" /></template>
                        Coba Ulang Ringkasan AI
                    </Button>
                </div>
            </UiAlert>

            <UiAlert v-else-if="report.analysis?.ai_status === 'pending'" variant="info" title="Ringkasan AI Sedang Diproses">
                Sistem sedang menyusun ringkasan AI secara terpisah. Data kelompok duplikasi di bawah sudah siap digunakan.
            </UiAlert>

            <!-- Catatan Pengguna -->
            <section
                v-if="report.notes"
                class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 space-y-1.5"
            >
                <div class="flex items-center justify-between">
                    <h2 class="text-[13px] font-semibold text-[var(--text-primary)]">Catatan Laporan</h2>
                    <Button size="xs" variant="ghost" @click="openEdit">Ubah</Button>
                </div>
                <p class="text-[13px] text-[var(--text-secondary)] whitespace-pre-line leading-relaxed">
                    {{ report.notes }}
                </p>
            </section>

            <!-- Tabel Kelompok Duplikat -->
            <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden bg-[var(--bg-canvas)]">
                <div class="flex items-center justify-between px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                    <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">
                        Kelompok Duplikasi ({{ formatNumber(groups.total) }})
                    </h2>
                    <span class="text-[11.5px] text-[var(--text-muted)] tabular-nums">
                        Halaman {{ groups.current_page }} dari {{ groups.last_page }}
                    </span>
                </div>

                <DataTable
                    :columns="groupColumns"
                    :rows="groupRows"
                    row-key="id"
                    :searchable="false"
                    :pagination="groups"
                    empty-title="Tidak ada data duplikat"
                    empty-description="Selamat! Seluruh baris pada sumber data ini unik berdasarkan konfigurasi kolom kunci yang dipilih."
                    empty-sticker="checklist"
                    class="!border-0 !rounded-none"
                >
                    <template #cell-key_value="{ row }">
                        <span class="font-medium text-[var(--text-primary)] break-all">{{ asGroup(row).key_value || '(kosong)' }}</span>
                    </template>

                    <template #cell-row_count="{ row }">
                        <Badge variant="warning" size="sm" class="tabular-nums">
                            {{ formatNumber(asGroup(row).row_count) }} baris
                        </Badge>
                    </template>

                    <template #cell-row_numbers="{ row }">
                        <div class="flex flex-wrap gap-1 max-w-[480px]">
                            <Tag
                                v-for="num in asGroup(row).row_numbers.slice(0, 15)"
                                :key="num"
                                variant="neutral"
                                size="sm"
                                class="tabular-nums"
                            >
                                #{{ num }}
                            </Tag>
                            <Tag v-if="asGroup(row).row_numbers.length > 15" variant="brand" size="sm" class="tabular-nums">
                                +{{ asGroup(row).row_numbers.length - 15 }} baris lagi
                            </Tag>
                        </div>
                    </template>
                </DataTable>
            </section>
        </div>

        <!-- Modal Edit Judul & Catatan -->
        <Modal
            :open="editOpen"
            title="Ubah Judul & Catatan"
            description="Catatan ini juga akan tampil pada halaman tautan berbagi publik."
            size="md"
            @close="editOpen = false"
        >
            <form id="edit-report-form" class="space-y-4" @submit.prevent="submitEdit">
                <Input
                    id="rep-title"
                    v-model="editForm.title"
                    label="Judul Laporan"
                    :error="editForm.errors.title"
                    required
                />
                <Textarea
                    id="rep-notes"
                    v-model="editForm.notes"
                    label="Catatan"
                    placeholder="Tambahkan konteks atau tindak lanjut pembersihan data..."
                    :rows="4"
                    :error="editForm.errors.notes"
                />
            </form>

            <template #footer>
                <div class="flex items-center justify-end gap-2">
                    <Button variant="secondary" @click="editOpen = false">Batal</Button>
                    <Button type="submit" form="edit-report-form" variant="primary" :loading="editForm.processing">
                        Simpan
                    </Button>
                </div>
            </template>
        </Modal>

        <!-- Modal Bagikan Laporan -->
        <Modal
            :open="shareOpen"
            title="Bagikan Laporan Publik"
            description="Buat tautan baca-saja sementara. Token asli hanya tampil sekali setelah dibuat."
            size="sm"
            @close="shareOpen = false"
        >
            <form id="quick-share-form" class="space-y-4" @submit.prevent="submitShare">
                <UiSelect
                    id="quick-share-days"
                    v-model="shareForm.expires_in_days"
                    label="Masa Berlaku Tautan"
                    :options="durationOptions"
                    required
                />
            </form>
            <template #footer>
                <div class="flex items-center justify-end gap-2">
                    <Button variant="secondary" @click="shareOpen = false">Batal</Button>
                    <Button type="submit" form="quick-share-form" variant="primary" :loading="shareForm.processing">
                        Buat Tautan
                    </Button>
                </div>
            </template>
        </Modal>

        <!-- AlertDialog Hapus -->
        <AlertDialog
            :open="deleteOpen"
            title="Hapus Laporan?"
            :description="`Laporan &quot;${report.title}&quot; beserta seluruh tautan berbagi terkait akan dihapus permanen.`"
            confirm-label="Ya, Hapus"
            variant="danger"
            :loading="isDeleting"
            @confirm="confirmDelete"
            @cancel="deleteOpen = false"
        />
    </AppLayout>
</template>
