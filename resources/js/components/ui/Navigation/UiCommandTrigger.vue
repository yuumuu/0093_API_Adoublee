<script setup lang="ts">
import UiKbd from '@/components/ui/Primitives/UiKbd.vue';
import { Search } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        placeholder?: string;
        keys?: string[];
    }>(),
    {
        placeholder: 'Cari menu atau transaksi...',
        keys: () => ['Ctrl', 'K'],
    },
);

const emit = defineEmits<{
    (e: 'trigger'): void;
}>();
</script>

<template>
    <button
        type="button"
        class="w-full h-[var(--control-md)] flex items-center justify-between gap-2 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] px-2.5 text-[12.5px] text-[var(--text-muted)] shadow-attio-xs hover:border-[var(--border-strong)] hover:text-[var(--text-secondary)] transition"
        @click="emit('trigger')"
    >
        <span class="inline-flex items-center gap-2 truncate">
            <Search class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
            <span class="truncate">{{ placeholder }}</span>
        </span>
        <span class="inline-flex items-center gap-0.5 shrink-0">
            <UiKbd v-for="key in keys" :key="key">{{ key }}</UiKbd>
        </span>
    </button>
</template>
