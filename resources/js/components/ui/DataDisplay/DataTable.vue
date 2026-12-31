<script setup lang="ts">
import type { AppIconName } from '@/components/iconRegistry';
import UiSkeleton from '@/components/ui/Feedback/UiSkeleton.vue';
import Checkbox from '@/components/ui/Forms/Checkbox.vue';
import { router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ArrowUpDown, ChevronLeft, ChevronRight, Search, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import UiEmptyState from './UiEmptyState.vue';

export interface DataTableColumn {
    key: string;
    label: string;
    sortable?: boolean;
    align?: 'left' | 'center' | 'right';
    width?: string;
    minWidth?: string;
    nowrap?: boolean;
}

export interface InertiaPaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface DataTablePagination {
    current_page: number;
    last_page: number;
    total: number;
    from?: number | null;
    to?: number | null;
    links?: InertiaPaginationLink[];
}

const props = withDefaults(
    defineProps<{
        columns: DataTableColumn[];
        rows: Array<Record<string, unknown>>;
        rowKey?: string;
        loading?: boolean;
        skeletonRows?: number;
        searchable?: boolean;
        search?: string;
        searchPlaceholder?: string;
        selectable?: boolean;
        selectedKeys?: Array<string | number>;
        sortBy?: string | null;
        sortDir?: 'asc' | 'desc';
        clientSide?: boolean;
        pageSize?: number;
        density?: 'compact' | 'comfortable';
        pagination?: DataTablePagination | null;
        emptyTitle?: string;
        emptyDescription?: string;
        emptySticker?: AppIconName;
        rowClass?: (row: Record<string, unknown>) => string;
    }>(),
    {
        rowKey: 'id',
        loading: false,
        skeletonRows: 5,
        searchable: true,
        search: '',
        searchPlaceholder: 'Cari data...',
        selectable: false,
        selectedKeys: () => [],
        sortBy: null,
        sortDir: 'asc',
        clientSide: false,
        pageSize: 0,
        density: 'compact',
        pagination: null,
        emptyTitle: 'Tidak ada data',
        emptyDescription: 'Ubah kata kunci pencarian atau tambahkan data baru.',
    },
);

const emit = defineEmits<{
    (e: 'update:search', value: string): void;
    (e: 'update:sortBy', key: string | null): void;
    (e: 'update:sortDir', dir: 'asc' | 'desc'): void;
    (e: 'sort', payload: { key: string; dir: 'asc' | 'desc' }): void;
    (e: 'update:selectedKeys', keys: Array<string | number>): void;
    (e: 'page-change', page: number): void;
}>();

const internalSortBy = ref<string | null>(props.sortBy);
const internalSortDir = ref<'asc' | 'desc'>(props.sortDir);
const internalPage = ref(1);

watch(
    () => props.sortBy,
    (next) => {
        internalSortBy.value = next;
    },
);

watch(
    () => props.sortDir,
    (next) => {
        internalSortDir.value = next;
    },
);

const activeSortBy = computed(() => (props.clientSide ? internalSortBy.value : props.sortBy));
const activeSortDir = computed(() => (props.clientSide ? internalSortDir.value : props.sortDir));

function getKey(row: Record<string, unknown>, idx: number): string | number {
    const raw = row[props.rowKey];
    return typeof raw === 'string' || typeof raw === 'number' ? raw : idx;
}

function compareValues(av: unknown, bv: unknown): number {
    if (av === bv) return 0;
    if (av === null || av === undefined || av === '') return 1;
    if (bv === null || bv === undefined || bv === '') return -1;

    if (typeof av === 'number' && typeof bv === 'number') {
        return av - bv;
    }

    if (typeof av === 'boolean' && typeof bv === 'boolean') {
        return Number(bv) - Number(av);
    }

    const aStr = String(av);
    const bStr = String(bv);

    if (/^\d{4}-\d{2}-\d{2}/.test(aStr) && /^\d{4}-\d{2}-\d{2}/.test(bStr)) {
        return aStr.localeCompare(bStr);
    }

    return aStr.localeCompare(bStr, 'id', { numeric: true, sensitivity: 'base' });
}

const processedRows = computed(() => {
    let list = [...props.rows];
    if (props.clientSide) {
        const q = props.search.trim().toLowerCase();
        if (q) {
            list = list.filter((row) =>
                Object.values(row).some((val) => String(val ?? '').toLowerCase().includes(q)),
            );
        }

        if (activeSortBy.value) {
            const key = activeSortBy.value;
            const factor = activeSortDir.value === 'asc' ? 1 : -1;
            list.sort((a, b) => compareValues(a[key], b[key]) * factor);
        }
    }
    return list;
});

const usesClientPagination = computed(() => props.clientSide && props.pageSize > 0 && !props.pagination);

const clientTotalPages = computed(() => {
    if (!usesClientPagination.value) return 1;
    return Math.max(1, Math.ceil(processedRows.value.length / props.pageSize));
});

watch(
    [() => props.search, () => props.rows.length, () => props.pageSize],
    () => {
        internalPage.value = 1;
    },
);

watch(clientTotalPages, (total) => {
    if (internalPage.value > total) {
        internalPage.value = total;
    }
});

const displayRows = computed(() => {
    if (!usesClientPagination.value) return processedRows.value;
    const start = (internalPage.value - 1) * props.pageSize;
    return processedRows.value.slice(start, start + props.pageSize);
});

const clientPaginationMeta = computed<DataTablePagination | null>(() => {
    if (!usesClientPagination.value) return null;
    const total = processedRows.value.length;
    const from = total === 0 ? 0 : (internalPage.value - 1) * props.pageSize + 1;
    const to = Math.min(total, internalPage.value * props.pageSize);
    return {
        current_page: internalPage.value,
        last_page: clientTotalPages.value,
        total,
        from,
        to,
    };
});

const effectivePagination = computed(() => props.pagination ?? clientPaginationMeta.value);

const clientPageNumbers = computed(() => {
    const total = clientTotalPages.value;
    const current = internalPage.value;
    const pages: number[] = [];
    const start = Math.max(1, current - 2);
    const end = Math.min(total, start + 4);
    const adjustedStart = Math.max(1, end - 4);
    for (let i = adjustedStart; i <= end; i++) {
        pages.push(i);
    }
    return pages;
});

const visibleKeys = computed(() => displayRows.value.map((row, idx) => getKey(row, idx)));
const allSelected = computed(
    () => visibleKeys.value.length > 0 && visibleKeys.value.every((k) => props.selectedKeys.includes(k)),
);
const someSelected = computed(
    () => visibleKeys.value.some((k) => props.selectedKeys.includes(k)) && !allSelected.value,
);

function toggleAll(checked: boolean) {
    if (checked) {
        const merged = Array.from(new Set([...props.selectedKeys, ...visibleKeys.value]));
        emit('update:selectedKeys', merged);
    } else {
        emit('update:selectedKeys', props.selectedKeys.filter((k) => !visibleKeys.value.includes(k)));
    }
}

function toggleRow(key: string | number, checked: boolean) {
    if (checked) {
        emit('update:selectedKeys', Array.from(new Set([...props.selectedKeys, key])));
    } else {
        emit('update:selectedKeys', props.selectedKeys.filter((k) => k !== key));
    }
}

function handleSort(col: DataTableColumn) {
    if (!col.sortable) return;
    const nextDir: 'asc' | 'desc' = activeSortBy.value === col.key && activeSortDir.value === 'asc' ? 'desc' : 'asc';
    internalSortBy.value = col.key;
    internalSortDir.value = nextDir;
    internalPage.value = 1;
    emit('update:sortBy', col.key);
    emit('update:sortDir', nextDir);
    emit('sort', { key: col.key, dir: nextDir });
}

function handlePageChange(nextPage: number) {
    if (usesClientPagination.value) {
        internalPage.value = Math.min(clientTotalPages.value, Math.max(1, nextPage));
        return;
    }
    emit('page-change', nextPage);
}

function navigateLink(url: string | null) {
    if (!url) return;
    router.visit(url, { preserveState: true, preserveScroll: true });
}

function totalColSpan(): number {
    return props.columns.length + (props.selectable ? 1 : 0);
}

function columnStyle(col: DataTableColumn): Record<string, string> | undefined {
    const style: Record<string, string> = {};
    if (col.width) style.width = col.width;
    if (col.minWidth) style.minWidth = col.minWidth;
    return Object.keys(style).length > 0 ? style : undefined;
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-canvas)] overflow-hidden">
        <!-- Toolbar pencarian & aksi massal -->
        <div
            v-if="searchable || (selectable && selectedKeys.length > 0) || $slots.toolbar"
            class="flex flex-wrap items-center justify-between gap-2 px-3 py-2.5 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]"
        >
            <div class="flex flex-wrap items-center gap-2">
                <div v-if="searchable" class="relative flex items-center">
                    <Search class="w-3.5 h-3.5 text-[var(--text-muted)] absolute left-2.5 pointer-events-none" aria-hidden="true" />
                    <input
                        :value="search"
                        type="text"
                        :placeholder="searchPlaceholder"
                        class="h-8 w-56 sm:w-64 rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-surface)] pl-8 pr-7 text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:border-[var(--brand-accent)] focus:ring-2 focus:ring-[var(--brand-accent)]/20"
                        @input="emit('update:search', ($event.target as HTMLInputElement).value)"
                    />
                    <button
                        v-if="search"
                        type="button"
                        aria-label="Hapus pencarian"
                        class="absolute right-2 text-[var(--text-muted)] hover:text-[var(--text-primary)]"
                        @click="emit('update:search', '')"
                    >
                        <X class="w-3.5 h-3.5" aria-hidden="true" />
                    </button>
                </div>

                <div v-if="selectable && selectedKeys.length > 0" class="inline-flex items-center gap-2 text-[12px]">
                    <span class="font-semibold text-[var(--link-fg)] tabular-nums">{{ selectedKeys.length }} dipilih</span>
                    <slot name="bulk-actions" :selected-keys="selectedKeys" :clear="() => emit('update:selectedKeys', [])" />
                </div>
            </div>

            <div v-if="$slots.toolbar" class="flex items-center gap-2">
                <slot name="toolbar" />
            </div>
        </div>

        <!-- Tabel -->
        <div class="attio-table-scroll w-full overflow-x-auto overscroll-x-contain">
            <table class="attio-grid min-w-full" :class="density === 'comfortable' ? 'density-comfortable' : ''">
                <thead>
                    <tr>
                        <th v-if="selectable" class="w-10 text-center">
                            <Checkbox
                                :model-value="allSelected"
                                :indeterminate="someSelected"
                                aria-label="Pilih semua baris"
                                @update:model-value="toggleAll"
                            />
                        </th>
                        <th
                            v-for="col in columns"
                            :key="col.key"
                            :style="columnStyle(col)"
                            :class="[
                                col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left',
                                'whitespace-nowrap',
                                col.key === 'actions' ? 'w-[1%]' : '',
                            ]"
                        >
                            <button
                                v-if="col.sortable"
                                type="button"
                                class="inline-flex items-center gap-1 hover:text-[var(--text-primary)] transition font-medium"
                                :class="col.align === 'right' ? 'flex-row-reverse ml-auto' : ''"
                                @click="handleSort(col)"
                            >
                                <span>{{ col.label }}</span>
                                <ArrowUp v-if="activeSortBy === col.key && activeSortDir === 'asc'" class="w-3 h-3 text-[var(--link-fg)]" aria-hidden="true" />
                                <ArrowDown v-else-if="activeSortBy === col.key && activeSortDir === 'desc'" class="w-3 h-3 text-[var(--link-fg)]" aria-hidden="true" />
                                <ArrowUpDown v-else class="w-3 h-3 opacity-45" aria-hidden="true" />
                            </button>
                            <span v-else>{{ col.label }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Loading skeleton -->
                    <template v-if="loading">
                        <tr v-for="n in skeletonRows" :key="`sk-${n}`">
                            <td v-for="c in totalColSpan()" :key="`sk-${n}-${c}`">
                                <UiSkeleton variant="text" :lines="1" />
                            </td>
                        </tr>
                    </template>

                    <!-- Empty state -->
                    <tr v-else-if="displayRows.length === 0">
                        <td :colspan="totalColSpan()">
                            <UiEmptyState :title="emptyTitle" :description="emptyDescription" :sticker="emptySticker">
                                <template v-if="$slots.empty" #action>
                                    <slot name="empty" />
                                </template>
                            </UiEmptyState>
                        </td>
                    </tr>

                    <!-- Baris data -->
                    <tr
                        v-for="(row, idx) in displayRows"
                        v-else
                        :key="getKey(row, idx)"
                        :class="[
                            selectedKeys.includes(getKey(row, idx)) ? 'bg-[var(--brand-accent-soft)]/50' : '',
                            rowClass ? rowClass(row) : '',
                        ]"
                    >
                        <td v-if="selectable" class="w-10 text-center">
                            <Checkbox
                                :model-value="selectedKeys.includes(getKey(row, idx))"
                                :aria-label="`Pilih baris ${idx + 1}`"
                                @update:model-value="(checked) => toggleRow(getKey(row, idx), checked)"
                            />
                        </td>
                        <td
                            v-for="col in columns"
                            :key="col.key"
                            :style="columnStyle(col)"
                            :class="[
                                col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left',
                                col.nowrap || col.key === 'actions' ? 'whitespace-nowrap' : '',
                                col.key === 'actions' ? 'w-[1%]' : '',
                            ]"
                        >
                            <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">
                                {{ row[col.key] ?? '-' }}
                            </slot>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Footer / Pagination (mendukung Inertia links maupun client-side pageSize) -->
        <footer
            v-if="effectivePagination || $slots.footer"
            class="min-h-[38px] flex flex-wrap items-center justify-between gap-2 px-3 py-1.5 border-t border-[var(--border-strong)] bg-[var(--bg-sidebar)] text-[12px]"
        >
            <div class="text-[var(--text-secondary)] tabular-nums">
                <slot name="footer">
                    <template v-if="effectivePagination">
                        Menampilkan {{ effectivePagination.from ?? 0 }}–{{ effectivePagination.to ?? displayRows.length }} dari {{ effectivePagination.total }} data
                    </template>
                </slot>
            </div>

            <div v-if="effectivePagination" class="flex items-center gap-1">
                <template v-if="effectivePagination.links && effectivePagination.links.length > 0">
                    <button
                        v-for="(link, idx) in effectivePagination.links"
                        :key="idx"
                        type="button"
                        :disabled="!link.url"
                        class="h-7 min-w-[28px] px-2 rounded-[var(--radius-xs)] border text-[11.5px] transition disabled:opacity-40 disabled:cursor-not-allowed"
                        :class="link.active
                            ? 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)] font-semibold'
                            : 'border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]'"
                        @click="navigateLink(link.url)"
                    >
                        <span v-html="link.label" />
                    </button>
                </template>
                <template v-else-if="effectivePagination.last_page > 1">
                    <button
                        type="button"
                        :disabled="effectivePagination.current_page <= 1"
                        aria-label="Halaman sebelumnya"
                        class="h-7 w-7 rounded-[var(--radius-xs)] border border-[var(--border-default)] bg-[var(--bg-surface)] grid place-items-center disabled:opacity-40 disabled:cursor-not-allowed hover:bg-[var(--bg-hover)]"
                        @click="handlePageChange(effectivePagination.current_page - 1)"
                    >
                        <ChevronLeft class="w-3.5 h-3.5" aria-hidden="true" />
                    </button>
                    <button
                        v-for="num in clientPageNumbers"
                        :key="num"
                        type="button"
                        class="h-7 min-w-[28px] px-2 rounded-[var(--radius-xs)] border text-[11.5px] font-sans tabular-nums transition"
                        :class="num === effectivePagination.current_page
                            ? 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)] font-semibold'
                            : 'border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]'"
                        @click="handlePageChange(num)"
                    >
                        {{ num }}
                    </button>
                    <button
                        type="button"
                        :disabled="effectivePagination.current_page >= effectivePagination.last_page"
                        aria-label="Halaman berikutnya"
                        class="h-7 w-7 rounded-[var(--radius-xs)] border border-[var(--border-default)] bg-[var(--bg-surface)] grid place-items-center disabled:opacity-40 disabled:cursor-not-allowed hover:bg-[var(--bg-hover)]"
                        @click="handlePageChange(effectivePagination.current_page + 1)"
                    >
                        <ChevronRight class="w-3.5 h-3.5" aria-hidden="true" />
                    </button>
                </template>
            </div>
        </footer>
    </div>
</template>
