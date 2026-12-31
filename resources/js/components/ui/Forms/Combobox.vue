<script setup lang="ts">
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition } from '@/composables/useFloatingPosition';
import { Check, ChevronDown, Loader2, Plus, Search, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

export interface ComboboxOption {
    value: string | number;
    label: string;
    description?: string;
    disabled?: boolean;
}

const props = withDefaults(
    defineProps<{
        modelValue: string | number | null;
        options: ComboboxOption[];
        asyncSearch?: (query: string) => Promise<ComboboxOption[]>;
        debounceMs?: number;
        creatable?: boolean;
        clearable?: boolean;
        id?: string;
        label?: string;
        placeholder?: string;
        searchPlaceholder?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
        required?: boolean;
    }>(),
    {
        debounceMs: 250,
        creatable: false,
        clearable: true,
        placeholder: 'Pilih opsi...',
        searchPlaceholder: 'Cari opsi...',
        disabled: false,
        required: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string | number | null): void;
    (e: 'create', label: string): void;
}>();

const open = ref(false);
const query = ref('');
const loading = ref(false);
const remoteOptions = ref<ComboboxOption[]>([]);
const activeIndex = ref(0);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);
const searchInputRef = ref<HTMLInputElement | null>(null);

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

const sourceOptions = computed(() => (props.asyncSearch ? remoteOptions.value : props.options));

const selectedOption = computed(() =>
    props.options.find((opt) => opt.value === props.modelValue)
    ?? remoteOptions.value.find((opt) => opt.value === props.modelValue)
    ?? null,
);

