<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        variant?: 'bordered' | 'elevated' | 'interactive';
        padding?: 'none' | 'sm' | 'md' | 'lg';
    }>(),
    {
        variant: 'bordered',
        padding: 'md',
    },
);

const wrapperClass = computed(() => {
    const base = 'rounded-[var(--radius-lg)] border overflow-hidden transition';
    const v = {
        bordered: 'border-[var(--border-default)] bg-[var(--bg-surface)]',
        elevated: 'border-[var(--border-default)] bg-[var(--bg-surface)] shadow-attio-popover',
        interactive: 'border-[var(--border-default)] bg-[var(--bg-surface)] shadow-attio-xs hover:bg-[var(--bg-hover)] hover:border-[var(--border-strong)] hover:shadow-attio-sm cursor-pointer',
    }[props.variant];
    return [base, v];
});

const bodyClass = computed(() => ({
    none: '',
    sm: 'p-3',
    md: 'p-4',
    lg: 'p-5 md:p-6',
}[props.padding]));
</script>

<template>
    <div :class="wrapperClass">
        <div
            v-if="$slots.header"
            class="px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]"
        >
            <slot name="header" />
        </div>
        <div v-if="$slots.body || $slots.default" :class="bodyClass">
            <slot name="body">
                <slot />
            </slot>
        </div>
        <div
            v-if="$slots.footer"
            class="px-4 py-2.5 border-t border-[var(--border-default)] bg-[var(--bg-sidebar)]"
        >
            <slot name="footer" />
        </div>
    </div>
</template>
