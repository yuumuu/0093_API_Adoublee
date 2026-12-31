<script setup lang="ts">
import { computed, ref } from 'vue';

export interface BarChartSeries {
    name: string;
    data: number[];
    color?: string;
}

const DEFAULT_COLORS = ['#10b981', '#f43f5e', '#266df0', '#f59e0b'];

const props = withDefaults(
    defineProps<{
        categories: string[];
        series: BarChartSeries[];
        height?: number;
        formatValue?: (val: number) => string;
        formatAxis?: (val: number) => string;
        showNetDiff?: boolean;
        emptyText?: string;
    }>(),
    {
        height: 210,
        formatValue: (val: number) => val.toLocaleString('id-ID'),
        formatAxis: (val: number) => val.toLocaleString('id-ID'),
        showNetDiff: false,
        emptyText: 'Belum ada data grafik untuk ditampilkan.',
    },
);

const hoveredIndex = ref<number | null>(null);

const hasData = computed(() => props.categories.length > 0 && props.series.length > 0);

const maxVal = computed(() => {
    let max = 0;
    for (const s of props.series) {
        for (const v of s.data) {
            if (Number.isFinite(v) && v > max) max = v;
        }
    }
    return max > 0 ? max * 1.08 : 1;
});

const gridTicks = computed(() => {
    const steps = 4;
    const ticks = [];
    for (let i = steps; i >= 0; i--) {
        const val = (maxVal.value * i) / steps;
        ticks.push({
            pct: (i / steps) * 100,
            label: props.formatAxis(Math.round(val)),
        });
    }
    return ticks;
});

const coloredSeries = computed(() =>
    props.series.map((s, idx) => ({
        ...s,
        color: s.color ?? DEFAULT_COLORS[idx % DEFAULT_COLORS.length],
    })),
);

function barHeightPct(val: number): string {
    if (!Number.isFinite(val) || val <= 0) return '0%';
    return `${Math.max(2, Math.min(100, (val / maxVal.value) * 100))}%`;
}

const hoveredNetDiff = computed(() => {
    if (!props.showNetDiff || hoveredIndex.value === null || coloredSeries.value.length < 2) return null;
    const a = coloredSeries.value[0].data[hoveredIndex.value] ?? 0;
    const b = coloredSeries.value[1].data[hoveredIndex.value] ?? 0;
    return a - b;
});

const tooltipLeftPct = computed(() => {
    if (hoveredIndex.value === null || props.categories.length === 0) return 50;
    return ((hoveredIndex.value + 0.5) / props.categories.length) * 100;
});
</script>

