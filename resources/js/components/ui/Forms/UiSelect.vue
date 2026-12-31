<script setup lang="ts">
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition } from '@/composables/useFloatingPosition';
import { Check, ChevronDown, Search } from 'lucide-vue-next';
import { computed, nextTick, ref, useAttrs, watch } from 'vue';

defineOptions({
    inheritAttrs: false,
});

export interface UiSelectOption {
    value: string | number;
    label: string;
    description?: string;
    disabled?: boolean;
}

const props = withDefaults(
    defineProps<{
        modelValue: string | number;
        id?: string;
        label?: string;
        options: UiSelectOption[];
        placeholder?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
        required?: boolean;
        ariaLabel?: string;
        size?: 'sm' | 'md';
        searchable?: boolean;
        searchPlaceholder?: string;
    }>(),
    {
        disabled: false,
        required: false,
        size: 'md',
        searchable: false,
        searchPlaceholder: 'Cari opsi...',
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const attrs: Record<string, unknown> = useAttrs();
const customClass = computed(() => (typeof attrs.class === 'string' ? attrs.class : undefined));
const open = ref(false);
const query = ref('');
const activeIndex = ref(0);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);
const searchInputRef = ref<HTMLInputElement | null>(null);

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open,
    placement: 'bottom',
    align: 'start',
    offset: 4,
});

const computedAriaLabel = computed(() => {
    if (props.ariaLabel) return props.ariaLabel;
    const attrLabel = attrs['aria-label'];
    return typeof attrLabel === 'string' && attrLabel.length > 0 ? attrLabel : undefined;
});

const selectedOption = computed(() =>
    props.options.find((opt) => String(opt.value) === String(props.modelValue)) ?? null,
);

const filteredOptions = computed(() => {
    if (!props.searchable) return props.options;
    const q = query.value.trim().toLowerCase();
    if (!q) return props.options;
    return props.options.filter(
        (opt) => opt.label.toLowerCase().includes(q) || (opt.description ?? '').toLowerCase().includes(q),
    );
});

const triggerClass = computed(() => [
    'w-full flex items-center justify-between gap-2 rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] text-left transition focus-visible:outline-none focus-visible:ring-2 disabled:bg-[var(--bg-subtle)] disabled:text-[var(--text-secondary)] disabled:cursor-not-allowed',
    props.size === 'sm' ? 'h-[var(--control-sm)] px-2.5 text-[12px]' : 'h-[var(--control-md)] px-3 text-[13px]',
    props.error
        ? 'border-[var(--danger-border)] focus-visible:ring-[var(--danger-fg)]/25'
        : 'border-[var(--border-strong)] focus-visible:border-[var(--brand-accent)] focus-visible:ring-[var(--brand-accent)]/20',
]);

watch(query, () => {
    const firstEnabled = filteredOptions.value.findIndex((opt) => !opt.disabled);
    activeIndex.value = firstEnabled >= 0 ? firstEnabled : 0;
});

function findNextEnabledIndex(start: number, step: 1 | -1): number {
    const list = filteredOptions.value;
    if (list.length === 0) return -1;
    let idx = start;
    for (let i = 0; i < list.length; i++) {
        idx = (idx + step + list.length) % list.length;
        if (!list[idx]?.disabled) return idx;
    }
    return -1;
}

function openDropdown() {
    if (props.disabled) return;
    open.value = true;
    const selectedIdx = filteredOptions.value.findIndex(
        (opt) => !opt.disabled && String(opt.value) === String(props.modelValue),
    );
    const firstEnabled = filteredOptions.value.findIndex((opt) => !opt.disabled);
    activeIndex.value = selectedIdx >= 0 ? selectedIdx : (firstEnabled >= 0 ? firstEnabled : 0);

    if (props.searchable) {
        nextTick(() => searchInputRef.value?.focus());
    }
}

function closeDropdown() {
    open.value = false;
    query.value = '';
}

function selectOption(opt: UiSelectOption) {
    if (opt.disabled) return;
    emit('update:modelValue', String(opt.value));
    closeDropdown();
}

