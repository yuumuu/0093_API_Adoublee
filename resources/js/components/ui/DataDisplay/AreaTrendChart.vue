<script setup lang="ts">
import { computed, ref, useId } from 'vue';

export interface AreaChartSeries {
    name: string;
    data: number[];
    color?: string;
    fill?: boolean;
}

const DEFAULT_COLORS = ['#266df0', '#10b981', '#f43f5e', '#f59e0b'];

const props = withDefaults(
    defineProps<{
        labels: string[];
        series: AreaChartSeries[];
        height?: number;
        formatValue?: (val: number) => string;
        formatAxis?: (val: number) => string;
        emptyText?: string;
        showLegend?: boolean;
    }>(),
    {
        height: 190,
        formatValue: (val: number) => val.toLocaleString('id-ID'),
        formatAxis: (val: number) => val.toLocaleString('id-ID'),
        emptyText: 'Belum ada data tren untuk ditampilkan.',
        showLegend: true,
    },
);

const uid = `area-${useId().replace(/[^a-zA-Z0-9_-]/g, '')}`;
const hoveredIndex = ref<number | null>(null);

const SVG_W = 640;
const PAD_LEFT = 64;
const PAD_RIGHT = 18;
const PAD_TOP = 16;
const PAD_BOTTOM = 28;

const hasData = computed(() => props.labels.length > 0 && props.series.some((s) => s.data.length > 0));

const bounds = computed(() => {
    let min = Infinity;
    let max = -Infinity;
    for (const s of props.series) {
        for (const v of s.data) {
            if (!Number.isFinite(v)) continue;
            if (v < min) min = v;
            if (v > max) max = v;
        }
    }
    if (!Number.isFinite(min) || !Number.isFinite(max)) {
        return { min: 0, max: 100 };
    }
    if (min > 0) min = 0;
    if (min === max) {
        const pad = Math.abs(max) > 0 ? Math.abs(max) * 0.2 : 10;
        return { min: min - pad, max: max + pad };
    }
    const pad = (max - min) * 0.1;
    return {
        min: min < 0 ? min - pad : 0,
        max: max + pad,
    };
});

const plotW = computed(() => SVG_W - PAD_LEFT - PAD_RIGHT);
const plotH = computed(() => Math.max(80, props.height - PAD_TOP - PAD_BOTTOM));

function xFor(idx: number): number {
    if (props.labels.length <= 1) return PAD_LEFT + plotW.value / 2;
    return PAD_LEFT + (idx / (props.labels.length - 1)) * plotW.value;
}

function yFor(val: number): number {
    const range = bounds.value.max - bounds.value.min || 1;
    return PAD_TOP + plotH.value - ((val - bounds.value.min) / range) * plotH.value;
}

const zeroY = computed(() => {
    if (bounds.value.min < 0 && bounds.value.max > 0) return yFor(0);
    return null;
});

const gridLines = computed(() => {
    const count = 4;
    const range = bounds.value.max - bounds.value.min;
    const lines = [];
    for (let i = 0; i <= count; i++) {
        const value = bounds.value.min + (range * i) / count;
        lines.push({
            y: yFor(value),
            label: props.formatAxis(Math.round(value)),
        });
    }
    return lines;
});

const renderedSeries = computed(() =>
    props.series.map((s, idx) => {
        const color = s.color ?? DEFAULT_COLORS[idx % DEFAULT_COLORS.length];
        const points = props.labels.map((label, pIdx) => {
            const val = Number.isFinite(s.data[pIdx]) ? s.data[pIdx] : 0;
            return { x: xFor(pIdx), y: yFor(val), value: val, label };
        });
        const linePath = points
            .map((pt, pIdx) => `${pIdx === 0 ? 'M' : 'L'} ${pt.x.toFixed(1)} ${pt.y.toFixed(1)}`)
            .join(' ');
        const baselineY = zeroY.value ?? PAD_TOP + plotH.value;
        const areaPath =
            points.length > 0
                ? `${linePath} L ${points[points.length - 1].x.toFixed(1)} ${baselineY.toFixed(1)} L ${points[0].x.toFixed(1)} ${baselineY.toFixed(1)} Z`
                : '';

        return {
            name: s.name,
            color,
            fill: s.fill !== false,
            points,
            linePath,
            areaPath,
            gradId: `${uid}-grad-${idx}`,
        };
    }),
);

const labelStride = computed(() => {
    if (props.labels.length <= 7) return 1;
    return Math.ceil(props.labels.length / 6);
});

const tooltipLeftPct = computed(() => {
    if (hoveredIndex.value === null) return 0;
    return (xFor(hoveredIndex.value) / SVG_W) * 100;
});

const hitWidth = computed(() => {
    if (props.labels.length <= 1) return plotW.value;
    return plotW.value / (props.labels.length - 1);
});
</script>

