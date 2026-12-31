<script setup lang="ts">
import type { AppIconName } from '@/components/iconRegistry';
import UiSkeleton from '@/components/ui/Feedback/UiSkeleton.vue';
import StickerIcon from '@/components/ui/Primitives/StickerIcon.vue';
import { Minus, TrendingDown, TrendingUp } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

export type StatCardTone = 'brand' | 'success' | 'danger' | 'warning' | 'neutral';

const props = withDefaults(
    defineProps<{
        title: string;
        value: string | number;
        numericValue?: number;
        formatNumeric?: (val: number) => string;
        subtitle?: string;
        trend?: number;
        trendLabel?: string;
        invertTrend?: boolean;
        sparkline?: number[];
        tone?: StatCardTone;
        loading?: boolean;
        sticker?: AppIconName;
    }>(),
    {
        invertTrend: false,
        sparkline: () => [],
        tone: 'brand',
        loading: false,
    },
);

const animatedNumeric = ref<number>(props.numericValue ?? 0);
let rafId: number | null = null;

function stopAnimation() {
    if (rafId !== null && typeof window !== 'undefined' && typeof window.cancelAnimationFrame === 'function') {
        window.cancelAnimationFrame(rafId);
        rafId = null;
    }
}

watch(
    () => props.numericValue,
    (nextVal) => {
        stopAnimation();
        if (nextVal === undefined || !Number.isFinite(nextVal)) return;

        const canAnimate =
            typeof window !== 'undefined' &&
            typeof window.requestAnimationFrame === 'function' &&
            !window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

        if (!canAnimate) {
            animatedNumeric.value = nextVal;
            return;
        }

        const startVal = animatedNumeric.value;
        const delta = nextVal - startVal;
        if (Math.abs(delta) < 0.01) {
            animatedNumeric.value = nextVal;
            return;
        }

        const duration = 420;
        const startTime = typeof performance !== 'undefined' ? performance.now() : Date.now();

        const tick = (now: number) => {
            const elapsed = now - startTime;
            const progress = Math.min(1, Math.max(0, elapsed / duration));
            const eased = 1 - Math.pow(1 - progress, 3);
            animatedNumeric.value = startVal + delta * eased;

            if (progress < 1) {
                rafId = window.requestAnimationFrame(tick);
            } else {
                animatedNumeric.value = nextVal;
                rafId = null;
            }
        };

        rafId = window.requestAnimationFrame(tick);
    },
);

onBeforeUnmount(stopAnimation);

const displayedValue = computed(() => {
    if (props.numericValue !== undefined) {
        return props.formatNumeric
            ? props.formatNumeric(animatedNumeric.value)
            : Math.round(animatedNumeric.value).toLocaleString('id-ID');
    }
    return props.value;
});

const trendDirection = computed<'up' | 'down' | 'flat'>(() => {
    if (props.trend === undefined || props.trend === 0) return 'flat';
    return props.trend > 0 ? 'up' : 'down';
});

const isPositiveSemantic = computed(() => {
    if (trendDirection.value === 'flat') return null;
    const isUp = trendDirection.value === 'up';
    return props.invertTrend ? !isUp : isUp;
});

const trendClass = computed(() => {
    if (isPositiveSemantic.value === null) {
        return 'bg-[var(--bg-subtle)] text-[var(--text-secondary)] border-[var(--border-default)]';
    }
    return isPositiveSemantic.value
        ? 'bg-[var(--success-bg)] text-[var(--success-fg)] border-[var(--success-border)]'
        : 'bg-[var(--danger-bg)] text-[var(--danger-fg)] border-[var(--danger-border)]';
});

const formattedTrend = computed(() => {
    if (props.trend === undefined) return '';
    const abs = Math.abs(props.trend).toLocaleString('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 1,
    });
    const sign = props.trend > 0 ? '+' : props.trend < 0 ? '-' : '';
    return `${sign}${abs}%`;
});

const sparkColor = computed(
    () =>
        ({
            brand: 'var(--brand-accent)',
            success: 'var(--success-fg)',
            danger: 'var(--danger-fg)',
            warning: 'var(--warn-border)',
            neutral: 'var(--text-muted)',
        })[props.tone],
);

const SVG_WIDTH = 120;
const SVG_HEIGHT = 36;
const PAD_Y = 4;

