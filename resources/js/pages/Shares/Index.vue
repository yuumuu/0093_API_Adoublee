<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    CopyButton,
    DataTable,
    Modal,
    StatCard,
    Tabs,
    UiAlert,
    UiSelect,
    type DataTableColumn,
    type UiSelectOption,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Paginated, ShareItem, SharedData } from '@/types';
import { formatDateTimeWib, formatNumber } from '@/utils/format';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Ban, CalendarClock, ExternalLink, Plus, Search, Share2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    reports: Array<{ id: number; title: string }>;
    shares: Paginated<ShareItem>;
    summaryStats: {
        total: number;
        active: number;
        expired: number;
        revoked: number;
    };
    filters: {
        status: string;
        search: string;
    };
}>();

const page = usePage<SharedData>();
const createdShareUrl = computed(() => page.props.flash?.createdShareUrl ?? null);
const isAdmin = computed(() => Boolean(page.props.auth?.user?.is_admin));

const statusFilter = ref(props.filters.status ?? '');
const search = ref(props.filters.search ?? '');
const isFiltering = ref(false);

const statusTabs = [
    { key: '', label: 'Semua' },
    { key: 'active', label: 'Aktif' },
    { key: 'expired', label: 'Kedaluwarsa' },
    { key: 'revoked', label: 'Dicabut' },
];

