<script setup lang="ts">
import { Star } from 'lucide-vue-next';
import { computed } from 'vue';
import StarRatingInput from './StarRatingInput.vue';

export interface RatingDistributionItem {
    stars: 1 | 2 | 3 | 4 | 5;
    count: number;
}

const props = withDefaults(
    defineProps<{
        distribution: RatingDistributionItem[];
        average?: number;
        totalReviews?: number;
        interactive?: boolean;
        activeStar?: number | null;
    }>(),
    {
        interactive: false,
        activeStar: null,
    },
);

const emit = defineEmits<{
    (e: 'select-star', stars: number | null): void;
}>();

const countMap = computed(() => {
    const map: Record<number, number> = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 };
    for (const item of props.distribution) {
        map[item.stars] = Math.max(0, item.count);
    }
    return map;
});

const computedTotal = computed(() => {
    if (props.totalReviews !== undefined) return props.totalReviews;
    return [1, 2, 3, 4, 5].reduce((sum, s) => sum + (countMap.value[s] ?? 0), 0);
});

const computedAverage = computed(() => {
    if (props.average !== undefined) return props.average;
    if (computedTotal.value <= 0) return 0;
    const weighted = [1, 2, 3, 4, 5].reduce((sum, s) => sum + s * (countMap.value[s] ?? 0), 0);
    return Math.round((weighted / computedTotal.value) * 10) / 10;
});

const formattedAverage = computed(() =>
    computedAverage.value.toLocaleString('id-ID', {
        minimumFractionDigits: 1,
        maximumFractionDigits: 1,
    }),
);

const rows = computed(() =>
    ([5, 4, 3, 2, 1] as const).map((stars) => {
        const count = countMap.value[stars] ?? 0;
        const percent = computedTotal.value > 0 ? Math.round((count / computedTotal.value) * 100) : 0;
        return { stars, count, percent };
    }),
);

function onRowClick(stars: number) {
    if (!props.interactive) return;
    emit('select-star', props.activeStar === stars ? null : stars);
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 flex flex-col sm:flex-row items-stretch sm:items-center gap-5">
        <!-- Ringkasan Rata-rata -->
        <div class="flex flex-col items-center justify-center sm:w-40 shrink-0 sm:border-r sm:border-[var(--border-subtle)] sm:pr-5 gap-1.5">
            <div class="text-4xl font-bold tracking-tight text-[var(--text-primary)] font-sans tabular-nums leading-none">
                {{ formattedAverage }}
            </div>
            <StarRatingInput :model-value="computedAverage" readonly :show-value="false" size="sm" />
            <div class="text-[12px] text-[var(--text-secondary)] font-sans tabular-nums">
                {{ computedTotal.toLocaleString('id-ID') }} ulasan
            </div>
        </div>

        <!-- Distribusi Bintang 5 -> 1 -->
        <div class="flex-1 min-w-0 space-y-1.5">
            <component
                :is="interactive ? 'button' : 'div'"
                v-for="row in rows"
                :key="row.stars"
                :type="interactive ? 'button' : undefined"
                :aria-pressed="interactive ? activeStar === row.stars : undefined"
                class="w-full flex items-center gap-2.5 text-[12px] rounded-[var(--radius-xs)] px-1.5 py-0.5 transition"
                :class="[
                    interactive ? 'cursor-pointer hover:bg-[var(--bg-hover)]' : '',
                    interactive && activeStar === row.stars ? 'bg-[var(--brand-accent-soft)] ring-1 ring-[var(--brand-accent-border)]' : '',
                ]"
                @click="onRowClick(row.stars)"
            >
                <span class="inline-flex items-center gap-1 w-8 shrink-0 font-medium text-[var(--text-primary)] font-sans tabular-nums">
                    <span>{{ row.stars }}</span>
                    <Star class="w-3.5 h-3.5 text-amber-400 fill-amber-400" aria-hidden="true" />
                </span>

                <div class="flex-1 h-2 rounded-full bg-[var(--bg-subtle)] overflow-hidden">
                    <div
                        class="h-full rounded-full bg-amber-400 transition-all duration-200"
                        :style="{ width: `${row.percent}%` }"
                    />
                </div>

                <span class="w-9 text-right text-[var(--text-secondary)] font-sans tabular-nums shrink-0">
                    {{ row.percent }}%
                </span>
                <span class="w-9 text-right text-[var(--text-muted)] font-sans tabular-nums shrink-0">
                    ({{ row.count }})
                </span>
            </component>
        </div>
    </div>
</template>
