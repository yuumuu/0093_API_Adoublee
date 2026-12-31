<script setup lang="ts">
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import Checkbox from '@/components/ui/Forms/Checkbox.vue';
import { ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';

export interface PermissionAction {
    key: string;
    label: string;
}

export interface PermissionModule {
    key: string;
    label: string;
    description?: string;
}

export type PermissionState = Record<string, string[]>;

const props = withDefaults(
    defineProps<{
        modules: PermissionModule[];
        actions?: PermissionAction[];
        modelValue: PermissionState;
        roleName?: string;
        disabled?: boolean;
    }>(),
    {
        actions: () => [
            { key: 'view', label: 'Lihat' },
            { key: 'create', label: 'Tambah' },
            { key: 'edit', label: 'Ubah' },
            { key: 'delete', label: 'Hapus' },
        ],
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: PermissionState): void;
    (e: 'change', value: PermissionState): void;
}>();

function hasPermission(moduleKey: string, actionKey: string): boolean {
    return (props.modelValue[moduleKey] ?? []).includes(actionKey);
}

function rowState(moduleKey: string): { checked: boolean; indeterminate: boolean } {
    const count = props.actions.filter((a) => hasPermission(moduleKey, a.key)).length;
    return {
        checked: props.actions.length > 0 && count === props.actions.length,
        indeterminate: count > 0 && count < props.actions.length,
    };
}

function colState(actionKey: string): { checked: boolean; indeterminate: boolean } {
    const count = props.modules.filter((m) => hasPermission(m.key, actionKey)).length;
    return {
        checked: props.modules.length > 0 && count === props.modules.length,
        indeterminate: count > 0 && count < props.modules.length,
    };
}

const totalCells = computed(() => props.modules.length * props.actions.length);
const grantedCells = computed(() =>
    props.modules.reduce(
        (sum, mod) => sum + props.actions.filter((a) => hasPermission(mod.key, a.key)).length,
        0,
    ),
);

const allChecked = computed(() => totalCells.value > 0 && grantedCells.value === totalCells.value);
const allIndeterminate = computed(() => grantedCells.value > 0 && grantedCells.value < totalCells.value);

function commit(next: PermissionState) {
    emit('update:modelValue', next);
    emit('change', next);
}

function toggleCell(moduleKey: string, actionKey: string) {
    if (props.disabled) return;
    const current = props.modelValue[moduleKey] ?? [];
    const exists = current.includes(actionKey);
    commit({
        ...props.modelValue,
        [moduleKey]: exists ? current.filter((k) => k !== actionKey) : [...current, actionKey],
    });
}

function toggleRow(moduleKey: string) {
    if (props.disabled) return;
    const state = rowState(moduleKey);
    const shouldCheckAll = !state.checked;
    commit({
        ...props.modelValue,
        [moduleKey]: shouldCheckAll ? props.actions.map((a) => a.key) : [],
    });
}

function toggleCol(actionKey: string) {
    if (props.disabled) return;
    const state = colState(actionKey);
    const shouldCheckAll = !state.checked;
    const next: PermissionState = { ...props.modelValue };
    for (const mod of props.modules) {
        const current = new Set(next[mod.key] ?? []);
        if (shouldCheckAll) {
            current.add(actionKey);
        } else {
            current.delete(actionKey);
        }
        next[mod.key] = Array.from(current);
    }
    commit(next);
}

function toggleAll() {
    if (props.disabled) return;
    const shouldCheckAll = !allChecked.value;
    const next: PermissionState = {};
    for (const mod of props.modules) {
        next[mod.key] = shouldCheckAll ? props.actions.map((a) => a.key) : [];
    }
    commit(next);
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
            <div class="flex items-center gap-2">
                <ShieldCheck class="w-4 h-4 text-[var(--brand-accent)] shrink-0" aria-hidden="true" />
                <span class="text-[13px] font-semibold text-[var(--text-primary)]">
                    {{ roleName ? `Matriks Hak Akses — ${roleName}` : 'Matriks Hak Akses' }}
                </span>
            </div>
            <Badge :variant="grantedCells > 0 ? 'brand' : 'neutral'" size="sm" class="tabular-nums">
                {{ grantedCells }} / {{ totalCells }} izin aktif
            </Badge>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[540px] border-collapse text-[13px]">
                <thead>
                    <tr class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] text-[12px] font-semibold text-[var(--text-secondary)]">
                        <th class="px-4 py-2.5 text-left">
                            <div class="inline-flex items-center gap-2">
                                <Checkbox
                                    :model-value="allChecked"
                                    :indeterminate="allIndeterminate"
                                    :disabled="disabled"
                                    data-matrix-all
                                    label="Modul (Pilih Semua)"
                                    @update:model-value="toggleAll"
                                />
                            </div>
                        </th>
                        <th
                            v-for="action in actions"
                            :key="action.key"
                            class="px-3 py-2.5 text-center whitespace-nowrap"
                        >
                            <div class="inline-flex flex-col items-center gap-1">
                                <span>{{ action.label }}</span>
                                <Checkbox
                                    :model-value="colState(action.key).checked"
                                    :indeterminate="colState(action.key).indeterminate"
                                    :disabled="disabled"
                                    :data-matrix-col="action.key"
                                    @update:model-value="toggleCol(action.key)"
                                />
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--border-subtle)]">
                    <tr
                        v-for="mod in modules"
                        :key="mod.key"
                        class="hover:bg-[var(--bg-hover)] transition"
                    >
                        <td class="px-4 py-2.5">
                            <div class="flex items-start gap-2.5">
                                <Checkbox
                                    :model-value="rowState(mod.key).checked"
                                    :indeterminate="rowState(mod.key).indeterminate"
                                    :disabled="disabled"
                                    :data-matrix-row="mod.key"
                                    @update:model-value="toggleRow(mod.key)"
                                />
                                <div class="min-w-0">
                                    <div class="font-medium text-[var(--text-primary)] leading-snug">
                                        {{ mod.label }}
                                    </div>
                                    <p v-if="mod.description" class="text-[11.5px] text-[var(--text-muted)]">
                                        {{ mod.description }}
                                    </p>
                                </div>
                            </div>
                        </td>

                        <td
                            v-for="action in actions"
                            :key="action.key"
                            class="px-3 py-2.5 text-center"
                        >
                            <div class="inline-flex justify-center">
                                <Checkbox
                                    :model-value="hasPermission(mod.key, action.key)"
                                    :disabled="disabled"
                                    :data-matrix-cell="`${mod.key}:${action.key}`"
                                    @update:model-value="toggleCell(mod.key, action.key)"
                                />
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
