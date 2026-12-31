<script setup lang="ts">
withDefaults(
    defineProps<{
        variant?: 'text' | 'title' | 'card' | 'row' | 'avatar';
        lines?: number;
    }>(),
    {
        variant: 'text',
        lines: 2,
    },
);
</script>

<template>
    <div v-if="variant === 'avatar'" class="w-9 h-9 rounded-full bg-[var(--bg-active)] animate-pulse" aria-hidden="true" />
    <div v-else-if="variant === 'title'" class="h-5 w-48 rounded-[var(--radius-xs)] bg-[var(--bg-active)] animate-pulse" aria-hidden="true" />
    <div v-else-if="variant === 'card'" class="h-24 w-full rounded-[var(--radius-lg)] border border-[var(--border-subtle)] bg-[var(--bg-subtle)] animate-pulse" aria-hidden="true" />
    <div v-else-if="variant === 'row'" class="h-9 w-full rounded-[var(--radius-sm)] bg-[var(--bg-subtle)] animate-pulse" aria-hidden="true" />
    <div v-else class="space-y-2" aria-hidden="true">
        <div
            v-for="n in lines"
            :key="n"
            class="h-3.5 rounded-[var(--radius-xs)] bg-[var(--bg-active)] animate-pulse"
            :class="n === lines ? 'w-2/3' : 'w-full'"
        />
    </div>
</template>
