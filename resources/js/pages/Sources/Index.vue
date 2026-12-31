<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    CopyButton,
    DataTable,
    Drawer,
    FileUploader,
    Input,
    Modal,
    StatCard,
    Tabs,
    Tag,
    UiAlert,
    type DataTableColumn,
    type UploadFileItem,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Paginated, SharedData, SourceItem } from '@/types';
import { formatNumber, formatShortDate } from '@/utils/format';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ExternalLink, Eye, FileSpreadsheet, FileUp, Link2, Pencil, Plus, Search, ShieldCheck, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    sources: Paginated<SourceItem>;
    filters: {
        search: string;
        type: string;
    };
    summaryStats: {
        total: number;
        file_count: number;
        link_count: number;
        total_rows: number;
    };
    maxUploadKb: number;
    maxRows: number;
    maxColumns: number;
    maxXlsxUncompressedMb: number;
}>();

const isAdmin = computed(() => Boolean(usePage<SharedData>().props.auth?.user?.is_admin));

const maxUploadMb = computed(() => Math.round((props.maxUploadKb / 1024) * 10) / 10);

const search = ref(props.filters.search ?? '');
const typeFilter = ref(props.filters.type ?? '');
const isFiltering = ref(false);

const typeTabs = [
    { key: '', label: 'Semua' },
    { key: 'file', label: 'Berkas' },
    { key: 'link', label: 'Tautan HTTPS' },
];

let searchTimer: ReturnType<typeof setTimeout> | null = null;
function applyFilters(nextType = typeFilter.value, nextSearch = search.value) {
    typeFilter.value = nextType;
    search.value = nextSearch;
    router.get(
        '/sources',
        {
            search: nextSearch || undefined,
            type: nextType || undefined,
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
    searchTimer = setTimeout(() => applyFilters(typeFilter.value, val), 300);
}

// Drawer Tambah Sumber
const addDrawerOpen = ref(false);
const addMode = ref<'file' | 'link'>('file');
const uploadItems = ref<UploadFileItem[]>([]);

const modeTabs = [
    { key: 'file', label: 'Unggah Berkas' },
    { key: 'link', label: 'Tautan HTTPS / Sheets' },
];

const addForm = useForm<{
    mode: 'file' | 'link';
    file: File | null;
    source_url: string;
}>({
    mode: 'file',
    file: null,
    source_url: '',
});

function openAddDrawer(mode: 'file' | 'link' = 'file') {
    addMode.value = mode;
    addForm.clearErrors();
    addForm.reset();
    addForm.mode = mode;
    uploadItems.value = [];
    addDrawerOpen.value = true;
}

function onFilesUpdate(items: UploadFileItem[]) {
    uploadItems.value = items;
    addForm.file = items[0]?.file ?? null;
}

function submitAdd() {
    addForm.mode = addMode.value;
    if (addMode.value === 'file') {
        addForm.file = uploadItems.value[0]?.file ?? null;
    }
    addForm.post('/sources', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            addDrawerOpen.value = false;
            uploadItems.value = [];
            addForm.reset();
        },
    });
}

// Drawer Detail Sumber
const detailSource = ref<SourceItem | null>(null);

// Modal Rename
const renameTarget = ref<SourceItem | null>(null);
const renameForm = useForm({ name: '' });

function openRename(item: SourceItem) {
    renameTarget.value = item;
    renameForm.name = item.name;
    renameForm.clearErrors();
}

function submitRename() {
    if (!renameTarget.value) return;
    renameForm.patch(`/sources/${renameTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            renameTarget.value = null;
        },
    });
}

// AlertDialog Hapus
const deleteTarget = ref<SourceItem | null>(null);
const isDeleting = ref(false);

function confirmDelete() {
    if (!deleteTarget.value) return;
    isDeleting.value = true;
    router.delete(`/sources/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deleteTarget.value = null;
        },
    });
}

const columns = computed<DataTableColumn[]>(() => {
    const cols: DataTableColumn[] = [
        { key: 'name', label: 'Nama Sumber', minWidth: '220px' },
    ];
    if (isAdmin.value) {
        cols.push({ key: 'owner', label: 'Pemilik', nowrap: true });
    }
    cols.push(
        { key: 'type', label: 'Tipe', nowrap: true },
        { key: 'row_count', label: 'Baris', align: 'right', nowrap: true },
        { key: 'columns', label: 'Kolom Terdeteksi', minWidth: '220px' },
        { key: 'created_at', label: 'Ditambahkan', nowrap: true },
        { key: 'actions', label: 'Aksi', align: 'right', nowrap: true },
    );
    return cols;
});

