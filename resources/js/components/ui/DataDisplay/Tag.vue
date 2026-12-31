<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        variant?: 'neutral' | 'brand' | 'info' | 'success' | 'warning' | 'danger';
        size?: 'sm' | 'md';
        dot?: boolean;
        removable?: boolean;
        disabled?: boolean;
    }>(),
    {
        variant: 'neutral',
        size: 'sm',
        dot: false,
        removable: false,
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'remove'): void;
}>();

const toneClass = computed(() => ({
    neutral: 'border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-primary)]',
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
        class="inline-flex items-center gap-1.5 rounded-full border font-medium whitespace-nowrap transition"
        :class="[
            toneClass,
            size === 'md' ? 'px-3 py-1 text-[12px]' : 'px-2.5 py-0.5 text-[11.5px]',
            disabled ? 'opacity-50' : '',
        ]"
    >
        <span v-if="dot" class="w-1.5 h-1.5 rounded-full shrink-0" :class="dotClass" aria-hidden="true" />
        <slot />
        <button
            v-if="removable"
            type="button"
            :disabled="disabled"
            aria-label="Hapus tag"
            class="inline-flex items-center justify-center rounded-full p-0.5 -mr-1 hover:bg-black/10 dark:hover:bg-white/15 focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-[var(--brand-accent)] disabled:cursor-not-allowed"
            @click="emit('remove')"
        >
            <X class="w-3 h-3" aria-hidden="true" />
        </button>
    </span>
</template>
