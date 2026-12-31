<script setup lang="ts">
withDefaults(
    defineProps<{
        density?: 'compact' | 'comfortable';
    }>(),
    {
        density: 'compact',
    },
);
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] overflow-hidden bg-[var(--bg-canvas)]">
        <div class="overflow-x-auto">
            <table class="attio-grid" :class="density === 'comfortable' ? 'density-comfortable' : ''">
                <thead v-if="$slots.head">
                    <slot name="head" />
                </thead>
                <tbody>
                    <slot />
                </tbody>
            </table>
        </div>
        <div
            v-if="$slots.footer"
            class="min-h-[36px] flex flex-wrap items-center justify-between gap-2 px-3 py-1.5 border-t border-[var(--border-strong)] bg-[var(--bg-sidebar)] text-[12px]"
        >
            <slot name="footer" />
        </div>
    </div>
</template>
