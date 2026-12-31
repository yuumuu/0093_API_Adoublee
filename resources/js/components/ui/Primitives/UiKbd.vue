<script setup lang="ts">
withDefaults(
    defineProps<{
        variant?: 'surface' | 'tooltip';
    }>(),
    {
        variant: 'surface',
    },
);
</script>

<template>
    <kbd
        class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 font-mono text-[10.5px] font-semibold rounded-[var(--radius-xs)] border leading-none select-none"
        :class="variant === 'tooltip'
            ? 'bg-[var(--tooltip-kbd-bg)] border-[var(--tooltip-kbd-bd)] text-[var(--tooltip-fg)]'
            : 'bg-[var(--bg-subtle)] border-[var(--border-default)] text-[var(--text-secondary)]'"
    >
        <slot />
    </kbd>
</template>