<template>
    <div class="w-full">
        <div v-if="!hasData" class="py-8 text-center text-[12.5px] text-[var(--text-muted)]">
            {{ emptyText }}
        </div>

        <div v-else class="space-y-2">
            <div v-if="showLegend && series.length > 1" class="flex flex-wrap items-center gap-3 text-[11.5px] text-[var(--text-secondary)]">
                <span v-for="s in renderedSeries" :key="s.name" class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ backgroundColor: s.color }" aria-hidden="true" />
                    <span>{{ s.name }}</span>
                </span>
            </div>

            <div class="relative w-full" @mouseleave="hoveredIndex = null">
                <svg
                    :viewBox="`0 0 ${SVG_W} ${height}`"
                    class="w-full h-auto block overflow-visible"
                    role="img"
                    aria-label="Grafik tren area"
                >
                    <defs>
                        <linearGradient
                            v-for="s in renderedSeries"
                            :id="s.gradId"
                            :key="s.gradId"
                            x1="0"
                            y1="0"
                            x2="0"
                            y2="1"
                        >
                            <stop offset="0%" :stop-color="s.color" stop-opacity="0.24" />
                            <stop offset="100%" :stop-color="s.color" stop-opacity="0.01" />
                        </linearGradient>
                    </defs>

                    <!-- Gridlines & Y Axis -->
                    <g v-for="(line, i) in gridLines" :key="`g-${i}`">
                        <line
                            :x1="PAD_LEFT"
                            :x2="SVG_W - PAD_RIGHT"
                            :y1="line.y"
                            :y2="line.y"
                            stroke="var(--border-subtle)"
                            stroke-dasharray="3 3"
                            stroke-width="1"
                        />
                        <text
                            :x="PAD_LEFT - 8"
                            :y="line.y + 4"
                            text-anchor="end"
                            fill="var(--text-muted)"
                            font-size="10.5"
                            class="font-sans tabular-nums"
                        >
                            {{ line.label }}
                        </text>
                    </g>

                    <!-- Zero Baseline -->
                    <line
                        v-if="zeroY !== null"
                        :x1="PAD_LEFT"
                        :x2="SVG_W - PAD_RIGHT"
                        :y1="zeroY"
                        :y2="zeroY"
                        stroke="var(--border-strong)"
                        stroke-dasharray="5 3"
                        stroke-width="1.2"
                    />

                    <!-- Area Fills & Lines -->
                    <g v-for="s in renderedSeries" :key="`s-${s.name}`">
                        <path v-if="s.fill && s.areaPath" :d="s.areaPath" :fill="`url(#${s.gradId})`" />
                        <path
                            v-if="s.linePath"
                            :d="s.linePath"
                            fill="none"
                            :stroke="s.color"
                            stroke-width="2.2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </g>

                    <!-- Hover Crosshair -->
                    <line
                        v-if="hoveredIndex !== null"
                        :x1="xFor(hoveredIndex)"
                        :x2="xFor(hoveredIndex)"
                        :y1="PAD_TOP"
                        :y2="PAD_TOP + plotH"
                        stroke="var(--border-strong)"
                        stroke-dasharray="3 3"
                        stroke-width="1"
                    />

                    <!-- Hover Points -->
                    <g v-if="hoveredIndex !== null">
                        <circle
                            v-for="s in renderedSeries"
                            :key="`dot-${s.name}`"
                            :cx="s.points[hoveredIndex]?.x"
                            :cy="s.points[hoveredIndex]?.y"
                            r="4.5"
                            :fill="s.color"
                            stroke="var(--bg-surface)"
                            stroke-width="2"
                        />
                    </g>

                    <!-- X Axis Labels -->
                    <g v-for="(label, idx) in labels" :key="`xl-${idx}`">
                        <text
                            v-if="idx % labelStride === 0 || idx === labels.length - 1"
                            :x="xFor(idx)"
                            :y="height - 8"
                            text-anchor="middle"
                            fill="var(--text-muted)"
                            font-size="10.5"
                            class="font-sans tabular-nums"
                        >
                            {{ label }}
                        </text>
                    </g>

                    <!-- Invisible Hit Zones for Smooth Hover -->
                    <rect
                        v-for="(_, idx) in labels"
                        :key="`hit-${idx}`"
                        :x="xFor(idx) - hitWidth / 2"
                        :y="PAD_TOP"
                        :width="hitWidth"
                        :height="plotH + PAD_BOTTOM"
                        fill="transparent"
                        class="cursor-pointer"
                        @mouseenter="hoveredIndex = idx"
                    />
                </svg>

                <!-- Floating Tooltip -->
                <div
                    v-if="hoveredIndex !== null"
                    class="pointer-events-none absolute top-1 z-10 min-w-[140px] rounded-[var(--radius-md)] border border-[var(--border-strong)] bg-[var(--tooltip-bg)] text-[var(--tooltip-fg)] px-2.5 py-1.5 text-[11px] shadow-md transition-[left] duration-75"
                    :style="{
                        left: `${tooltipLeftPct}%`,
                        transform: tooltipLeftPct > 65 ? 'translateX(-105%)' : tooltipLeftPct < 20 ? 'translateX(5%)' : 'translateX(-50%)',
                    }"
                >
                    <div class="font-semibold mb-1 text-[var(--tooltip-muted)] font-sans tabular-nums">
                        {{ labels[hoveredIndex] }}
                    </div>
                    <div
                        v-for="s in renderedSeries"
                        :key="`tt-${s.name}`"
                        class="flex items-center justify-between gap-3 font-sans tabular-nums"
                    >
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full shrink-0" :style="{ backgroundColor: s.color }" />
                            <span>{{ s.name }}</span>
                        </span>
                        <span class="font-semibold">{{ formatValue(s.points[hoveredIndex]?.value ?? 0) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
