<script setup lang="ts">
import Tag from '@/components/ui/DataDisplay/Tag.vue';
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition } from '@/composables/useFloatingPosition';
import { Check, ChevronDown, Loader2, Plus } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import type { ComboboxOption } from './Combobox.vue';

const props = withDefaults(
    defineProps<{
        modelValue: Array<string | number>;
        options: ComboboxOption[];
        asyncSearch?: (query: string) => Promise<ComboboxOption[]>;
        debounceMs?: number;
        creatable?: boolean;
        maxSelected?: number;
        id?: string;
        label?: string;
        placeholder?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
    }>(),
    {
        debounceMs: 250,
        creatable: false,
        placeholder: 'Cari & pilih...',
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: Array<string | number>): void;
    (e: 'create', label: string): void;
}>();

const open = ref(false);
const query = ref('');
const loading = ref(false);
const remoteOptions = ref<ComboboxOption[]>([]);
const activeIndex = ref(0);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);
const inputRef = ref<HTMLInputElement | null>(null);

let debounceTimer: ReturnType<typeof setTimeout> | null = null;
let requestCounter = 0;

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open,
    placement: 'bottom',
    align: 'start',
    offset: 4,
});

const mergedMap = computed(() => {
    const map = new Map<string | number, ComboboxOption>();
    for (const opt of props.options) map.set(opt.value, opt);
    for (const opt of remoteOptions.value) map.set(opt.value, opt);
    return map;
});

const selectedChips = computed(() =>
    props.modelValue.map((val) => ({
        value: val,
        label: mergedMap.value.get(val)?.label ?? String(val),
    })),
);

const filteredOptions = computed(() => {
    const list = props.asyncSearch ? remoteOptions.value : props.options;
    const q = query.value.trim().toLowerCase();
    if (!q) return list;
    return list.filter((opt) => opt.label.toLowerCase().includes(q));
});

const canCreate = computed(() => {
    if (!props.creatable) return false;
    const trimmed = query.value.trim();
    if (!trimmed) return false;
    return !filteredOptions.value.some((opt) => opt.label.toLowerCase() === trimmed.toLowerCase());
});

async function runAsyncSearch(term: string) {
    if (!props.asyncSearch) return;
    const currentId = ++requestCounter;
    loading.value = true;
    try {
        const result = await props.asyncSearch(term);
        if (currentId === requestCounter) {
            remoteOptions.value = result;
            activeIndex.value = 0;
        }
    } finally {
        if (currentId === requestCounter) {
            loading.value = false;
        }
    }
}

watch(query, (val) => {
    activeIndex.value = 0;
    if (!props.asyncSearch || !open.value) return;
    if (debounceTimer) clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => runAsyncSearch(val), props.debounceMs);
});

function focusContainer() {
    if (props.disabled) return;
    open.value = true;
    if (props.asyncSearch && remoteOptions.value.length === 0) {
        runAsyncSearch(query.value);
    }
    inputRef.value?.focus();
}

function close() {
    open.value = false;
    query.value = '';
}

function toggleValue(val: string | number) {
    if (props.disabled) return;
    if (props.modelValue.includes(val)) {
        emit('update:modelValue', props.modelValue.filter((v) => v !== val));
    } else {
        if (props.maxSelected && props.modelValue.length >= props.maxSelected) return;
        emit('update:modelValue', [...props.modelValue, val]);
    }
}

function createNew() {
    const label = query.value.trim();
    if (!label) return;
    emit('create', label);
    if (!props.modelValue.includes(label)) {
        emit('update:modelValue', [...props.modelValue, label]);
    }
    query.value = '';
}

function onKeydown(event: KeyboardEvent) {
    if (event.key === 'Backspace' && query.value === '' && props.modelValue.length > 0) {
        emit('update:modelValue', props.modelValue.slice(0, -1));
        return;
    }

    const total = filteredOptions.value.length + (canCreate.value ? 1 : 0);
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (!open.value) open.value = true;
        if (total > 0) activeIndex.value = (activeIndex.value + 1) % total;
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (total > 0) activeIndex.value = (activeIndex.value - 1 + total) % total;
    } else if (event.key === 'Enter') {
        event.preventDefault();
        if (activeIndex.value < filteredOptions.value.length) {
            const opt = filteredOptions.value[activeIndex.value];
            if (opt && !opt.disabled) toggleValue(opt.value);
        } else if (canCreate.value) {
            createNew();
        }
    }
}