<template>
    <div class="w-full">
        <div v-if="!hasData" class="py-8 text-center text-[12.5px] text-[var(--text-muted)]">
            {{ emptyText }}
        </div>

        <div v-else class="space-y-3">
            <!-- Legend -->
            <div class="flex flex-wrap items-center gap-4 text-[11.5px] text-[var(--text-secondary)]">
                <span v-for="s in coloredSeries" :key="s.name" class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-sm shrink-0" :style="{ backgroundColor: s.color }" aria-hidden="true" />
                    <span>{{ s.name }}</span>
                </span>
            </div>

            <div class="flex gap-2">
                <!-- Y-Axis Labels -->
                <div
                    class="shrink-0 w-14 flex flex-col justify-between text-right text-[10.5px] text-[var(--text-muted)] font-sans tabular-nums pb-7 select-none"
                    :style="{ height: `${height + 28}px` }"
                >
                    <span v-for="(tick, idx) in gridTicks" :key="`y-${idx}`" class="leading-none">
                        {{ tick.label }}
                    </span>
                </div>

                <!-- Plot Area -->
                <div class="relative flex-1 min-w-0" @mouseleave="hoveredIndex = null">
                    <div class="relative w-full" :style="{ height: `${height}px` }">
                        <!-- Gridlines -->
                        <div class="pointer-events-none absolute inset-0 flex flex-col justify-between">
                            <div
                                v-for="(_, idx) in gridTicks"
                                :key="`gl-${idx}`"
                                class="w-full border-b"
                                :class="idx === gridTicks.length - 1 ? 'border-[var(--border-default)]' : 'border-dashed border-[var(--border-subtle)]'"
                            />
                        </div>

                        <!-- Grouped Columns -->
                        <div class="relative z-[1] h-full flex items-end gap-1 sm:gap-2 px-1">
                            <button
                                v-for="(cat, cIdx) in categories"
                                :key="`c-${cIdx}`"
                                type="button"
                                class="flex-1 h-full flex items-end justify-center gap-1 rounded-t-[var(--radius-sm)] transition-colors px-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]"
                                :class="hoveredIndex === cIdx ? 'bg-[var(--bg-hover)]' : ''"
                                :aria-label="`${cat}: ${coloredSeries.map((s) => `${s.name} ${formatValue(s.data[cIdx] ?? 0)}`).join(', ')}`"
                                @mouseenter="hoveredIndex = cIdx"
                                @focus="hoveredIndex = cIdx"
                                @blur="hoveredIndex = null"
                            >
                                <div
                                    v-for="(s, sIdx) in coloredSeries"
                                    :key="`b-${cIdx}-${sIdx}`"
                                    class="flex-1 max-w-[26px] rounded-t-[4px] transition-all duration-200"
                                    :class="hoveredIndex !== null && hoveredIndex !== cIdx ? 'opacity-50' : 'opacity-90'"
                                    :style="{
                                        height: barHeightPct(s.data[cIdx] ?? 0),
                                        backgroundColor: s.color,
                                    }"
                                />
                            </button>
                        </div>

                        <!-- Floating Tooltip -->
                        <div
                            v-if="hoveredIndex !== null"
                            class="pointer-events-none absolute top-1 z-20 min-w-[165px] rounded-[var(--radius-md)] border border-[var(--border-strong)] bg-[var(--tooltip-bg)] text-[var(--tooltip-fg)] px-2.5 py-2 text-[11px] shadow-md transition-[left] duration-75 space-y-1"
                            :style="{
                                left: `${tooltipLeftPct}%`,
                                transform: tooltipLeftPct > 65 ? 'translateX(-100%)' : tooltipLeftPct < 25 ? 'translateX(0%)' : 'translateX(-50%)',
                            }"
                        >
                            <div class="font-semibold text-[var(--tooltip-muted)] truncate">
                                {{ categories[hoveredIndex] }}
                            </div>
                            <div
                                v-for="s in coloredSeries"
                                :key="`bt-${s.name}`"
                                class="flex items-center justify-between gap-3 font-sans tabular-nums"
                            >
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-sm shrink-0" :style="{ backgroundColor: s.color }" />
                                    <span>{{ s.name }}</span>
                                </span>
                                <span class="font-semibold">{{ formatValue(s.data[hoveredIndex] ?? 0) }}</span>
                            </div>
                            <div
                                v-if="hoveredNetDiff !== null"
                                class="pt-1 mt-1 border-t border-white/15 flex items-center justify-between gap-3 font-sans tabular-nums"
                            >
                                <span class="text-[var(--tooltip-muted)]">Selisih</span>
                                <span class="font-semibold">
                                    {{ hoveredNetDiff >= 0 ? '+' : '-' }}{{ formatValue(Math.abs(hoveredNetDiff)) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- X-Axis Category Labels -->
                    <div class="flex gap-1 sm:gap-2 px-1 pt-2 h-7">
                        <div
                            v-for="(cat, cIdx) in categories"
                            :key="`xl-${cIdx}`"
                            class="flex-1 text-center text-[11px] text-[var(--text-secondary)] truncate leading-tight"
                            :class="hoveredIndex === cIdx ? 'font-semibold text-[var(--text-primary)]' : ''"
                            :title="cat"
                        >
                            {{ cat }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
