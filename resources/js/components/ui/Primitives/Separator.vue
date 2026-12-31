<script setup lang="ts">
withDefaults(
    defineProps<{
        label?: string;
        orientation?: 'horizontal' | 'vertical';
        dashed?: boolean;
    }>(),
    {
        label: undefined,
        orientation: 'horizontal',
        dashed: false,
    },
);
</script>

<template>
    <div
        v-if="orientation === 'vertical'"
        role="separator"
        aria-orientation="vertical"
        class="inline-block w-px h-5 align-middle"
        :class="dashed ? 'border-l border-dashed border-[var(--border-strong)]' : 'bg-[var(--border-default)]'"
    />
    <div v-else-if="label" role="separator" class="flex items-center gap-3 text-[11.5px] font-medium text-[var(--text-muted)]">
        <span class="flex-1" :class="dashed ? 'border-t border-dashed border-[var(--border-strong)]' : 'h-px bg-[var(--border-default)]'" />
        <span>{{ label }}</span>
        <span class="flex-1" :class="dashed ? 'border-t border-dashed border-[var(--border-strong)]' : 'h-px bg-[var(--border-default)]'" />
    </div>
    <hr
        v-else
        role="separator"
        class="border-0"
        :class="dashed ? 'border-t border-dashed border-[var(--border-strong)]' : 'h-px bg-[var(--border-default)]'"
    />
</template>