useClickOutside([triggerRef, floatingRef], close, open);
useEscapeKey(close, open);
onBeforeUnmount(() => {
    if (debounceTimer) clearTimeout(debounceTimer);
});
</script>

<template>
    <div class="space-y-1">
        <label v-if="label" :for="id" class="block text-[12px] font-medium text-[var(--text-secondary)]">
            {{ label }}
        </label>

        <div
            ref="triggerRef"
            class="min-h-[var(--control-md)] flex flex-wrap items-center gap-1.5 rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] px-2.5 py-1.5 transition"
            :class="[
                error
                    ? 'border-[var(--danger-border)] focus-within:ring-2 focus-within:ring-[var(--danger-fg)]/25'
                    : 'border-[var(--border-strong)] focus-within:border-[var(--brand-accent)] focus-within:ring-2 focus-within:ring-[var(--brand-accent)]/20',
                disabled ? 'bg-[var(--bg-subtle)] opacity-65 cursor-not-allowed' : 'cursor-text',
            ]"
            @click="focusContainer"
        >
            <Tag
                v-for="chip in selectedChips"
                :key="chip.value"
                variant="brand"
                size="sm"
                removable
                :disabled="disabled"
                @remove="toggleValue(chip.value)"
            >
                {{ chip.label }}
            </Tag>

            <input
                :id="id"
                ref="inputRef"
                v-model="query"
                type="text"
                :disabled="disabled"
                :placeholder="selectedChips.length === 0 ? placeholder : ''"
                class="flex-1 min-w-[100px] bg-transparent text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none disabled:cursor-not-allowed"
                @focus="open = true"
                @keydown="onKeydown"
            />

            <Loader2 v-if="loading" class="w-3.5 h-3.5 text-[var(--text-muted)] animate-spin shrink-0" aria-hidden="true" />
            <ChevronDown v-else class="w-4 h-4 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
        </div>

        <Teleport to="body">
            <div
                v-if="open && !disabled"
                ref="floatingRef"
                :style="{ ...style, minWidth: `${triggerRef?.offsetWidth || 240}px` }"
                class="z-50 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-1 shadow-attio-popover max-h-60 overflow-y-auto"
                role="listbox"
                aria-multiselectable="true"
            >
                <div v-if="!loading && filteredOptions.length === 0 && !canCreate" class="px-3 py-3 text-center text-[12px] text-[var(--text-muted)]">
                    Tidak ada opsi ditemukan.
                </div>

                <button
                    v-for="(opt, idx) in filteredOptions"
                    :key="opt.value"
                    type="button"
                    role="option"
                    :aria-selected="modelValue.includes(opt.value)"
                    :disabled="opt.disabled"
                    class="w-full flex items-center justify-between gap-2 rounded-[var(--radius-xs)] px-2.5 py-1.5 text-left text-[12.5px] transition disabled:opacity-45"
                    :class="activeIndex === idx ? 'bg-[var(--bg-active)]' : 'hover:bg-[var(--bg-hover)]'"
                    @mouseenter="activeIndex = idx"
                    @click="toggleValue(opt.value)"
                >
                    <span class="truncate">{{ opt.label }}</span>
                    <Check v-if="modelValue.includes(opt.value)" class="w-3.5 h-3.5 text-[var(--link-fg)] shrink-0" aria-hidden="true" />
                </button>

                <button
                    v-if="canCreate"
                    type="button"
                    class="w-full flex items-center gap-2 rounded-[var(--radius-xs)] px-2.5 py-1.5 text-left text-[12.5px] font-medium text-[var(--link-fg)] hover:bg-[var(--brand-accent-soft)]"
                    @click="createNew"
                >
                    <Plus class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                    <span class="truncate">Buat tag "{{ query.trim() }}"</span>
                </button>
            </div>
        </Teleport>

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
        <p v-else-if="hint" class="text-[11.5px] text-[var(--text-muted)]">{{ hint }}</p>
    </div>
</template>