const rows = computed(() => props.sources.data as unknown as Record<string, unknown>[]);
const asSource = (row: Record<string, unknown>) => row as unknown as SourceItem;
</script>

<template>
    <Head title="Sources" />

    <AppLayout
        title="Sources"
        icon="empty-folder"
        :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: 'Sources' }]"
    >
        <!-- Top Context & Filter Strip -->
        <div class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] px-4 md:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <Tabs
                    :model-value="typeFilter"
                    :items="typeTabs"
                    variant="pills"
                    @update:model-value="(val) => applyFilters(val, search)"
                />
                <div class="relative w-full sm:w-64">
                    <Search class="w-3.5 h-3.5 text-[var(--text-muted)] absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                    <input
                        :value="search"
                        type="search"
                        placeholder="Cari nama sumber..."
                        aria-label="Cari nama sumber"
                        class="w-full h-[var(--control-sm)] pl-8 pr-3 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:ring-2 focus:ring-[var(--brand-accent)]"
                        @input="onSearchInput(($event.target as HTMLInputElement).value)"
                    />
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="hidden lg:inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] px-2.5 py-1 text-[11px] font-medium text-[var(--text-secondary)] tabular-nums">
                    <ShieldCheck class="w-3.5 h-3.5 text-[var(--brand-accent)] shrink-0" aria-hidden="true" />
                    <span>Maks. {{ maxUploadMb }} MB &middot; {{ formatNumber(maxRows) }} baris &middot; {{ maxColumns }} kolom &middot; Isi Excel {{ maxXlsxUncompressedMb }} MB</span>
                </span>
                <Button variant="primary" size="sm" @click="openAddDrawer('file')">
                    <template #icon-left>
                        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Tambah Sumber
                </Button>
            </div>
        </div>

        <div class="max-w-[1440px] mx-auto px-4 md:px-6 py-5 space-y-5">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-[16px] font-semibold text-[var(--text-primary)]">Sumber Data</h1>
                    <p class="text-[12px] text-[var(--text-secondary)]">
                        Unggah file CSV atau Excel, atau tempel tautan Google Sheets publik. Semua tautan diperiksa keamanannya secara otomatis.
                    </p>
                </div>
                <div class="flex items-center gap-2 sm:hidden">
                    <Button variant="secondary" size="sm" @click="openAddDrawer('link')">
                        <template #icon-left><Link2 class="w-3.5 h-3.5" aria-hidden="true" /></template>
                        Tautan
                    </Button>
                </div>
            </div>

            <!-- 4 KPI StatCards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <StatCard
                    title="Total Sumber"
                    :value="formatNumber(summaryStats.total)"
                    :numeric-value="summaryStats.total"
                    subtitle="Sumber terdaftar aktif"
                    tone="brand"
                    sticker="empty-folder"
                />
                <StatCard
                    title="Berkas CSV / XLSX"
                    :value="formatNumber(summaryStats.file_count)"
                    :numeric-value="summaryStats.file_count"
                    :subtitle="`Maks. ${maxUploadMb} MB / berkas`"
                    tone="success"
                    sticker="report"
                />
                <StatCard
                    title="Tautan Sheets / URL"
                    :value="formatNumber(summaryStats.link_count)"
                    :numeric-value="summaryStats.link_count"
                    subtitle="Tautan dicek aman otomatis"
                    tone="warning"
                    sticker="key"
                />
                <StatCard
                    title="Total Baris Terindeks"
                    :value="formatNumber(summaryStats.total_rows)"
                    :numeric-value="summaryStats.total_rows"
                    :subtitle="`Batas ${formatNumber(maxRows)} baris/sumber`"
                    tone="neutral"
                    sticker="scan"
                />
            </div>

            <!-- Tabel Sumber Data -->
            <section
                class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden bg-[var(--bg-canvas)] transition-opacity duration-150"
                :class="isFiltering ? 'opacity-65 pointer-events-none' : ''"
            >
                <DataTable
                    :columns="columns"
                    :rows="rows"
                    row-key="id"
                    :searchable="false"
                    :pagination="sources"
                    empty-title="Belum ada sumber data"
                    empty-description="Tambahkan berkas CSV/XLSX atau tautan Google Sheets untuk memulai deteksi duplikasi."
                    empty-sticker="empty-folder"
                    class="!border-0 !rounded-none"
                >
                    <template #empty>
                        <Button variant="primary" size="sm" @click="openAddDrawer('file')">
                            <template #icon-left>
                                <FileUp class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            Tambah Sumber Pertama
                        </Button>
                    </template>

                    <template #cell-name="{ row }">
                        <div class="min-w-0 max-w-[300px]">
                            <button
                                type="button"
                                class="font-medium text-[var(--text-primary)] hover:text-[var(--link-fg)] hover:underline truncate block text-left"
                                @click="detailSource = asSource(row)"
                            >
                                {{ asSource(row).name }}
                            </button>
                            <div class="text-[11px] text-[var(--text-muted)] truncate">
                                {{ asSource(row).type === 'file' ? (asSource(row).original_name || 'Berkas lokal') : (asSource(row).source_url || 'Tautan HTTPS') }}
                            </div>
                        </div>
                    </template>

                    <template #cell-owner="{ row }">
                        <Badge v-if="asSource(row).user" variant="neutral" size="sm">
                            {{ asSource(row).user!.email }}
                        </Badge>
                        <span v-else class="text-[var(--text-muted)]">-</span>
                    </template>

                    <template #cell-type="{ row }">
                        <Badge
                            :variant="asSource(row).type === 'file' ? 'success' : 'warning'"
                            size="sm"
                        >
                            <template #default>
                                <span class="inline-flex items-center gap-1">
                                    <FileSpreadsheet v-if="asSource(row).type === 'file'" class="w-3 h-3" aria-hidden="true" />
                                    <Link2 v-else class="w-3 h-3" aria-hidden="true" />
                                    {{ asSource(row).type === 'file' ? 'Berkas' : 'Tautan' }}
                                </span>
                            </template>
                        </Badge>
                    </template>

                    <template #cell-row_count="{ row }">
                        <span class="font-sans tabular-nums font-medium text-[var(--text-primary)]">
                            {{ formatNumber(asSource(row).row_count) }}
                        </span>
                    </template>

                    <template #cell-columns="{ row }">
                        <div class="flex flex-wrap items-center gap-1 max-w-[280px]">
                            <Tag
                                v-for="col in asSource(row).columns.slice(0, 3)"
                                :key="col"
                                variant="neutral"
                                size="sm"
                            >
                                {{ col }}
                            </Tag>
                            <button
                                v-if="asSource(row).columns.length > 3"
                                type="button"
                                class="inline-flex items-center rounded px-1.5 py-0.5 text-[10.5px] font-semibold bg-[var(--brand-accent-soft)] text-[var(--link-fg)] hover:opacity-80 tabular-nums"
                                @click="detailSource = asSource(row)"
                            >
                                +{{ asSource(row).columns.length - 3 }}
                            </button>
                            <span v-if="asSource(row).columns.length === 0" class="text-[11.5px] text-[var(--text-muted)]">-</span>
                        </div>
                    </template>

                    <template #cell-created_at="{ row }">
                        <span class="text-[var(--text-secondary)] whitespace-nowrap tabular-nums">
                            {{ formatShortDate(asSource(row).created_at) }}
                        </span>
                    </template>

                    <template #cell-actions="{ row }">
                        <div class="inline-flex items-center justify-end gap-1.5 flex-nowrap whitespace-nowrap">
                            <Button size="xs" variant="ghost" aria-label="Lihat detail sumber" @click="detailSource = asSource(row)">
                                <template #icon-left><Eye class="w-3.5 h-3.5" aria-hidden="true" /></template>
                                Detail
                            </Button>
                            <Button size="xs" variant="ghost" aria-label="Ubah nama sumber" @click="openRename(asSource(row))">
                                <template #icon-left><Pencil class="w-3.5 h-3.5" aria-hidden="true" /></template>
                            </Button>
                            <Button size="xs" variant="ghost" class="text-rose-600 hover:bg-rose-500/10" aria-label="Hapus sumber" @click="deleteTarget = asSource(row)">
                                <template #icon-left><Trash2 class="w-3.5 h-3.5" aria-hidden="true" /></template>
                            </Button>
                        </div>
                    </template>
                </DataTable>
            </section>
        </div>

        <!-- Drawer Tambah Sumber -->
        <Drawer
            :open="addDrawerOpen"
            title="Tambah Sumber Data"
            description="Unggah berkas lokal CSV/XLSX atau impor dari tautan HTTPS / Google Sheets publik."
            size="md"
            @close="addDrawerOpen = false"
        >
            <form id="add-source-form" class="space-y-4 p-4" @submit.prevent="submitAdd">
                <Tabs
                    :model-value="addMode"
                    :items="modeTabs"
                    variant="pills"
                    @update:model-value="(val) => { addMode = val as 'file' | 'link'; addForm.clearErrors(); }"
                />

                <UiAlert variant="info" title="Batas & Ketentuan Sumber Data">
                    <ul class="list-disc pl-4 space-y-0.5 text-[11.5px]">
                        <li>Ukuran file maksimal <strong>{{ maxUploadMb }} MB</strong> (.csv atau .xlsx)</li>
                        <li>Maksimal <strong>{{ formatNumber(maxRows) }} baris</strong> dan <strong>{{ maxColumns }} kolom</strong> per sumber</li>
                        <li>Isi file Excel setelah dibuka maksimal <strong>{{ maxXlsxUncompressedMb }} MB</strong></li>
                        <li>Tautan Google Sheets &amp; HTTPS diperiksa otomatis agar aman sebelum dibaca</li>
                    </ul>
                </UiAlert>

                <div v-if="addMode === 'file'" class="space-y-2">
                    <FileUploader
                        :model-value="uploadItems"
                        accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                        :max-size-mb="maxUploadMb"
                        :max-files="1"
                        :multiple="false"
                        label="Pilih Berkas CSV atau XLSX"
                        :hint="`Seret berkas ke sini atau klik untuk memilih (maks. ${maxUploadMb} MB)`"
                        :error="addForm.errors.file"
                        sticker="empty-folder"
                        @update:model-value="onFilesUpdate"
                    />
                </div>

                <div v-else class="space-y-2">
                    <Input
                        id="source-url-input"
                        v-model="addForm.source_url"
                        type="url"
                        label="Tautan HTTPS atau Google Sheets"
                        placeholder="https://docs.google.com/spreadsheets/d/..."
                        hint="Pastikan tautan dapat diakses publik tanpa login (Anyone with the link)."
                        :error="addForm.errors.source_url"
                        required
                    />
                </div>
            </form>

            <template #footer>
                <div class="flex items-center justify-end gap-2 w-full">
                    <Button variant="secondary" @click="addDrawerOpen = false">Batal</Button>
                    <Button
                        type="submit"
                        form="add-source-form"
                        variant="primary"
                        :loading="addForm.processing"
                        :disabled="addMode === 'file' ? uploadItems.length === 0 : !addForm.source_url.trim()"
                    >
                        Simpan Sumber
                    </Button>
                </div>
            </template>
        </Drawer>

        <!-- Drawer Detail Sumber -->
        <Drawer
            :open="detailSource !== null"
            :title="detailSource?.name ?? 'Detail Sumber'"
            description="Metadata dan seluruh kolom yang berhasil terdeteksi dari sumber ini."
            size="md"
            @close="detailSource = null"
        >
            <div v-if="detailSource" class="p-4 space-y-5">
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-sidebar)] p-3">
                        <div class="text-[11px] text-[var(--text-muted)]">Total Baris</div>
                        <div class="text-[18px] font-semibold font-sans tabular-nums text-[var(--text-primary)] mt-0.5">
                            {{ formatNumber(detailSource.row_count) }}
                        </div>
                    </div>
                    <div class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-sidebar)] p-3">
                        <div class="text-[11px] text-[var(--text-muted)]">Total Kolom</div>
                        <div class="text-[18px] font-semibold font-sans tabular-nums text-[var(--text-primary)] mt-0.5">
                            {{ detailSource.columns.length }}
                        </div>
                    </div>
                </div>

                <div class="space-y-2 text-[12.5px]">
                    <div v-if="isAdmin && detailSource.user" class="flex items-center justify-between py-1.5 border-b border-[var(--border-subtle)] gap-2">
                        <span class="text-[var(--text-muted)]">Pemilik</span>
                        <Badge variant="neutral" size="sm">{{ detailSource.user.email }}</Badge>
                    </div>
                    <div class="flex items-center justify-between py-1.5 border-b border-[var(--border-subtle)]">
                        <span class="text-[var(--text-muted)]">Tipe Sumber</span>
                        <Badge :variant="detailSource.type === 'file' ? 'success' : 'warning'" size="sm">
                            {{ detailSource.type === 'file' ? 'Berkas Lokal' : 'Tautan HTTPS' }}
                        </Badge>
                    </div>
                    <div class="flex items-center justify-between py-1.5 border-b border-[var(--border-subtle)]">
                        <span class="text-[var(--text-muted)]">Status</span>
                        <Badge variant="success" size="sm" dot>{{ detailSource.status }}</Badge>
                    </div>
                    <div class="flex items-center justify-between py-1.5 border-b border-[var(--border-subtle)]">
                        <span class="text-[var(--text-muted)]">Ditambahkan</span>
                        <span class="text-[var(--text-primary)] tabular-nums">{{ formatShortDate(detailSource.created_at) }}</span>
                    </div>
                    <div v-if="detailSource.original_name" class="py-1.5 border-b border-[var(--border-subtle)] space-y-1">
                        <div class="text-[var(--text-muted)]">Nama Berkas Asli</div>
                        <div class="font-medium text-[var(--text-primary)] break-all">{{ detailSource.original_name }}</div>
                    </div>
                    <div v-if="detailSource.source_url" class="py-1.5 border-b border-[var(--border-subtle)] space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-[var(--text-muted)]">URL Sumber</span>
                            <div class="inline-flex items-center gap-1">
                                <CopyButton :text="detailSource.source_url" size="xs" variant="ghost" />
                                <a
                                    :href="detailSource.source_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center text-[var(--link-fg)] hover:underline text-[11.5px]"
                                >
                                    <ExternalLink class="w-3.5 h-3.5" aria-hidden="true" />
                                </a>
                            </div>
                        </div>
                        <div class="text-[12px] text-[var(--text-secondary)] break-all">{{ detailSource.source_url }}</div>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h4 class="text-[12.5px] font-semibold text-[var(--text-primary)]">
                            Daftar Kolom ({{ detailSource.columns.length }})
                        </h4>
                        <CopyButton
                            v-if="detailSource.columns.length > 0"
                            :text="detailSource.columns.join(', ')"
                            label="Salin Semua"
                            size="xs"
                            variant="secondary"
                        />
                    </div>
                    <div v-if="detailSource.columns.length > 0" class="flex flex-wrap gap-1.5">
                        <Tag v-for="col in detailSource.columns" :key="col" variant="brand" size="sm">
                            {{ col }}
                        </Tag>
                    </div>
                    <p v-else class="text-[12px] text-[var(--text-muted)]">Tidak ada kolom terdeteksi.</p>
                </div>
            </div>

            <template #footer>
                <div class="flex items-center justify-between w-full gap-2">
                    <Button
                        variant="secondary"
                        @click="() => { if (detailSource) openRename(detailSource); }"
                    >
                        Ubah Nama
                    </Button>
                    <Button variant="primary" @click="router.visit('/configs')">
                        Buat Konfigurasi
                    </Button>
                </div>
            </template>
        </Drawer>

        <!-- Modal Ubah Nama -->
        <Modal
            :open="renameTarget !== null"
            title="Ubah Nama Sumber"
            description="Berikan nama yang mudah dikenali untuk dipakai saat menjalankan analisis."
            size="sm"
            @close="renameTarget = null"
        >
            <form id="rename-source-form" class="space-y-3" @submit.prevent="submitRename">
                <Input
                    id="rename-source-name"
                    v-model="renameForm.name"
                    label="Nama Sumber"
                    placeholder="Contoh: Data Pelanggan Q4 2026"
                    :error="renameForm.errors.name"
                    required
                />
            </form>
            <template #footer>
                <div class="flex items-center justify-end gap-2">
                    <Button variant="secondary" @click="renameTarget = null">Batal</Button>
                    <Button type="submit" form="rename-source-form" variant="primary" :loading="renameForm.processing">
                        Simpan
                    </Button>
                </div>
            </template>
        </Modal>

        <!-- AlertDialog Hapus -->
        <AlertDialog
            :open="deleteTarget !== null"
            title="Hapus Sumber Data?"
            :description="`Sumber &quot;${deleteTarget?.name ?? ''}&quot; akan dihapus permanen. Sumber yang masih dipakai analisis aktif tidak dapat dihapus.`"
            confirm-label="Ya, Hapus"
            variant="danger"
            :loading="isDeleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AppLayout>
</template>
