<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    DataTable,
    Drawer,
    Input,
    StatCard,
    Switch,
    Tag,
    UiSelect,
    type DataTableColumn,
    type UiSelectOption,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ConfigItem, Paginated, SharedData, SourceOption } from '@/types';
import { formatNumber, formatShortDate } from '@/utils/format';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Search, SlidersHorizontal, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    configs: Paginated<ConfigItem>;
    sources: SourceOption[];
    filters: {
        search: string;
    };
    summaryStats: {
        total: number;
        normalize_case_count: number;
        normalize_trim_count: number;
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
            '/configs',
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

// Drawer Create / Edit
const drawerOpen = ref(false);
const editingConfig = ref<ConfigItem | null>(null);
const selectedSourceRef = ref('');

const form = useForm({
    name: '',
    key_columns_input: '',
    normalize_case: true,
    normalize_trim: true,
});

const sourceOptions = computed<UiSelectOption[]>(() =>
    props.sources.map((s) => ({
        value: String(s.id),
        label: s.name,
        description: isAdmin.value && s.user
            ? `${s.columns?.length ?? 0} kolom · ${s.user.email}`
            : `${s.columns?.length ?? 0} kolom`,
    })),
);

const referenceColumns = computed<string[]>(() => {
    const src = props.sources.find((s) => String(s.id) === selectedSourceRef.value);
    return src?.columns ?? [];
});

const activeKeyColumns = computed<string[]>(() =>
    form.key_columns_input
        .split(',')
        .map((c) => c.trim())
        .filter(Boolean),
);

function isColumnSelected(col: string): boolean {
    return activeKeyColumns.value.includes(col);
}

function toggleColumn(col: string) {
    const list = [...activeKeyColumns.value];
    const idx = list.indexOf(col);
    if (idx >= 0) {
        list.splice(idx, 1);
    } else {
        list.push(col);
    }
    form.key_columns_input = list.join(', ');
}

function openCreate() {
    editingConfig.value = null;
    form.clearErrors();
    form.name = '';
    form.key_columns_input = '';
    form.normalize_case = true;
    form.normalize_trim = true;
    selectedSourceRef.value = props.sources[0] ? String(props.sources[0].id) : '';
    drawerOpen.value = true;
}

function openEdit(cfg: ConfigItem) {
    editingConfig.value = cfg;
    form.clearErrors();
    form.name = cfg.name;
    form.key_columns_input = cfg.key_columns.join(', ');
    form.normalize_case = cfg.normalize_case;
    form.normalize_trim = cfg.normalize_trim;
    selectedSourceRef.value = props.sources[0] ? String(props.sources[0].id) : '';
    drawerOpen.value = true;
}

function submit() {
    if (editingConfig.value) {
        form.patch(`/configs/${editingConfig.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                drawerOpen.value = false;
                editingConfig.value = null;
            },
        });
    } else {
        form.post('/configs', {
            preserveScroll: true,
            onSuccess: () => {
                drawerOpen.value = false;
            },
        });
    }
}

// AlertDialog Hapus
const deleteTarget = ref<ConfigItem | null>(null);
const isDeleting = ref(false);

function confirmDelete() {
    if (!deleteTarget.value) return;
    isDeleting.value = true;
    router.delete(`/configs/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deleteTarget.value = null;
        },
    });
}

const columns = computed<DataTableColumn[]>(() => {
    const cols: DataTableColumn[] = [
        { key: 'name', label: 'Nama Konfigurasi', minWidth: '180px' },
    ];
    if (isAdmin.value) {
        cols.push({ key: 'owner', label: 'Pemilik', nowrap: true });
    }
    cols.push(
        { key: 'key_columns', label: 'Kolom Kunci', minWidth: '200px' },
        { key: 'normalization', label: 'Aturan Normalisasi', nowrap: true },
        { key: 'created_at', label: 'Dibuat', nowrap: true },
        { key: 'actions', label: 'Aksi', align: 'right', nowrap: true },
    );
    return cols;
});

const rows = computed(() => props.configs.data as unknown as Record<string, unknown>[]);
const asConfig = (row: Record<string, unknown>) => row as unknown as ConfigItem;
</script>

