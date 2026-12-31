<script setup lang="ts">
import type { AppIconName } from '@/components/iconRegistry';
import UiSkeleton from '@/components/ui/Feedback/UiSkeleton.vue';
import { ChevronRight } from 'lucide-vue-next';
import { computed, ref, useSlots } from 'vue';
import UiEmptyState from './UiEmptyState.vue';

export interface ExpandableColumn {
    key: string;
    label: string;
    align?: 'left' | 'center' | 'right';
    width?: string;
}

const props = withDefaults(
    defineProps<{
        columns: ExpandableColumn[];
        rows: Array<Record<string, unknown>>;
        rowKey?: string;
        expandedKeys?: Array<string | number>;
        accordion?: boolean;
        stickyActions?: boolean;
        actionsLabel?: string;
        loading?: boolean;
        emptyTitle?: string;
        emptyDescription?: string;
        emptySticker?: AppIconName;
        density?: 'compact' | 'comfortable';
    }>(),
    {
        rowKey: 'id',
        accordion: false,
        stickyActions: true,
        actionsLabel: 'Aksi',
        loading: false,
        emptyTitle: 'Belum ada data',
        emptyDescription: 'Tidak ada baris yang dapat ditampilkan saat ini.',
        density: 'compact',
    },
);

const emit = defineEmits<{
    (e: 'update:expandedKeys', keys: Array<string | number>): void;
    (e: 'toggle', payload: { row: Record<string, unknown>; key: string | number; expanded: boolean }): void;
}>();

const slots: Record<string, unknown> = useSlots();
const hasActionsColumn = computed<boolean>(() => Boolean(slots.actions));
const totalColspan = computed<number>(() => props.columns.length + 1 + (hasActionsColumn.value ? 1 : 0));

const internalExpanded = ref<Set<string | number>>(new Set());

const expandedSet = computed(() =>
    props.expandedKeys !== undefined ? new Set(props.expandedKeys) : internalExpanded.value,
);

function getRowId(row: Record<string, unknown>, fallback: number): string | number {
    const val = row[props.rowKey];
    if (typeof val === 'string' || typeof val === 'number') return val;
    return fallback;
}

function isExpanded(key: string | number): boolean {
    return expandedSet.value.has(key);
}

function toggleRow(row: Record<string, unknown>, index: number) {
    const key = getRowId(row, index);
    const currentlyExpanded = expandedSet.value.has(key);
    const next = props.accordion ? new Set<string | number>() : new Set(expandedSet.value);

    if (currentlyExpanded) {
        next.delete(key);
    } else {
        next.add(key);
    }

    if (props.expandedKeys === undefined) {
        internalExpanded.value = next;
    }

    emit('update:expandedKeys', Array.from(next));
    emit('toggle', { row, key, expanded: !currentlyExpanded });
}

function alignClass(align?: ExpandableColumn['align']): string {
    return {
        left: 'text-left',
        center: 'text-center',
        right: 'text-right',
    }[align ?? 'left'];
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-canvas)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-[13px]">
                <thead>
                    <tr class="border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] text-[12px] font-medium text-[var(--text-secondary)]">
                        <th class="w-10 px-2 py-2.5 text-center" aria-label="Buka detail" />
                        <th
                            v-for="col in columns"
                            :key="col.key"
                            class="px-3 py-2.5 whitespace-nowrap"
                            :class="alignClass(col.align)"
                            :style="col.width ? { minWidth: col.width } : undefined"
                        >
                            {{ col.label }}
                        </th>
                        <th
                            v-if="hasActionsColumn"
                            class="px-3 py-2.5 text-right whitespace-nowrap border-l border-[var(--border-default)] bg-[var(--bg-sidebar)]"
                            :class="
                                stickyActions
                                    ? 'sticky right-0 z-20 shadow-[-6px_0_10px_-6px_rgba(0,0,0,0.12)]'
                                    : ''
                            "
                        >
                            {{ actionsLabel }}
                        </th>
                    </tr>
                </thead>

                <tbody v-if="loading">
                    <tr v-for="i in 4" :key="i" class="border-b border-[var(--border-subtle)] last:border-b-0">
                        <td :colspan="totalColspan" class="px-4 py-3">
                            <UiSkeleton variant="text" :lines="1" />
                        </td>
                    </tr>
                </tbody>

                <tbody v-else-if="rows.length === 0">
                    <tr>
                        <td :colspan="totalColspan" class="p-6">
                            <UiEmptyState :title="emptyTitle" :description="emptyDescription" :sticker="emptySticker" />
                        </td>
                    </tr>
                </tbody>

                <tbody v-else>
                    <template v-for="(row, index) in rows" :key="getRowId(row, index)">
                        <tr
                            class="group border-b border-[var(--border-subtle)] hover:bg-[var(--bg-hover)] cursor-pointer transition"
                            :class="isExpanded(getRowId(row, index)) ? 'bg-[var(--bg-hover)]' : 'bg-[var(--bg-canvas)]'"
                            @click="toggleRow(row, index)"
                        >
                            <td class="w-10 px-2 text-center" :class="density === 'comfortable' ? 'py-3' : 'py-2'">
                                <button
                                    type="button"
                                    :aria-expanded="isExpanded(getRowId(row, index))"
                                    :aria-label="isExpanded(getRowId(row, index)) ? 'Tutup detail baris' : 'Buka detail baris'"
                                    class="w-6 h-6 rounded-[var(--radius-xs)] grid place-items-center text-[var(--text-muted)] hover:bg-[var(--bg-active)] hover:text-[var(--text-primary)] mx-auto transition"
                                    @click.stop="toggleRow(row, index)"
                                >
                                    <ChevronRight
                                        class="w-4 h-4 transition-transform duration-150"
                                        :class="isExpanded(getRowId(row, index)) ? 'rotate-90 text-[var(--text-primary)]' : ''"
                                        aria-hidden="true"
                                    />
                                </button>
                            </td>

                            <td
                                v-for="col in columns"
                                :key="col.key"
                                class="px-3 whitespace-nowrap"
                                :class="[alignClass(col.align), density === 'comfortable' ? 'py-3' : 'py-2']"
                            >
                                <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]" :index="index">
                                    {{ row[col.key] ?? '—' }}
                                </slot>
                            </td>

                            <td
                                v-if="hasActionsColumn"
                                class="px-3 text-right whitespace-nowrap border-l border-[var(--border-default)] transition"
                                :class="[
                                    density === 'comfortable' ? 'py-3' : 'py-2',
                                    stickyActions
                                        ? 'sticky right-0 z-10 shadow-[-6px_0_10px_-6px_rgba(0,0,0,0.12)]'
                                        : '',
                                    isExpanded(getRowId(row, index))
                                        ? 'bg-[var(--bg-hover)]'
                                        : 'bg-[var(--bg-canvas)] group-hover:bg-[var(--bg-hover)]',
                                ]"
                                @click.stop
                            >
                                <div class="inline-flex items-center justify-end gap-1">
                                    <slot
                                        name="actions"
                                        :row="row"
                                        :index="index"
                                        :expanded="isExpanded(getRowId(row, index))"
                                    />
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="isExpanded(getRowId(row, index))"
                            :data-expanded-row="getRowId(row, index)"
                            class="border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]"
                        >
                            <td :colspan="totalColspan" class="px-5 py-4">
                                <slot name="expanded" :row="row" :index="index" />
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</template>
