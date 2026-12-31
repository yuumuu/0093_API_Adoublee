<script setup lang="ts">
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    currentPage: number;
    totalPages: number;
    totalItems?: number;
}>();

const emit = defineEmits<{
    (e: 'update:currentPage', page: number): void;
}>();

const pages = computed(() => {
    const list: number[] = [];
    const max = Math.max(1, props.totalPages);
    const start = Math.max(1, props.currentPage - 2);
    const end = Math.min(max, props.currentPage + 2);
    for (let i = start; i <= end; i++) list.push(i);
    return list;
});

function goTo(page: number) {
    if (page < 1 || page > props.totalPages || page === props.currentPage) return;
    emit('update:currentPage', page);
}
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-2 text-[12px]">
        <span class="text-[var(--text-secondary)] tabular-nums">
            Halaman <strong class="text-[var(--text-primary)]">{{ currentPage }}</strong> dari {{ totalPages }}
            <template v-if="totalItems !== undefined"> · {{ totalItems }} data</template>
        </span>

        <div class="inline-flex items-center gap-1">
            <button
                type="button"
                :disabled="currentPage <= 1"
                aria-label="Halaman sebelumnya"
                class="h-[var(--control-sm)] w-[var(--control-sm)] grid place-items-center rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] disabled:opacity-40 disabled:cursor-not-allowed"
                @click="goTo(currentPage - 1)"
            >
                <ChevronLeft class="w-3.5 h-3.5" aria-hidden="true" />
            </button>

            <button
                v-for="p in pages"
                :key="p"
                type="button"
                class="h-[var(--control-sm)] min-w-[28px] px-2 rounded-[var(--radius-sm)] border text-[12px] tabular-nums transition"
                :class="p === currentPage
                    ? 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)] font-semibold'
                    : 'border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]'"
                @click="goTo(p)"
            >
                {{ p }}
            </button>

            <button
                type="button"
                :disabled="currentPage >= totalPages"
                aria-label="Halaman berikutnya"
                class="h-[var(--control-sm)] w-[var(--control-sm)] grid place-items-center rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] disabled:opacity-40 disabled:cursor-not-allowed"
                @click="goTo(currentPage + 1)"
            >
                <ChevronRight class="w-3.5 h-3.5" aria-hidden="true" />
            </button>
        </div>
    </div>
</template>