<template>
    <Head title="Configs" />

    <AppLayout
        title="Configs"
        icon="settings"
        :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: 'Configs' }]"
    >
        <!-- Top Context Strip -->
        <div class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] px-4 md:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative w-full sm:w-72">
                    <Search class="w-3.5 h-3.5 text-[var(--text-muted)] absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                    <input
                        :value="search"
                        type="search"
                        placeholder="Cari konfigurasi..."
                        aria-label="Cari konfigurasi"
                        class="w-full h-[var(--control-sm)] pl-8 pr-3 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:ring-2 focus:ring-[var(--brand-accent)]"
                        @input="onSearchInput(($event.target as HTMLInputElement).value)"
                    />
                </div>
                <Badge variant="neutral" size="sm" class="tabular-nums">
                    {{ formatNumber(summaryStats.total) }} konfigurasi
                </Badge>
            </div>

            <Button variant="primary" size="sm" @click="openCreate">
                <template #icon-left>
                    <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                </template>
                Buat Konfigurasi
            </Button>
        </div>

        <div class="max-w-[1440px] mx-auto px-4 md:px-6 py-5 space-y-5">
            <div>
                <h1 class="text-[16px] font-semibold text-[var(--text-primary)]">Konfigurasi Deteksi</h1>
                <p class="text-[12px] text-[var(--text-secondary)]">
                    Tentukan kolom kunci dan aturan normalisasi teks (huruf kecil &amp; hapus spasi) untuk digunakan ulang pada berbagai analisis.
                </p>
            </div>

            <!-- 3 KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <StatCard
                    title="Total Konfigurasi"
                    :value="formatNumber(summaryStats.total)"
                    :numeric-value="summaryStats.total"
                    subtitle="Preset kolom kunci siap pakai"
                    tone="brand"
                    sticker="settings"
                />
                <StatCard
                    title="Normalisasi Huruf (Case)"
                    :value="formatNumber(summaryStats.normalize_case_count)"
                    :numeric-value="summaryStats.normalize_case_count"
                    subtitle="Mengabaikan huruf besar/kecil"
                    tone="success"
                    sticker="checklist"
                />
                <StatCard
                    title="Normalisasi Spasi (Trim)"
                    :value="formatNumber(summaryStats.normalize_trim_count)"
                    :numeric-value="summaryStats.normalize_trim_count"
                    subtitle="Menghapus spasi berlebih di tepi"
                    tone="warning"
                    sticker="scan"
                />
            </div>

            <!-- Tabel Konfigurasi -->
            <section
                class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden bg-[var(--bg-canvas)] transition-opacity duration-150"
                :class="isFiltering ? 'opacity-65 pointer-events-none' : ''"
            >
                <DataTable
                    :columns="columns"
                    :rows="rows"
                    row-key="id"
                    :searchable="false"
                    :pagination="configs"
                    empty-title="Belum ada konfigurasi"
                    empty-description="Buat preset kolom kunci (misal: email, nomor_telepon) agar deteksi duplikasi dapat dijalankan cepat."
                    empty-sticker="settings"
                    class="!border-0 !rounded-none"
                >
                    <template #empty>
                        <Button variant="primary" size="sm" @click="openCreate">
                            <template #icon-left>
                                <SlidersHorizontal class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            Buat Konfigurasi Pertama
                        </Button>
                    </template>

                    <template #cell-name="{ row }">
                        <span class="font-medium text-[var(--text-primary)]">{{ asConfig(row).name }}</span>
                    </template>

                    <template #cell-owner="{ row }">
                        <Badge v-if="asConfig(row).user" variant="neutral" size="sm">
                            {{ asConfig(row).user!.email }}
                        </Badge>
                        <span v-else class="text-[var(--text-muted)]">-</span>
                    </template>

                    <template #cell-key_columns="{ row }">
                        <div class="flex flex-wrap gap-1 max-w-[320px]">
                            <Tag v-for="col in asConfig(row).key_columns" :key="col" variant="brand" size="sm">
                                {{ col }}
                            </Tag>
                        </div>
                    </template>

                    <template #cell-normalization="{ row }">
                        <div class="inline-flex flex-nowrap items-center gap-1.5 whitespace-nowrap">
                            <Badge :variant="asConfig(row).normalize_case ? 'success' : 'neutral'" size="sm">
                                {{ asConfig(row).normalize_case ? 'Abaikan huruf besar/kecil' : 'Bedakan huruf besar/kecil' }}
                            </Badge>
                            <Badge :variant="asConfig(row).normalize_trim ? 'success' : 'neutral'" size="sm">
                                {{ asConfig(row).normalize_trim ? 'Hapus spasi berlebih' : 'Biarkan spasi' }}
                            </Badge>
                        </div>
                    </template>

                    <template #cell-created_at="{ row }">
                        <span class="text-[var(--text-secondary)] whitespace-nowrap tabular-nums">
                            {{ formatShortDate(asConfig(row).created_at) }}
                        </span>
                    </template>

                    <template #cell-actions="{ row }">
                        <div class="inline-flex items-center justify-end gap-1.5 flex-nowrap whitespace-nowrap">
                            <Button size="xs" variant="ghost" @click="openEdit(asConfig(row))">
                                <template #icon-left><Pencil class="w-3.5 h-3.5" aria-hidden="true" /></template>
                                Ubah
                            </Button>
                            <Button size="xs" variant="ghost" class="text-rose-600 hover:bg-rose-500/10" aria-label="Hapus konfigurasi" @click="deleteTarget = asConfig(row)">
                                <template #icon-left><Trash2 class="w-3.5 h-3.5" aria-hidden="true" /></template>
                            </Button>
                        </div>
                    </template>
                </DataTable>
            </section>
        </div>

        <!-- Drawer Create / Edit Konfigurasi -->
        <Drawer
            :open="drawerOpen"
            :title="editingConfig ? 'Ubah Konfigurasi' : 'Buat Konfigurasi Baru'"
            description="Pilih kolom kunci dari referensi sumber data atau ketik manual dipisahkan koma."
            size="md"
            @close="drawerOpen = false"
        >
            <form id="config-form" class="p-4 space-y-4" @submit.prevent="submit">
                <Input
                    id="cfg-name"
                    v-model="form.name"
                    label="Nama Konfigurasi"
                    placeholder="Contoh: Deteksi Email & Telepon"
                    :error="form.errors.name"
                    required
                />

                <div v-if="sources.length > 0" class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-sidebar)] p-3 space-y-2.5">
                    <UiSelect
                        id="cfg-source-ref"
                        v-model="selectedSourceRef"
                        label="Bantu Pilih dari Kolom Sumber"
                        :options="sourceOptions"
                        placeholder="Pilih sumber referensi..."
                        searchable
                        size="sm"
                    />
                    <div v-if="referenceColumns.length > 0" class="space-y-1.5">
                        <div class="text-[11px] text-[var(--text-muted)]">Klik nama kolom untuk menambah/menghapus dari kolom kunci:</div>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="col in referenceColumns"
                                :key="col"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-[var(--radius-sm)] border px-2 py-0.5 text-[11.5px] font-medium transition"
                                :class="isColumnSelected(col)
                                    ? 'border-[var(--btn-primary-bg)] bg-[var(--btn-primary-bg)] text-white'
                                    : 'border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]'"
                                @click="toggleColumn(col)"
                            >
                                {{ col }}
                            </button>
                        </div>
                    </div>
                </div>

                <Input
                    id="cfg-key-columns"
                    v-model="form.key_columns_input"
                    label="Kolom Kunci"
                    placeholder="email, no_hp"
                    hint="Pisahkan dengan koma jika menggunakan lebih dari satu kolom kunci."
                    :error="form.errors.key_columns_input"
                    required
                />

                <div class="space-y-3 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-3.5">
                    <div class="text-[12px] font-semibold text-[var(--text-primary)]">Aturan Normalisasi</div>
                    <Switch
                        id="cfg-norm-case"
                        v-model="form.normalize_case"
                        label="Abaikan huruf besar dan kecil"
                        description="Contoh: 'Budi@Mail.com' dianggap sama dengan 'budi@mail.com'."
                    />
                    <Switch
                        id="cfg-norm-trim"
                        v-model="form.normalize_trim"
                        label="Hapus spasi di awal dan akhir"
                        description="Contoh: '  0812345  ' dianggap sama dengan '0812345'."
                    />
                </div>
            </form>

            <template #footer>
                <div class="flex items-center justify-end gap-2 w-full">
                    <Button variant="secondary" @click="drawerOpen = false">Batal</Button>
                    <Button type="submit" form="config-form" variant="primary" :loading="form.processing">
                        {{ editingConfig ? 'Simpan Perubahan' : 'Buat Konfigurasi' }}
                    </Button>
                </div>
            </template>
        </Drawer>

        <!-- AlertDialog Hapus -->
        <AlertDialog
            :open="deleteTarget !== null"
            title="Hapus Konfigurasi?"
            :description="`Konfigurasi &quot;${deleteTarget?.name ?? ''}&quot; akan dihapus permanen.`"
            confirm-label="Ya, Hapus"
            variant="danger"
            :loading="isDeleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AppLayout>
</template>