let searchTimer: ReturnType<typeof setTimeout> | null = null;
function applyFilters(nextStatus = statusFilter.value, nextSearch = search.value) {
    statusFilter.value = nextStatus;
    search.value = nextSearch;
    router.get(
        '/shares',
        {
            status: nextStatus || undefined,
            search: nextSearch || undefined,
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

function onSearchInput(val: string) {
    search.value = val;
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(statusFilter.value, val), 300);
}

const durationOptions: UiSelectOption[] = [
    { value: '1', label: '1 Hari', description: 'Aktif 24 jam' },
    { value: '7', label: '7 Hari', description: 'Rekomendasi standar' },
    { value: '30', label: '30 Hari', description: 'Aktif satu bulan' },
];

const reportOptions = computed<UiSelectOption[]>(() =>
    props.reports.map((r) => ({
        value: String(r.id),
        label: r.title,
    })),
);

// Modal Create Share
const createOpen = ref(false);
const createForm = useForm({
    report_id: props.reports[0] ? String(props.reports[0].id) : '',
    expires_in_days: '7',
});

function openCreate() {
    createForm.clearErrors();
    createForm.report_id = props.reports[0] ? String(props.reports[0].id) : '';
    createForm.expires_in_days = '7';
    createOpen.value = true;
}

function submitCreate() {
    createForm.transform((d) => ({
        report_id: Number(d.report_id),
        expires_in_days: Number(d.expires_in_days),
    })).post('/shares', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}

// Modal Extend Expiry
const extendTarget = ref<ShareItem | null>(null);
const extendForm = useForm({ expires_in_days: '7' });

function openExtend(item: ShareItem) {
    extendTarget.value = item;
    extendForm.clearErrors();
    extendForm.expires_in_days = '7';
}

function submitExtend() {
    if (!extendTarget.value) return;
    extendForm.transform((d) => ({
        expires_in_days: Number(d.expires_in_days),
    })).patch(`/shares/${extendTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            extendTarget.value = null;
        },
    });
}

// AlertDialog Revoke
const revokeTarget = ref<ShareItem | null>(null);
const isRevoking = ref(false);

function confirmRevoke() {
    if (!revokeTarget.value) return;
    isRevoking.value = true;
    router.post(
        `/shares/${revokeTarget.value.id}/revoke`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                isRevoking.value = false;
                revokeTarget.value = null;
            },
        },
    );
}

function shareStatusMeta(s: ShareItem): { label: string; variant: 'success' | 'warning' | 'danger' } {
    if (s.is_revoked) return { label: 'Dicabut', variant: 'danger' };
    if (s.is_expired) return { label: 'Kedaluwarsa', variant: 'warning' };
    return { label: 'Aktif', variant: 'success' };
}

const columns = computed<DataTableColumn[]>(() => {
    const cols: DataTableColumn[] = [
        { key: 'report', label: 'Laporan', minWidth: '200px' },
    ];
    if (isAdmin.value) {
        cols.push({ key: 'owner', label: 'Pemilik', nowrap: true });
    }
    cols.push(
        { key: 'status', label: 'Status', nowrap: true },
        { key: 'expires_at', label: 'Kedaluwarsa (WIB)', nowrap: true },
        { key: 'created_at', label: 'Dibuat (WIB)', nowrap: true },
        { key: 'actions', label: 'Aksi', align: 'right', nowrap: true },
    );
    return cols;
});

const rows = computed(() => props.shares.data as unknown as Record<string, unknown>[]);
const asShare = (row: Record<string, unknown>) => row as unknown as ShareItem;
</script>

<template>
    <Head title="Shares" />

    <AppLayout
        title="Shares"
        icon="key"
        :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: 'Shares' }]"
    >
        <!-- Top Filter Strip -->
        <div class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] px-4 md:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <Tabs
                    :model-value="statusFilter"
                    :items="statusTabs"
                    variant="pills"
                    @update:model-value="(val) => applyFilters(val, search)"
                />
                <div class="relative w-full sm:w-64">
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
            </div>

            <Button variant="primary" size="sm" @click="openCreate">
                <template #icon-left><Plus class="w-3.5 h-3.5" aria-hidden="true" /></template>
                Buat Tautan Berbagi
            </Button>
        </div>

        <div class="max-w-[1440px] mx-auto px-4 md:px-6 py-5 space-y-5">
            <div>
                <h1 class="text-[16px] font-semibold text-[var(--text-primary)]">Tautan Berbagi Publik</h1>
                <p class="text-[12px] text-[var(--text-secondary)]">
                    Demi keamanan, tautan asli hanya tampil sekali saat dibuat. Anda dapat memperpanjang masa berlaku atau mencabut tautan kapan saja.
                </p>
            </div>

            <!-- One-Time URL Banner -->
            <UiAlert v-if="createdShareUrl" variant="success" title="Tautan Berbagi Baru (Hanya Tampil Sekali)">
                <div class="space-y-2 mt-1">
                    <p class="text-[12px]">Segera salin URL ini. Setelah halaman dimuat ulang, tautan asli tidak dapat dilihat kembali.</p>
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

            <!-- 4 KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <StatCard
                    title="Total Tautan"
                    :value="formatNumber(summaryStats.total)"
                    :numeric-value="summaryStats.total"
                    subtitle="Seluruh riwayat share"
                    tone="brand"
                    sticker="key"
                />
                <StatCard
                    title="Aktif"
                    :value="formatNumber(summaryStats.active)"
                    :numeric-value="summaryStats.active"
                    subtitle="Dapat diakses publik saat ini"
                    tone="success"
                    sticker="audit"
                />
                <StatCard
                    title="Kedaluwarsa"
                    :value="formatNumber(summaryStats.expired)"
                    :numeric-value="summaryStats.expired"
                    subtitle="Dapat diperpanjang"
                    tone="warning"
                    sticker="calendar"
                />
                <StatCard
                    title="Dicabut"
                    :value="formatNumber(summaryStats.revoked)"
                    :numeric-value="summaryStats.revoked"
                    subtitle="Ditutup permanen"
                    tone="danger"
                    sticker="lock"
                />
            </div>

            <!-- Tabel Tautan -->
            <section
                class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden bg-[var(--bg-canvas)] transition-opacity duration-150"
                :class="isFiltering ? 'opacity-65 pointer-events-none' : ''"
            >
                <DataTable
                    :columns="columns"
                    :rows="rows"
                    row-key="id"
                    :searchable="false"
                    :pagination="shares"
                    empty-title="Belum ada tautan berbagi"
                    empty-description="Bagikan hasil laporan duplikasi secara aman dengan tautan sementara tanpa mengharuskan penerima login."
                    empty-sticker="key"
                    class="!border-0 !rounded-none"
                >
                    <template #empty>
                        <Button variant="primary" size="sm" @click="openCreate">
                            <template #icon-left><Share2 class="w-3.5 h-3.5" aria-hidden="true" /></template>
                            Buat Tautan Pertama
                        </Button>
                    </template>

                    <template #cell-report="{ row }">
                        <Link
                            v-if="asShare(row).report"
                            :href="`/reports/${asShare(row).report!.id}`"
                            class="font-medium text-[var(--text-primary)] hover:text-[var(--link-fg)] hover:underline"
                        >
                            {{ asShare(row).report!.title }}
                        </Link>
                        <span v-else class="text-[var(--text-muted)]">Laporan #{{ asShare(row).report_id }}</span>
                    </template>

                    <template #cell-owner="{ row }">
                        <Badge v-if="asShare(row).user" variant="neutral" size="sm">
                            {{ asShare(row).user!.email }}
                        </Badge>
                        <span v-else class="text-[var(--text-muted)]">-</span>
                    </template>

                    <template #cell-status="{ row }">
                        <Badge :variant="shareStatusMeta(asShare(row)).variant" size="sm" dot>
                            {{ shareStatusMeta(asShare(row)).label }}
                        </Badge>
                    </template>

                    <template #cell-expires_at="{ row }">
                        <span class="text-[var(--text-secondary)] whitespace-nowrap tabular-nums">
                            {{ formatDateTimeWib(asShare(row).expires_at) }}
                        </span>
                    </template>

                    <template #cell-created_at="{ row }">
                        <span class="text-[var(--text-secondary)] whitespace-nowrap tabular-nums">
                            {{ formatDateTimeWib(asShare(row).created_at) }}
                        </span>
                    </template>

                    <template #cell-actions="{ row }">
                        <div class="inline-flex items-center justify-end gap-1.5 flex-nowrap whitespace-nowrap">
                            <Button
                                v-if="!asShare(row).is_revoked"
                                size="xs"
                                variant="secondary"
                                @click="openExtend(asShare(row))"
                            >
                                <template #icon-left><CalendarClock class="w-3.5 h-3.5" aria-hidden="true" /></template>
                                Perpanjang
                            </Button>
                            <Button
                                v-if="!asShare(row).is_revoked"
                                size="xs"
                                variant="ghost"
                                class="text-rose-600 hover:bg-rose-500/10"
                                @click="revokeTarget = asShare(row)"
                            >
                                <template #icon-left><Ban class="w-3.5 h-3.5" aria-hidden="true" /></template>
                                Cabut
                            </Button>
                            <span v-else class="text-[11px] text-[var(--text-muted)] pr-2">Tidak aktif</span>
                        </div>
                    </template>
                </DataTable>
            </section>
        </div>

        <!-- Modal Buat Tautan -->
        <Modal
            :open="createOpen"
            title="Buat Tautan Berbagi"
            description="Pilih laporan yang ingin dibagikan dan lama masa berlaku tautan."
            size="sm"
            @close="createOpen = false"
        >
            <form id="create-share-form" class="space-y-4" @submit.prevent="submitCreate">
                <UiAlert v-if="reports.length === 0" variant="warning">
                    Belum ada laporan yang tersedia untuk dibagikan. Jalankan analisis terlebih dahulu.
                </UiAlert>
                <UiSelect
                    id="share-report"
                    v-model="createForm.report_id"
                    label="Laporan"
                    :options="reportOptions"
                    placeholder="Pilih laporan..."
                    searchable
                    required
                    :error="createForm.errors.report_id"
                />
                <UiSelect
                    id="share-days"
                    v-model="createForm.expires_in_days"
                    label="Masa Berlaku"
                    :options="durationOptions"
                    required
                    :error="createForm.errors.expires_in_days"
                />
            </form>
            <template #footer>
                <div class="flex items-center justify-end gap-2">
                    <Button variant="secondary" @click="createOpen = false">Batal</Button>
                    <Button
                        type="submit"
                        form="create-share-form"
                        variant="primary"
                        :loading="createForm.processing"
                        :disabled="reports.length === 0"
                    >
                        Buat Tautan
                    </Button>
                </div>
            </template>
        </Modal>

        <!-- Modal Perpanjang Masa Berlaku -->
        <Modal
            :open="extendTarget !== null"
            title="Perpanjang Masa Berlaku"
            :description="`Atur ulang masa aktif tautan untuk &quot;${extendTarget?.report?.title ?? ''}&quot; terhitung mulai hari ini.`"
            size="sm"
            @close="extendTarget = null"
        >
            <form id="extend-share-form" class="space-y-4" @submit.prevent="submitExtend">
                <UiSelect
                    id="extend-days"
                    v-model="extendForm.expires_in_days"
                    label="Durasi Baru"
                    :options="durationOptions"
                    required
                />
            </form>
            <template #footer>
                <div class="flex items-center justify-end gap-2">
                    <Button variant="secondary" @click="extendTarget = null">Batal</Button>
                    <Button type="submit" form="extend-share-form" variant="primary" :loading="extendForm.processing">
                        Perbarui Durasi
                    </Button>
                </div>
            </template>
        </Modal>

        <!-- AlertDialog Cabut -->
        <AlertDialog
            :open="revokeTarget !== null"
            title="Cabut Tautan Berbagi?"
            :description="`Tautan untuk &quot;${revokeTarget?.report?.title ?? ''}&quot; akan langsung tidak dapat diakses publik.`"
            confirm-label="Ya, Cabut Tautan"
            variant="danger"
            :loading="isRevoking"
            @confirm="confirmRevoke"
            @cancel="revokeTarget = null"
        />
    </AppLayout>
</template>
