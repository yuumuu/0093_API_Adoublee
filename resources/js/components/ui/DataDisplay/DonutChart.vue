<script setup lang="ts">
import { computed, ref } from 'vue';

export interface DonutChartItem {
    label: string;
    value: number;
    color?: string;
    sublabel?: string;
}

const DEFAULT_PALETTE = [
    '#266df0',
    '#10b981',
    '#f43f5e',
    '#f59e0b',
    '#8b5cf6',
    '#06b6d4',
    '#64748b',
];

const props = withDefaults(
    defineProps<{
        items: DonutChartItem[];
        centerLabel?: string;
        centerValue?: string;
        size?: number;
        thickness?: number;
        formatValue?: (val: number) => string;
        emptyText?: string;
        showLegend?: boolean;
    }>(),
    {
        centerLabel: 'Total',
        size: 160,
        thickness: 22,
        formatValue: (val: number) => val.toLocaleString('id-ID'),
        emptyText: 'Belum ada data untuk ditampilkan.',
        showLegend: true,
    },
);

const hoveredIndex = ref<number | null>(null);

const cleanItems = computed(() =>
    props.items
        .filter((item) => Number.isFinite(item.value) && item.value > 0)
        .map((item, idx) => ({
            ...item,
            color: item.color ?? DEFAULT_PALETTE[idx % DEFAULT_PALETTE.length],
        })),
);

const total = computed(() => cleanItems.value.reduce((sum, item) => sum + item.value, 0));

const radius = computed(() => Math.max(12, (props.size - props.thickness) / 2));
const circumference = computed(() => 2 * Math.PI * radius.value);
const centerCoord = computed(() => props.size / 2);

const segments = computed(() => {
    if (total.value <= 0) return [];
    let offset = 0;
    return cleanItems.value.map((item, idx) => {
        const ratio = item.value / total.value;
        const length = ratio * circumference.value;
        const gap = cleanItems.value.length > 1 ? Math.min(2, length * 0.08) : 0;
        const seg = {
            ...item,
            idx,
            pct: Math.round(ratio * 1000) / 10,
            dashArray: `${Math.max(0.5, length - gap)} ${circumference.value}`,
            dashOffset: -offset,
        };
        offset += length;
        return seg;
    });
});

const activeSegment = computed(() =>
    hoveredIndex.value !== null ? segments.value[hoveredIndex.value] ?? null : null,
);

const displayCenterLabel = computed(() =>
    activeSegment.value ? activeSegment.value.label : props.centerLabel,
);

const displayCenterValue = computed(() => {
    if (activeSegment.value) return props.formatValue(activeSegment.value.value);
    if (props.centerValue !== undefined) return props.centerValue;
    return props.formatValue(total.value);
});

const displayCenterSub = computed(() => {
    if (activeSegment.value) {
        const pctText = activeSegment.value.pct.toLocaleString('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 1,
        });
        return `${pctText}% dari total`;
    }
    return '';
});
</script>

<template>
    <div class="w-full">
        <div
            v-if="cleanItems.length === 0"
            class="py-8 text-center text-[12.5px] text-[var(--text-muted)]"
        >
            {{ emptyText }}
        </div>

        <div
            v-else
            class="flex flex-wrap items-center justify-center gap-5"
            :class="showLegend ? 'sm:flex-nowrap sm:justify-start' : ''"
        >
            <div
                class="relative shrink-0"
                :style="{ width: `${size}px`, height: `${size}px` }"
                @mouseleave="hoveredIndex = null"
            >
                <svg
                    :width="size"
                    :height="size"
                    :viewBox="`0 0 ${size} ${size}`"
                    role="img"
                    :aria-label="`Grafik donat ${centerLabel}`"
                    class="-rotate-90"
                >
                    <circle
                        :cx="centerCoord"
                        :cy="centerCoord"
                        :r="radius"
                        fill="none"
                        stroke="var(--bg-subtle)"
                        :stroke-width="thickness"
                    />
                    <circle
                        v-for="seg in segments"
                        :key="`${seg.label}-${seg.idx}`"
                        :cx="centerCoord"
                        :cy="centerCoord"
                        :r="radius"
                        fill="none"
                        :stroke="seg.color"
                        :stroke-width="hoveredIndex === seg.idx ? thickness + 3 : thickness"
                        :stroke-dasharray="seg.dashArray"
                        :stroke-dashoffset="seg.dashOffset"
                        stroke-linecap="butt"
                        tabindex="0"
                        role="button"
                        :aria-label="`${seg.label}: ${formatValue(seg.value)} (${seg.pct}%)`"
                        class="transition-all duration-200 cursor-pointer focus:outline-none"
                        :class="hoveredIndex !== null && hoveredIndex !== seg.idx ? 'opacity-35' : 'opacity-100'"
                        @mouseenter="hoveredIndex = seg.idx"
                        @focus="hoveredIndex = seg.idx"
                        @blur="hoveredIndex = null"
                    />
                </svg>

                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center px-4">
                    <span class="text-[10.5px] font-medium text-[var(--text-muted)] line-clamp-1 max-w-full">
                        {{ displayCenterLabel }}
                    </span>
                    <span class="text-[13.5px] font-semibold font-sans tabular-nums text-[var(--text-primary)] leading-tight max-w-full truncate">
                        {{ displayCenterValue }}
                    </span>
                    <span v-if="displayCenterSub" class="text-[10px] font-sans tabular-nums text-[var(--text-secondary)]">
                        {{ displayCenterSub }}
                    </span>
                </div>
            </div>

            <div v-if="showLegend" class="flex-1 min-w-[160px] space-y-1.5 w-full">
                <button
                    v-for="seg in segments"
                    :key="`leg-${seg.label}-${seg.idx}`"
                    type="button"
                    class="w-full flex items-center justify-between gap-2.5 rounded-[var(--radius-sm)] px-2 py-1 text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]"
                    :class="hoveredIndex === seg.idx ? 'bg-[var(--bg-hover)]' : 'hover:bg-[var(--bg-hover)]'"
                    @mouseenter="hoveredIndex = seg.idx"
                    @mouseleave="hoveredIndex = null"
                    @focus="hoveredIndex = seg.idx"
                    @blur="hoveredIndex = null"
                >
                    <span class="flex items-center gap-2 min-w-0">
                        <span
                            class="w-2.5 h-2.5 rounded-full shrink-0 transition-transform duration-150"
                            :class="hoveredIndex === seg.idx ? 'scale-125' : ''"
                            :style="{ backgroundColor: seg.color }"
                            aria-hidden="true"
                        />
                        <span class="min-w-0">
                            <span class="block text-[12px] font-medium text-[var(--text-primary)] truncate">
                                {{ seg.label }}
                            </span>
                            <span v-if="seg.sublabel" class="block text-[10.5px] text-[var(--text-muted)] truncate">
                                {{ seg.sublabel }}
                            </span>
                        </span>
                    </span>
                    <span class="text-right shrink-0 font-sans tabular-nums">
                        <span class="block text-[12px] font-semibold text-[var(--text-primary)]">
                            {{ seg.pct.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 1 }) }}%
                        </span>
                        <span class="block text-[10.5px] text-[var(--text-muted)]">
                            {{ formatValue(seg.value) }}
                        </span>
                    </span>
                </button>
            </div>
        </div>
    </div>
</template>
