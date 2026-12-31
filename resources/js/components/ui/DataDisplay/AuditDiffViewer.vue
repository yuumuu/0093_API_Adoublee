<script setup lang="ts">
import { Columns2, Minus, Plus, Rows2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

export interface AuditDiffEntry {
    field: string;
    label?: string;
    before: unknown;
    after: unknown;
}

type DiffKind = 'changed' | 'added' | 'removed' | 'unchanged';

interface NormalizedDiffRow {
    field: string;
    label: string;
    before: unknown;
    after: unknown;
    kind: DiffKind;
}

const props = withDefaults(
    defineProps<{
        before?: Record<string, unknown> | null;
        after?: Record<string, unknown> | null;
        entries?: AuditDiffEntry[];
        fieldLabels?: Record<string, string>;
        valueFormatter?: (field: string, value: unknown) => string;
        layout?: 'split' | 'stacked';
        allowLayoutToggle?: boolean;
        onlyChanged?: boolean;
        title?: string;
    }>(),
    {
        before: null,
        after: null,
        fieldLabels: () => ({}),
        valueFormatter: undefined,
        layout: 'split',
        allowLayoutToggle: true,
        onlyChanged: true,
    },
);

const activeLayout = ref<'split' | 'stacked'>(props.layout);
const showOnlyChanged = ref(props.onlyChanged);

watch(
    () => props.layout,
    (next) => {
        activeLayout.value = next;
    },
);

watch(
    () => props.onlyChanged,
    (next) => {
        showOnlyChanged.value = next;
    },
);

function isEqual(a: unknown, b: unknown): boolean {
    if (a === b) return true;
    try {
        return JSON.stringify(a) === JSON.stringify(b);
    } catch {
        return false;
    }
}

function classify(before: unknown, after: unknown): DiffKind {
    if (isEqual(before, after)) return 'unchanged';
    if (before === undefined || before === null || before === '') return 'added';
    if (after === undefined || after === null || after === '') return 'removed';
    return 'changed';
}

function formatValue(field: string, val: unknown): string {
    if (props.valueFormatter) {
        return props.valueFormatter(field, val);
    }
    if (val === null || val === undefined || val === '') return '-';
    if (typeof val === 'boolean') return val ? 'Ya' : 'Tidak';
    if (typeof val === 'object') {
        try {
            return JSON.stringify(val, null, 2);
        } catch {
            return String(val);
        }
    }
    return String(val);
}

const hasAnyBefore = computed(() => {
    if (props.entries) {
        return props.entries.some((e) => e.before !== undefined && e.before !== null && e.before !== '');
    }
    return Boolean(props.before && Object.keys(props.before).length > 0);
});

const allRows = computed<NormalizedDiffRow[]>(() => {
    if (props.entries) {
        return props.entries.map((entry) => ({
            field: entry.field,
            label: entry.label ?? props.fieldLabels[entry.field] ?? entry.field,
            before: entry.before,
            after: entry.after,
            kind: classify(entry.before, entry.after),
        }));
    }

    const beforeObj = props.before ?? {};
    const afterObj = props.after ?? {};
    const keys = Array.from(new Set([...Object.keys(beforeObj), ...Object.keys(afterObj)]));

    return keys.map((field) => ({
        field,
        label: props.fieldLabels[field] ?? field,
        before: beforeObj[field],
        after: afterObj[field],
        kind: classify(beforeObj[field], afterObj[field]),
    }));
});

const changedCount = computed(() => allRows.value.filter((r) => r.kind !== 'unchanged').length);

const unchangedCount = computed(() => allRows.value.length - changedCount.value);

const visibleRows = computed(() =>
    showOnlyChanged.value ? allRows.value.filter((r) => r.kind !== 'unchanged') : allRows.value,
);

function kindMeta(kind: DiffKind): { label: string; dot: string; text: string } {
    return {
        changed: { label: 'Diubah', dot: 'bg-amber-500', text: 'text-[var(--warn-fg)]' },
        added: { label: 'Ditambah', dot: 'bg-emerald-500', text: 'text-[var(--in-fg)]' },
        removed: { label: 'Dihapus', dot: 'bg-rose-500', text: 'text-[var(--out-fg)]' },
        unchanged: { label: 'Tetap', dot: 'bg-[var(--border-strong)]', text: 'text-[var(--text-muted)]' },
    }[kind];
}
</script>

<template>
    <div class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
        <!-- Header Toolbar -->
        <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
            <div class="flex items-center gap-2 min-w-0 text-[12px]">
                <h3 v-if="title" class="text-[12.5px] font-semibold text-[var(--text-primary)] truncate">
                    {{ title }}
                </h3>
                <span class="inline-flex items-center gap-1.5 font-sans tabular-nums text-[var(--text-secondary)]">
                    <span
                        class="w-1.5 h-1.5 rounded-full shrink-0"
                        :class="changedCount > 0 ? 'bg-amber-500' : 'bg-[var(--border-strong)]'"
                        aria-hidden="true"
                    />
                    <span>{{ changedCount }} perubahan</span>
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    v-if="unchangedCount > 0"
                    type="button"
                    class="px-2.5 py-1 rounded-[var(--radius-xs)] border border-[var(--border-default)] bg-[var(--bg-surface)] text-[11.5px] font-medium text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                    @click="showOnlyChanged = !showOnlyChanged"
                >
                    {{ showOnlyChanged ? 'Lihat Semua Data' : 'Hanya yang Berubah' }}
                </button>

                <div
                    v-if="allowLayoutToggle && hasAnyBefore"
                    class="inline-flex items-center rounded-[var(--radius-xs)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-0.5"
                >
                    <button
                        type="button"
                        aria-label="Tampilan bersebelahan"
                        :aria-pressed="activeLayout === 'split'"
                        class="px-2 py-0.5 rounded-[3px] inline-flex items-center gap-1 text-[11.5px] font-medium transition"
                        :class="
                            activeLayout === 'split'
                                ? 'bg-[var(--brand-accent-soft)] text-[var(--link-fg)]'
                                : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                        "
                        @click="activeLayout = 'split'"
                    >
                        <Columns2 class="w-3.5 h-3.5" aria-hidden="true" />
                        <span>Berdampingan</span>
                    </button>
                    <button
                        type="button"
                        aria-label="Tampilan bertumpuk"
                        :aria-pressed="activeLayout === 'stacked'"
                        class="px-2 py-0.5 rounded-[3px] inline-flex items-center gap-1 text-[11.5px] font-medium transition"
                        :class="
                            activeLayout === 'stacked'
                                ? 'bg-[var(--brand-accent-soft)] text-[var(--link-fg)]'
                                : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                        "
                        @click="activeLayout = 'stacked'"
                    >
                        <Rows2 class="w-3.5 h-3.5" aria-hidden="true" />
                        <span>Bertumpuk</span>
                    </button>
                </div>
            </div>
        </div>

        <div v-if="visibleRows.length === 0" class="px-4 py-5 text-center text-[12.5px] text-[var(--text-muted)]">
            Tidak ada perbedaan data untuk ditampilkan.
        </div>

        <!-- Mode Data Baru (2 kolom ringkas, tanpa kolom Nilai Lama kosong) -->
        <div v-else-if="!hasAnyBefore" class="overflow-x-auto" data-diff-layout="split">
            <table class="w-full table-fixed min-w-[380px] border-collapse text-[12.5px]">
                <thead>
                    <tr class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] text-[11.5px] font-medium text-[var(--text-secondary)]">
                        <th class="px-3.5 py-2 text-left w-[200px]">Data</th>
                        <th class="px-3.5 py-2 text-left border-l border-[var(--border-subtle)]">Nilai Tercatat</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in visibleRows"
                        :key="row.field"
                        class="border-b border-[var(--border-subtle)] last:border-b-0 hover:bg-[var(--bg-hover)] align-top transition-colors"
                    >
                        <td class="px-3.5 py-2.5 text-[var(--text-secondary)] font-medium break-words">
                            {{ row.label }}
                        </td>
                        <td class="px-3.5 py-2.5 border-l border-[var(--border-subtle)] text-[var(--text-primary)] font-sans tabular-nums whitespace-pre-wrap break-words">
                            {{ formatValue(row.field, row.after) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Split View -->
        <div v-else-if="activeLayout === 'split'" class="overflow-x-auto" data-diff-layout="split">
            <table class="w-full table-fixed min-w-[540px] border-collapse text-[12.5px]">
                <thead>
                    <tr class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] text-[11.5px] font-medium text-[var(--text-secondary)]">
                        <th class="px-3.5 py-2 text-left w-[200px]">Data</th>
                        <th class="px-3.5 py-2 text-left border-l border-[var(--border-subtle)]">Nilai Lama</th>
                        <th class="px-3.5 py-2 text-left border-l border-[var(--border-subtle)]">Nilai Baru</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in visibleRows"
                        :key="row.field"
                        class="border-b border-[var(--border-subtle)] last:border-b-0 hover:bg-[var(--bg-hover)] align-top transition-colors"
                    >
                        <td class="px-3.5 py-2.5 font-medium text-[var(--text-primary)] break-words">
                            <div>{{ row.label }}</div>
                            <div class="mt-0.5 inline-flex items-center gap-1.5 text-[11px] font-normal" :class="kindMeta(row.kind).text">
                                <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="kindMeta(row.kind).dot" aria-hidden="true" />
                                <span>{{ kindMeta(row.kind).label }}</span>
                            </div>
                        </td>

                        <td
                            class="px-3.5 py-2.5 border-l border-[var(--border-subtle)] font-sans tabular-nums whitespace-pre-wrap break-words"
                            :class="
                                row.kind === 'changed' || row.kind === 'removed'
                                    ? 'bg-[var(--danger-bg)]/60 text-[var(--danger-fg)] line-through decoration-current/60'
                                    : 'text-[var(--text-secondary)]'
                            "
                        >
                            {{ formatValue(row.field, row.before) }}
                        </td>

                        <td
                            class="px-3.5 py-2.5 border-l border-[var(--border-subtle)] font-sans tabular-nums whitespace-pre-wrap break-words"
                            :class="
                                row.kind === 'changed' || row.kind === 'added'
                                    ? 'bg-[var(--success-bg)]/60 text-[var(--success-fg)] font-medium'
                                    : 'text-[var(--text-secondary)]'
                            "
                        >
                            {{ formatValue(row.field, row.after) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Stacked View -->
        <div v-else class="divide-y divide-[var(--border-subtle)]" data-diff-layout="stacked">
            <div v-for="row in visibleRows" :key="row.field" class="px-3.5 py-3 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[12.5px] font-medium text-[var(--text-primary)]">{{ row.label }}</span>
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium" :class="kindMeta(row.kind).text">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="kindMeta(row.kind).dot" aria-hidden="true" />
                        <span>{{ kindMeta(row.kind).label }}</span>
                    </span>
                </div>

                <div class="space-y-1.5 text-[12.5px] font-sans tabular-nums">
                    <div
                        class="flex items-start gap-2 rounded-[var(--radius-sm)] border px-3 py-1.5"
                        :class="
                            row.kind === 'changed' || row.kind === 'removed'
                                ? 'border-[var(--danger-border)] bg-[var(--danger-bg)]/60 text-[var(--danger-fg)]'
                                : 'border-[var(--border-subtle)] bg-[var(--bg-subtle)] text-[var(--text-secondary)]'
                        "
                    >
                        <Minus class="w-3.5 h-3.5 mt-0.5 shrink-0" aria-hidden="true" />
                        <span :class="row.kind === 'changed' || row.kind === 'removed' ? 'line-through decoration-current/60' : ''">
                            {{ formatValue(row.field, row.before) }}
                        </span>
                    </div>

                    <div
                        class="flex items-start gap-2 rounded-[var(--radius-sm)] border px-3 py-1.5"
                        :class="
                            row.kind === 'changed' || row.kind === 'added'
                                ? 'border-[var(--success-border)] bg-[var(--success-bg)]/60 text-[var(--success-fg)] font-medium'
                                : 'border-[var(--border-subtle)] bg-[var(--bg-subtle)] text-[var(--text-secondary)]'
                        "
                    >
                        <Plus class="w-3.5 h-3.5 mt-0.5 shrink-0" aria-hidden="true" />
                        <span>{{ formatValue(row.field, row.after) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