const filteredOptions = computed(() => {
    if (props.asyncSearch) return remoteOptions.value;
    const q = query.value.trim().toLowerCase();
    if (!q) return sourceOptions.value;
    return sourceOptions.value.filter(
        (opt) => opt.label.toLowerCase().includes(q) || (opt.description ?? '').toLowerCase().includes(q),
    );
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

function openDropdown() {
    if (props.disabled) return;
    open.value = true;
    if (props.asyncSearch) {
        runAsyncSearch(query.value);
    }
    setTimeout(() => searchInputRef.value?.focus(), 0);
}

function closeDropdown() {
    open.value = false;
    query.value = '';
}

function selectOption(opt: ComboboxOption) {
    if (opt.disabled) return;
    emit('update:modelValue', opt.value);
    closeDropdown();
}

function createNew() {
    const label = query.value.trim();
    if (!label) return;
    emit('create', label);
    emit('update:modelValue', label);
    closeDropdown();
}

function onSearchKeydown(event: KeyboardEvent) {
    const total = filteredOptions.value.length + (canCreate.value ? 1 : 0);
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (total > 0) activeIndex.value = (activeIndex.value + 1) % total;
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (total > 0) activeIndex.value = (activeIndex.value - 1 + total) % total;
    } else if (event.key === 'Enter') {
        event.preventDefault();
        if (activeIndex.value < filteredOptions.value.length) {
            const target = filteredOptions.value[activeIndex.value];
            if (target) selectOption(target);
        } else if (canCreate.value) {
            createNew();
        }
    }
}

useClickOutside([triggerRef, floatingRef], closeDropdown, open);
useEscapeKey(closeDropdown, open);
onBeforeUnmount(() => {
    if (debounceTimer) clearTimeout(debounceTimer);
});
</script>

<template>
    <div class="space-y-1">
        <label v-if="label" :for="id" class="block text-[12px] font-medium text-[var(--text-secondary)]">
            {{ label }}<span v-if="required" class="ml-0.5 text-[var(--danger-fg)]" aria-hidden="true">*</span>
        </label>

        <div ref="triggerRef" class="relative">
            <button
                :id="id"
                type="button"
                role="combobox"
                :aria-expanded="open"
                :aria-invalid="error ? 'true' : undefined"
                :disabled="disabled"
                class="w-full h-[var(--control-md)] flex items-center justify-between gap-2 rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] px-3 text-[13px] text-left transition focus-visible:outline-none focus-visible:ring-2 disabled:bg-[var(--bg-subtle)] disabled:text-[var(--text-secondary)] disabled:cursor-not-allowed"
                :class="error
                    ? 'border-[var(--danger-border)] focus-visible:ring-[var(--danger-fg)]/25'
                    : 'border-[var(--border-strong)] focus-visible:border-[var(--brand-accent)] focus-visible:ring-[var(--brand-accent)]/20'"
                @click="open ? closeDropdown() : openDropdown()"
            >
                <span class="truncate" :class="selectedOption ? 'text-[var(--text-primary)]' : 'text-[var(--text-muted)]'">
                    {{ selectedOption ? selectedOption.label : placeholder }}
                </span>

                <span class="inline-flex items-center gap-1 shrink-0">
                    <span
                        v-if="clearable && selectedOption && !disabled"
                        role="button"
                        tabindex="-1"
                        aria-label="Hapus pilihan"
                        class="p-0.5 rounded hover:bg-[var(--bg-hover)] text-[var(--text-muted)] hover:text-[var(--text-primary)]"
                        @click.stop="emit('update:modelValue', null)"
                    >
                        <X class="w-3.5 h-3.5" aria-hidden="true" />
                    </span>
                    <ChevronDown class="w-4 h-4 text-[var(--text-muted)] transition-transform" :class="open ? 'rotate-180' : ''" aria-hidden="true" />
                </span>
            </button>

            <Teleport to="body">
                <div
                    v-if="open"
                    ref="floatingRef"
                    :style="{ ...style, minWidth: `${triggerRef?.offsetWidth || 240}px` }"
                    class="z-50 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] shadow-attio-popover overflow-hidden"
                >
                    <div class="flex items-center gap-2 px-2.5 h-9 border-b border-[var(--border-subtle)] bg-[var(--bg-sidebar)]">
                        <Loader2 v-if="loading" class="w-3.5 h-3.5 text-[var(--text-muted)] animate-spin shrink-0" aria-hidden="true" />
                        <Search v-else class="w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                        <input
                            ref="searchInputRef"
                            v-model="query"
                            type="text"
                            :placeholder="searchPlaceholder"
                            class="w-full bg-transparent text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none"
                            @keydown="onSearchKeydown"
                        />
                    </div>

                    <div class="max-h-60 overflow-y-auto p-1" role="listbox">
                        <div v-if="!loading && filteredOptions.length === 0 && !canCreate" class="px-3 py-4 text-center text-[12px] text-[var(--text-muted)]">
                            Tidak ada hasil yang cocok.
                        </div>

                        <button
                            v-for="(opt, idx) in filteredOptions"
                            :key="opt.value"
                            type="button"
                            role="option"
                            :aria-selected="opt.value === modelValue"
                            :disabled="opt.disabled"
                            class="w-full flex items-center justify-between gap-2 rounded-[var(--radius-xs)] px-2.5 py-1.5 text-left text-[12.5px] transition disabled:opacity-45 disabled:cursor-not-allowed"
                            :class="activeIndex === idx ? 'bg-[var(--bg-active)] text-[var(--text-primary)]' : 'text-[var(--text-primary)] hover:bg-[var(--bg-hover)]'"
                            @mouseenter="activeIndex = idx"
                            @click="selectOption(opt)"
                        >
                            <div class="min-w-0">
                                <div class="font-medium truncate">{{ opt.label }}</div>
                                <div v-if="opt.description" class="text-[11px] text-[var(--text-muted)] truncate">{{ opt.description }}</div>
                            </div>
                            <Check v-if="opt.value === modelValue" class="w-3.5 h-3.5 text-[var(--link-fg)] shrink-0" aria-hidden="true" />
                        </button>

                        <button
                            v-if="canCreate"
                            type="button"
                            class="w-full flex items-center gap-2 rounded-[var(--radius-xs)] px-2.5 py-1.5 text-left text-[12.5px] font-medium text-[var(--link-fg)] transition"
                            :class="activeIndex === filteredOptions.length ? 'bg-[var(--brand-accent-soft)]' : 'hover:bg-[var(--brand-accent-soft)]'"
                            @mouseenter="activeIndex = filteredOptions.length"
                            @click="createNew"
                        >
                            <Plus class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                            <span class="truncate">Buat "{{ query.trim() }}"</span>
                        </button>
                    </div>
                </div>
            </Teleport>
        </div>

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
        <p v-else-if="hint" class="text-[11.5px] text-[var(--text-muted)]">{{ hint }}</p>
    </div>
</template>