function handleNavigationKey(event: KeyboardEvent) {
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (!open.value) {
            openDropdown();
            return;
        }
        const next = findNextEnabledIndex(activeIndex.value, 1);
        if (next >= 0) activeIndex.value = next;
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (!open.value) {
            openDropdown();
            return;
        }
        const prev = findNextEnabledIndex(activeIndex.value, -1);
        if (prev >= 0) activeIndex.value = prev;
    } else if (event.key === 'Home' && open.value) {
        event.preventDefault();
        const first = findNextEnabledIndex(-1, 1);
        if (first >= 0) activeIndex.value = first;
    } else if (event.key === 'End' && open.value) {
        event.preventDefault();
        const last = findNextEnabledIndex(0, -1);
        if (last >= 0) activeIndex.value = last;
    } else if (event.key === 'Enter') {
        event.preventDefault();
        if (!open.value) {
            openDropdown();
            return;
        }
        const target = filteredOptions.value[activeIndex.value];
        if (target && !target.disabled) {
            selectOption(target);
        }
    } else if (event.key === ' ' && !props.searchable) {
        event.preventDefault();
        if (!open.value) {
            openDropdown();
            return;
        }
        const target = filteredOptions.value[activeIndex.value];
        if (target && !target.disabled) {
            selectOption(target);
        }
    }
}

useClickOutside([triggerRef, floatingRef], closeDropdown, open);
useEscapeKey(closeDropdown, open);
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
                aria-haspopup="listbox"
                :aria-expanded="open"
                :aria-label="computedAriaLabel"
                :aria-required="required ? 'true' : undefined"
                :aria-invalid="error ? 'true' : undefined"
                :disabled="disabled"
                :class="[triggerClass, customClass]"
                @click="open ? closeDropdown() : openDropdown()"
                @keydown="handleNavigationKey"
            >
                <span
                    class="truncate"
                    :class="selectedOption ? 'text-[var(--text-primary)] font-medium' : 'text-[var(--text-muted)]'"
                >
                    {{ selectedOption ? selectedOption.label : (placeholder || 'Pilih...') }}
                </span>
                <ChevronDown
                    class="w-4 h-4 text-[var(--text-muted)] shrink-0 transition-transform duration-150"
                    :class="open ? 'rotate-180' : ''"
                    aria-hidden="true"
                />
            </button>

            <Teleport to="body">
                <div
                    v-if="open"
                    ref="floatingRef"
                    :style="{ ...style, minWidth: `${triggerRef?.offsetWidth || 180}px` }"
                    class="z-[70] rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] shadow-attio-popover overflow-hidden"
                >
                    <div
                        v-if="searchable"
                        class="flex items-center gap-2 px-2.5 h-9 border-b border-[var(--border-subtle)] bg-[var(--bg-sidebar)]"
                    >
                        <Search class="w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                        <input
                            ref="searchInputRef"
                            v-model="query"
                            type="text"
                            :placeholder="searchPlaceholder"
                            class="w-full bg-transparent text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none"
                            @keydown="handleNavigationKey"
                        />
                    </div>

                    <div class="max-h-60 overflow-y-auto p-1" role="listbox">
                        <div
                            v-if="filteredOptions.length === 0"
                            class="px-3 py-3 text-center text-[12px] text-[var(--text-muted)]"
                        >
                            Tidak ada opsi yang cocok.
                        </div>

                        <button
                            v-for="(opt, idx) in filteredOptions"
                            :key="String(opt.value)"
                            type="button"
                            role="option"
                            :aria-selected="String(opt.value) === String(modelValue)"
                            :disabled="opt.disabled"
                            class="w-full flex items-center justify-between gap-2 rounded-[var(--radius-xs)] px-2.5 py-1.5 text-left text-[12.5px] transition disabled:opacity-45 disabled:cursor-not-allowed"
                            :class="[
                                activeIndex === idx
                                    ? 'bg-[var(--bg-active)] text-[var(--text-primary)]'
                                    : 'text-[var(--text-primary)] hover:bg-[var(--bg-hover)]',
                                String(opt.value) === String(modelValue) ? 'font-semibold' : 'font-normal',
                            ]"
                            @mouseenter="!opt.disabled && (activeIndex = idx)"
                            @click="selectOption(opt)"
                        >
                            <div class="min-w-0">
                                <div class="truncate">{{ opt.label }}</div>
                                <div v-if="opt.description" class="text-[11px] font-normal text-[var(--text-muted)] truncate">
                                    {{ opt.description }}
                                </div>
                            </div>
                            <Check
                                v-if="String(opt.value) === String(modelValue)"
                                class="w-3.5 h-3.5 text-[var(--link-fg)] shrink-0"
                                aria-hidden="true"
                            />
                        </button>
                    </div>
                </div>
            </Teleport>
        </div>

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
        <p v-else-if="hint" class="text-[11.5px] text-[var(--text-muted)]">{{ hint }}</p>
    </div>
</template>