const sparkGeometry = computed(() => {
    const data = props.sparkline ?? [];
    if (data.length < 2) {
        return null;
    }

    const min = Math.min(...data);
    const max = Math.max(...data);
    const range = max - min;
    const usableH = SVG_HEIGHT - PAD_Y * 2;

    const points = data.map((val, idx) => {
        const x = (idx / (data.length - 1)) * SVG_WIDTH;
        const y = range === 0 ? SVG_HEIGHT / 2 : SVG_HEIGHT - PAD_Y - ((val - min) / range) * usableH;
        return {
            x: Math.round(x * 10) / 10,
            y: Math.round(y * 10) / 10,
        };
    });

    const linePath = points
        .map((pt, idx) => `${idx === 0 ? 'M' : 'L'} ${pt.x} ${pt.y}`)
        .join(' ');
    const areaPath = `${linePath} L ${SVG_WIDTH} ${SVG_HEIGHT} L 0 ${SVG_HEIGHT} Z`;
    const last = points[points.length - 1];

    return { linePath, areaPath, last };
});
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 shadow-attio-xs flex flex-col gap-3">
        <template v-if="loading">
            <div class="flex items-center justify-between gap-2">
                <UiSkeleton variant="text" class="w-24" />
                <UiSkeleton variant="avatar" class="w-7 h-7 rounded-[var(--radius-sm)]" />
            </div>
            <UiSkeleton variant="title" class="w-36 h-7" />
            <div class="flex items-center justify-between gap-3">
                <UiSkeleton variant="text" class="w-20" />
                <UiSkeleton variant="text" class="w-24 h-6" />
            </div>
        </template>

        <template v-else>
            <div class="flex items-start justify-between gap-2">
                <span class="text-[12.5px] font-medium text-[var(--text-secondary)] leading-snug">
                    {{ title }}
                </span>
                <div v-if="$slots.icon || sticker" class="shrink-0">
                    <slot name="icon">
                        <StickerIcon v-if="sticker" :name="sticker" size="sm" />
                    </slot>
                </div>
            </div>

            <div class="text-2xl font-semibold tracking-tight text-[var(--text-primary)] font-sans tabular-nums leading-tight">
                {{ displayedValue }}
            </div>

            <div class="flex items-end justify-between gap-3 mt-auto">
                <div class="min-w-0 space-y-1">
                    <div v-if="trend !== undefined" class="flex flex-wrap items-center gap-1.5">
                        <span
                            class="inline-flex items-center gap-1 rounded-[var(--radius-sm)] border px-1.5 py-0.5 text-[11px] font-semibold font-sans tabular-nums whitespace-nowrap"
                            :class="trendClass"
                        >
                            <TrendingUp v-if="trendDirection === 'up'" class="w-3 h-3 shrink-0" aria-hidden="true" />
                            <TrendingDown v-else-if="trendDirection === 'down'" class="w-3 h-3 shrink-0" aria-hidden="true" />
                            <Minus v-else class="w-3 h-3 shrink-0" aria-hidden="true" />
                            <span>{{ formattedTrend }}</span>
                        </span>
                        <span v-if="trendLabel" class="text-[11.5px] text-[var(--text-muted)] truncate">
                            {{ trendLabel }}
                        </span>
                    </div>
                    <p v-if="subtitle" class="text-[11.5px] text-[var(--text-muted)] truncate">
                        {{ subtitle }}
                    </p>
                </div>

                <svg
                    v-if="sparkGeometry"
                    :viewBox="`0 0 ${SVG_WIDTH} ${SVG_HEIGHT}`"
                    class="w-[104px] h-9 shrink-0 overflow-visible"
                    role="img"
                    :aria-label="`Grafik tren ${title}`"
                >
                    <path
                        :d="sparkGeometry.areaPath"
                        :fill="sparkColor"
                        fill-opacity="0.12"
                    />
                    <path
                        :d="sparkGeometry.linePath"
                        fill="none"
                        :stroke="sparkColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                    <circle
                        :cx="sparkGeometry.last.x"
                        :cy="sparkGeometry.last.y"
                        r="2.5"
                        :fill="sparkColor"
                    />
                </svg>
            </div>
        </template>
    </div>
</template>
