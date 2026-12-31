<script setup lang="ts">
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import Tag from '@/components/ui/DataDisplay/Tag.vue';
import Button from '@/components/ui/Primitives/Button.vue';
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition } from '@/composables/useFloatingPosition';
import { Check, ChevronDown, RotateCcw, Search, SlidersHorizontal, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

export interface FilterOption {
    value: string | number;
    label: string;
}

export interface FilterDefinition {
    key: string;
    label: string;
    options: FilterOption[];
    multiple?: boolean;
}

export type FilterValues = Record<string, Array<string | number> | string | number | null | undefined>;

const props = withDefaults(
    defineProps<{
        search?: string;
        searchPlaceholder?: string;
        debounceMs?: number;
        filters?: FilterDefinition[];
        modelValue?: FilterValues;
        resetLabel?: string;
        disabled?: boolean;
    }>(),
    {
        search: '',
        searchPlaceholder: 'Cari data...',
        debounceMs: 300,
        filters: () => [],
        modelValue: () => ({}),
        resetLabel: 'Reset Filter',
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:search', value: string): void;
    (e: 'update:modelValue', values: FilterValues): void;
    (e: 'reset'): void;
}>();

const localSearch = ref(props.search);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => props.search,
    (next) => {
        if (next !== localSearch.value) {
            localSearch.value = next;
        }
    },
);

function clearDebounce() {
    if (debounceTimer !== null) {
        clearTimeout(debounceTimer);
        debounceTimer = null;
    }
}

function onSearchInput(event: Event) {
    const value = (event.target as HTMLInputElement).value;
    localSearch.value = value;
    clearDebounce();
    debounceTimer = setTimeout(() => {
        emit('update:search', value);
        debounceTimer = null;
    }, props.debounceMs);
}

function flushSearch() {
    clearDebounce();
    emit('update:search', localSearch.value);
}

function clearSearch() {
    clearDebounce();
    localSearch.value = '';
    emit('update:search', '');
}

onBeforeUnmount(clearDebounce);

// Dropdown state (single open filter menu at a time)
const openKey = ref<string | null>(null);
const triggerRefs = ref<Record<string, HTMLElement | null>>({});
const floatingRef = ref<HTMLElement | null>(null);

const activeTriggerRef = computed<HTMLElement | null>(() =>
    openKey.value ? triggerRefs.value[openKey.value] ?? null : null,
);
const isOpen = computed(() => openKey.value !== null);

const { style } = useFloatingPosition({
    triggerRef: activeTriggerRef,
    floatingRef,
    open: isOpen,
    placement: 'bottom',
    align: 'start',
    offset: 6,
});

function closeDropdown() {
    openKey.value = null;
}

useClickOutside([activeTriggerRef, floatingRef], closeDropdown, isOpen);
useEscapeKey(closeDropdown, isOpen);

const activeFilterDef = computed<FilterDefinition | null>(
    () => props.filters.find((f) => f.key === openKey.value) ?? null,
);

function setTriggerRef(key: string, el: unknown) {
    triggerRefs.value[key] = el instanceof HTMLElement ? el : null;
}

function toggleDropdown(key: string) {
    if (props.disabled) return;
    openKey.value = openKey.value === key ? null : key;
}

function getSelectedList(key: string): Array<string | number> {
    const raw = props.modelValue[key];
    if (Array.isArray(raw)) return raw;
    if (raw === null || raw === undefined || raw === '') return [];
    return [raw];
}

function isOptionSelected(def: FilterDefinition, value: string | number): boolean {
    return getSelectedList(def.key).includes(value);
}

function selectOption(def: FilterDefinition, value: string | number) {
    if (props.disabled) return;
    const next: FilterValues = { ...props.modelValue };

    if (def.multiple) {
        const list = getSelectedList(def.key);
        const exists = list.includes(value);
        next[def.key] = exists ? list.filter((v) => v !== value) : [...list, value];
    } else {
        const current = getSelectedList(def.key)[0];
        next[def.key] = current === value ? null : value;
        closeDropdown();
    }

    emit('update:modelValue', next);
}

function removeChip(key: string, value: string | number) {
    const def = props.filters.find((f) => f.key === key);
    if (!def) return;
    const next: FilterValues = { ...props.modelValue };
    if (def.multiple) {
        next[key] = getSelectedList(key).filter((v) => v !== value);
    } else {
        next[key] = null;
    }
    emit('update:modelValue', next);
}

const activeChips = computed(() => {
    const chips: Array<{ id: string; key: string; value: string | number; label: string }> = [];
    for (const def of props.filters) {
        const selected = getSelectedList(def.key);
        for (const val of selected) {
            const opt = def.options.find((o) => o.value === val);
            chips.push({
                id: `${def.key}:${val}`,
                key: def.key,
                value: val,
                label: `${def.label}: ${opt?.label ?? String(val)}`,
            });
        }
    }
    return chips;
});

const hasAnyActive = computed(() => activeChips.value.length > 0 || localSearch.value.trim().length > 0);

function resetAll() {
    if (props.disabled) return;
    clearDebounce();
    localSearch.value = '';
    const cleared: FilterValues = {};
    for (const def of props.filters) {
        cleared[def.key] = def.multiple ? [] : null;
    }
    emit('update:search', '');
    emit('update:modelValue', cleared);
    emit('reset');
    closeDropdown();
}
</script>

<template>
    <div class="space-y-2.5">
        <div class="flex flex-wrap items-center gap-2">
            <!-- Debounced Search Input -->
            <div class="relative flex-1 min-w-[200px] max-w-sm">
                <Search
                    class="w-3.5 h-3.5 text-[var(--text-muted)] absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"
                    aria-hidden="true"
                />
                <input
                    type="search"
                    :value="localSearch"
                    :placeholder="searchPlaceholder"
                    :disabled="disabled"
                    class="w-full h-[var(--control-md)] pl-8 pr-8 rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-surface)] text-[13px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:border-[var(--brand-accent)] focus:ring-2 focus:ring-[var(--brand-accent)]/20 disabled:opacity-60 disabled:cursor-not-allowed"
                    @input="onSearchInput"
                    @keydown.enter.prevent="flushSearch"
                />
                <button
                    v-if="localSearch && !disabled"
                    type="button"
                    aria-label="Hapus pencarian"
                    class="w-5 h-5 rounded grid place-items-center text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] absolute right-2 top-1/2 -translate-y-1/2"
                    @click="clearSearch"
                >
                    <X class="w-3.5 h-3.5" aria-hidden="true" />
                </button>
            </div>

            <!-- Filter Dropdown Triggers -->
            <div
                v-for="def in filters"
                :key="def.key"
                :ref="(el) => setTriggerRef(def.key, el)"
                class="inline-flex"
            >
                <button
                    type="button"
                    :disabled="disabled"
                    :aria-expanded="openKey === def.key"
                    class="h-[var(--control-md)] px-2.5 inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] border text-[12.5px] font-medium transition disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap"
                    :class="
                        getSelectedList(def.key).length > 0 || openKey === def.key
                            ? 'border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)]'
                            : 'border-[var(--border-strong)] bg-[var(--bg-surface)] text-[var(--text-primary)] hover:bg-[var(--bg-hover)]'
                    "
                    @click="toggleDropdown(def.key)"
                >
                    <SlidersHorizontal class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                    <span>{{ def.label }}</span>
                    <Badge
                        v-if="getSelectedList(def.key).length > 0"
                        variant="brand"
                        size="sm"
                        class="tabular-nums px-1.5 py-0"
                    >
                        {{ getSelectedList(def.key).length }}
                    </Badge>
                    <ChevronDown
                        class="w-3.5 h-3.5 text-[var(--text-muted)] transition-transform"
                        :class="openKey === def.key ? 'rotate-180' : ''"
                        aria-hidden="true"
                    />
                </button>
            </div>

            <div v-if="$slots.actions" class="flex items-center gap-2 ml-auto">
                <slot name="actions" />
            </div>
        </div>

        <!-- Active Filter Chips -->
        <div v-if="hasAnyActive" class="flex flex-wrap items-center gap-1.5">
            <Tag
                v-if="localSearch.trim()"
                variant="neutral"
                removable
                @remove="clearSearch"
            >
                Cari: "{{ localSearch.trim() }}"
            </Tag>

            <Tag
                v-for="chip in activeChips"
                :key="chip.id"
                variant="brand"
                removable
                @remove="removeChip(chip.key, chip.value)"
            >
                {{ chip.label }}
            </Tag>

            <Button size="xs" variant="ghost" :disabled="disabled" @click="resetAll">
                <template #icon-left>
                    <RotateCcw class="w-3 h-3" aria-hidden="true" />
                </template>
                {{ resetLabel }}
            </Button>
        </div>

        <!-- Teleported Dropdown Menu -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-120 ease-out"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-95"
            >
                <div
                    v-if="activeFilterDef"
                    ref="floatingRef"
                    role="listbox"
                    :aria-multiselectable="activeFilterDef.multiple ? 'true' : undefined"
                    :style="style"
                    class="z-[60] min-w-[190px] max-w-[260px] rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-1 shadow-attio-popover"
                >
                    <div class="px-2.5 py-1.5 text-[11px] font-semibold uppercase tracking-wide text-[var(--text-muted)]">
                        {{ activeFilterDef.label }}
                    </div>
                    <button
                        v-for="opt in activeFilterDef.options"
                        :key="opt.value"
                        type="button"
                        role="option"
                        :aria-selected="isOptionSelected(activeFilterDef, opt.value)"
                        class="w-full px-2.5 py-1.5 rounded-[var(--radius-xs)] flex items-center justify-between gap-2 text-left text-[12.5px] transition"
                        :class="
                            isOptionSelected(activeFilterDef, opt.value)
                                ? 'bg-[var(--brand-accent-soft)] text-[var(--link-fg)] font-medium'
                                : 'text-[var(--text-primary)] hover:bg-[var(--bg-hover)]'
                        "
                        @click="selectOption(activeFilterDef, opt.value)"
                    >
                        <span class="truncate">{{ opt.label }}</span>
                        <Check
                            v-if="isOptionSelected(activeFilterDef, opt.value)"
                            class="w-3.5 h-3.5 shrink-0"
                            aria-hidden="true"
                        />
                    </button>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
