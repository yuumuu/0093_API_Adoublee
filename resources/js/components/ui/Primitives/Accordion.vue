<script setup lang="ts">
import { ChevronDown } from 'lucide-vue-next';
import { computed, ref } from 'vue';

export interface AccordionItem {
    key: string;
    title: string;
    subtitle?: string;
    content?: string;
    disabled?: boolean;
}

const props = withDefaults(
    defineProps<{
        items: AccordionItem[];
        modelValue?: string | string[];
        multiple?: boolean;
    }>(),
    {
        modelValue: undefined,
        multiple: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string | string[]): void;
}>();

const internalOpen = ref<string[]>(props.items[0] ? [props.items[0].key] : []);

const openKeys = computed<string[]>(() => {
    if (props.modelValue === undefined) {
        return internalOpen.value;
    }
    return Array.isArray(props.modelValue)
        ? props.modelValue
        : props.modelValue
            ? [props.modelValue]
            : [];
});

function isOpen(key: string): boolean {
    return openKeys.value.includes(key);
}

function toggle(item: AccordionItem) {
    if (item.disabled) return;

    let next: string[];
    if (props.multiple) {
        next = isOpen(item.key)
            ? openKeys.value.filter((k) => k !== item.key)
            : [...openKeys.value, item.key];
        internalOpen.value = next;
        emit('update:modelValue', next);
    } else {
        const single = isOpen(item.key) ? '' : item.key;
        next = single ? [single] : [];
        internalOpen.value = next;
        emit('update:modelValue', single);
    }
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] divide-y divide-[var(--border-subtle)] overflow-hidden">
        <div v-for="item in items" :key="item.key">
            <button
                type="button"
                :aria-expanded="isOpen(item.key)"
                :disabled="item.disabled"
                class="w-full flex items-center justify-between gap-3 px-4 py-3 text-left transition hover:bg-[var(--bg-hover)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--brand-accent)] disabled:opacity-50 disabled:cursor-not-allowed"
                @click="toggle(item)"
            >
                <div class="min-w-0">
                    <div class="text-[13px] font-semibold text-[var(--text-primary)]">{{ item.title }}</div>
                    <div v-if="item.subtitle" class="text-[12px] text-[var(--text-muted)] mt-0.5">{{ item.subtitle }}</div>
                </div>
                <ChevronDown
                    class="w-4 h-4 text-[var(--text-secondary)] shrink-0 transition-transform duration-200 ease-out"
                    :class="isOpen(item.key) ? 'rotate-180' : ''"
                    aria-hidden="true"
                />
            </button>

            <div
                class="grid transition-[grid-template-rows,opacity] duration-200 ease-out"
                :class="isOpen(item.key) ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
            >
                <div class="overflow-hidden">
                    <div class="px-4 pb-3.5 pt-0.5 text-[12.5px] leading-relaxed text-[var(--text-secondary)]">
                        <slot :name="`item-${item.key}`" :item="item">
                            <slot name="content" :item="item">
                                {{ item.content }}
                            </slot>
                        </slot>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
