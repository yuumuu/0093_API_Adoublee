<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        variant?: 'neutral' | 'brand' | 'info' | 'success' | 'warning' | 'danger';
        size?: 'sm' | 'md';
        dot?: boolean;
    }>(),
    {
        variant: 'neutral',
        size: 'sm',
        dot: false,
    },
);

const toneClass = computed(() => ({
    neutral: 'border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-secondary)]',
    brand: 'border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)]',
    info: 'border-[var(--info-border)] bg-[var(--info-bg)] text-[var(--info-fg)]',
    success: 'border-[var(--success-border)] bg-[var(--success-bg)] text-[var(--success-fg)]',
    warning: 'border-[var(--warn-border)] bg-[var(--warn-bg)] text-[var(--warn-fg)]',
    danger: 'border-[var(--danger-border)] bg-[var(--danger-bg)] text-[var(--danger-fg)]',
}[props.variant]));

const dotClass = computed(() => ({
    neutral: 'bg-[var(--text-muted)]',
    brand: 'bg-[var(--brand-accent)]',
    info: 'bg-blue-500',
    success: 'bg-emerald-500',
    warning: 'bg-amber-500',
    danger: 'bg-rose-500',
}[props.variant]));
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] border font-medium whitespace-nowrap"
        :class="[toneClass, size === 'md' ? 'px-2.5 py-1 text-[12px]' : 'px-2 py-0.5 text-[11px]']"
    >
        <span v-if="dot" class="w-1.5 h-1.5 rounded-full shrink-0" :class="dotClass" aria-hidden="true" />
        <slot />
    </span>
</template>
