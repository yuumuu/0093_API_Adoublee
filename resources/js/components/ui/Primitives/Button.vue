<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        variant?: 'primary' | 'secondary' | 'outline' | 'ghost' | 'danger';
        size?: 'xs' | 'sm' | 'md' | 'lg' | 'icon';
        type?: 'button' | 'submit' | 'reset';
        loading?: boolean;
        disabled?: boolean;
        block?: boolean;
    }>(),
    {
        variant: 'secondary',
        size: 'md',
        type: 'button',
        loading: false,
        disabled: false,
        block: false,
    },
);

const isDisabled = computed(() => props.disabled || props.loading);

const classes = computed(() => {
    const base =
        'inline-flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0 rounded-[var(--radius-sm)] font-medium transition select-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)] focus-visible:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed';

    const sizeClass = {
        xs: 'h-6 px-2 text-[11.5px]',
        sm: 'h-[var(--control-sm)] px-2.5 text-[12px]',
        md: 'h-[var(--control-md)] px-3.5 text-[13px]',
        lg: 'h-[var(--control-lg)] px-4 text-[14px]',
        icon: 'h-[var(--control-md)] w-[var(--control-md)] p-0 shrink-0',
    }[props.size];

    const variantClass = {
        primary: 'bg-[var(--btn-primary-bg)] text-[var(--btn-primary-fg)] hover:bg-[var(--btn-primary-hover)] font-semibold shadow-attio-xs',
        secondary: 'border border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-primary)] hover:bg-[var(--bg-hover)] hover:border-[var(--border-strong)] shadow-attio-xs',
        outline: 'border border-[var(--brand-accent-border)] bg-transparent text-[var(--link-fg)] hover:bg-[var(--brand-accent-soft)]',
        ghost: 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]',
        danger: 'border border-[var(--danger-border)] bg-[var(--danger-bg)] text-[var(--danger-fg)] hover:opacity-90 font-semibold',
    }[props.variant];

    return [base, sizeClass, variantClass, props.block ? 'w-full' : ''];
});
</script>

<template>
    <button
        :type="type"
        :disabled="isDisabled"
        :aria-busy="loading ? 'true' : undefined"
        :class="classes"
    >
        <!-- Spinner SVG murni tanpa dependensi eksternal -->
        <svg
            v-if="loading"
            class="w-3.5 h-3.5 animate-spin shrink-0"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
            aria-hidden="true"
        >
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z" />
        </svg>
        <slot v-else name="icon-left" />
        <slot />
        <slot name="icon-right" />
    </button>
</template>
