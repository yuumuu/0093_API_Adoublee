<script setup lang="ts">
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: number | [number, number];
        min?: number;
        max?: number;
        step?: number;
        label?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
        showTicks?: boolean;
        formatValue?: (val: number) => string;
    }>(),
    {
        min: 0,
        max: 100,
        step: 1,
        disabled: false,
        showTicks: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: number | [number, number]): void;
}>();

const trackRef = ref<HTMLElement | null>(null);
const activeThumb = ref<0 | 1 | null>(null);
const hoveredThumb = ref<0 | 1 | null>(null);

const isRange = computed(() => Array.isArray(props.modelValue));
const lowValue = computed(() => (Array.isArray(props.modelValue) ? props.modelValue[0] : props.min));
const highValue = computed(() => (Array.isArray(props.modelValue) ? props.modelValue[1] : props.modelValue));

function toPct(value: number): number {
    const span = props.max - props.min;
    if (span <= 0) return 0;
    return Math.max(0, Math.min(100, ((value - props.min) / span) * 100));
}

function clampAndStep(raw: number): number {
    const clamped = Math.max(props.min, Math.min(props.max, raw));
    const stepped = Math.round((clamped - props.min) / props.step) * props.step + props.min;
    return Math.max(props.min, Math.min(props.max, Number(stepped.toFixed(6))));
}

function display(val: number): string {
    return props.formatValue ? props.formatValue(val) : String(val);
}

function valueFromClientX(clientX: number): number {
    if (!trackRef.value) return props.min;
    const rect = trackRef.value.getBoundingClientRect();
    const ratio = rect.width > 0 ? (clientX - rect.left) / rect.width : 0;
    return clampAndStep(props.min + ratio * (props.max - props.min));
}

function updateThumb(thumbIndex: 0 | 1, nextVal: number) {
    if (props.disabled) return;
    if (Array.isArray(props.modelValue)) {
        const [a, b] = props.modelValue;
        if (thumbIndex === 0) {
            emit('update:modelValue', [Math.min(nextVal, b), b]);
        } else {
            emit('update:modelValue', [a, Math.max(nextVal, a)]);
        }
    } else {
        emit('update:modelValue', nextVal);
    }
}

function onTrackPointerDown(event: PointerEvent) {
    if (props.disabled) return;
    const nextVal = valueFromClientX(event.clientX);
    let targetThumb: 0 | 1 = 1;
    if (isRange.value) {
        const distLow = Math.abs(nextVal - lowValue.value);
        const distHigh = Math.abs(nextVal - highValue.value);
        targetThumb = distLow <= distHigh ? 0 : 1;
    }
    activeThumb.value = targetThumb;
    updateThumb(targetThumb, nextVal);
    (event.currentTarget as HTMLElement).setPointerCapture(event.pointerId);
}

function onTrackPointerMove(event: PointerEvent) {
    if (activeThumb.value === null || props.disabled) return;
    updateThumb(activeThumb.value, valueFromClientX(event.clientX));
}

function onTrackPointerUp() {
    activeThumb.value = null;
}

function onThumbKeydown(thumbIndex: 0 | 1, event: KeyboardEvent) {
    if (props.disabled) return;
    const current = thumbIndex === 0 ? lowValue.value : highValue.value;
    let delta = 0;
    if (event.key === 'ArrowRight' || event.key === 'ArrowUp') delta = props.step;
    else if (event.key === 'ArrowLeft' || event.key === 'ArrowDown') delta = -props.step;
    else if (event.key === 'PageUp') delta = props.step * 10;
    else if (event.key === 'PageDown') delta = -props.step * 10;
    else if (event.key === 'Home') {
        event.preventDefault();
        updateThumb(thumbIndex, props.min);
        return;
    } else if (event.key === 'End') {
        event.preventDefault();
        updateThumb(thumbIndex, props.max);
        return;
    } else {
        return;
    }

    event.preventDefault();
    updateThumb(thumbIndex, clampAndStep(current + delta));
}

const fillStyle = computed(() => {
    const left = isRange.value ? toPct(lowValue.value) : 0;
    const right = toPct(highValue.value);
    return {
        left: `${left}%`,
        width: `${Math.max(0, right - left)}%`,
    };
});
</script>

<template>
    <div class="space-y-2" :class="disabled ? 'opacity-55' : ''">
        <div v-if="label" class="flex items-center justify-between gap-2 text-[12px]">
            <span class="font-medium text-[var(--text-secondary)]">{{ label }}</span>
            <span class="font-semibold text-[var(--text-primary)] tabular-nums">
                {{ isRange ? `${display(lowValue)} – ${display(highValue)}` : display(highValue) }}
            </span>
        </div>

        <div class="relative py-3 select-none">
            <div
                ref="trackRef"
                class="relative h-1.5 w-full rounded-full bg-[var(--bg-active)]"
                :class="disabled ? 'cursor-not-allowed' : 'cursor-pointer'"
                @pointerdown="onTrackPointerDown"
                @pointermove="onTrackPointerMove"
                @pointerup="onTrackPointerUp"
                @pointercancel="onTrackPointerUp"
            >
                <!-- Fill aktif -->
                <div
                    class="absolute top-0 h-full rounded-full"
                    :class="error ? 'bg-[var(--danger-fg)]' : 'bg-[var(--btn-primary-bg)]'"
                    :style="fillStyle"
                />

                <!-- Thumb kiri (khusus dual-thumb range) -->
                <button
                    v-if="isRange"
                    type="button"
                    role="slider"
                    :aria-label="`${label || 'Slider'} minimum`"
                    :aria-valuemin="min"
                    :aria-valuemax="highValue"
                    :aria-valuenow="lowValue"
                    :disabled="disabled"
                    class="absolute top-1/2 -translate-x-1/2 -translate-y-1/2 w-4 h-4 rounded-full border-2 bg-[var(--bg-surface)] shadow-attio-sm transition-transform focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)] focus-visible:ring-offset-1"
                    :class="[
                        error ? 'border-[var(--danger-fg)]' : 'border-[var(--btn-primary-bg)]',
                        activeThumb === 0 ? 'scale-110 cursor-grabbing z-20' : 'cursor-grab z-10',
                    ]"
                    :style="{ left: `${toPct(lowValue)}%` }"
                    @mouseenter="hoveredThumb = 0"
                    @mouseleave="hoveredThumb = null"
                    @keydown="onThumbKeydown(0, $event)"
                >
                    <span
                        v-if="activeThumb === 0 || hoveredThumb === 0"
                        class="pointer-events-none absolute bottom-full left-1/2 -translate-x-1/2 mb-2 rounded-[var(--radius-xs)] bg-[var(--tooltip-bg)] px-2 py-0.5 text-[11px] font-semibold tabular-nums text-[var(--tooltip-fg)] whitespace-nowrap shadow-attio-popover"
                    >
                        {{ display(lowValue) }}
                    </span>
                </button>

                <!-- Thumb utama / kanan -->
                <button
                    type="button"
                    role="slider"
                    :aria-label="isRange ? `${label || 'Slider'} maksimum` : label || 'Slider'"
                    :aria-valuemin="isRange ? lowValue : min"
                    :aria-valuemax="max"
                    :aria-valuenow="highValue"
                    :disabled="disabled"
                    class="absolute top-1/2 -translate-x-1/2 -translate-y-1/2 w-4 h-4 rounded-full border-2 bg-[var(--bg-surface)] shadow-attio-sm transition-transform focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)] focus-visible:ring-offset-1"
                    :class="[
                        error ? 'border-[var(--danger-fg)]' : 'border-[var(--btn-primary-bg)]',
                        activeThumb === 1 ? 'scale-110 cursor-grabbing z-20' : 'cursor-grab z-10',
                    ]"
                    :style="{ left: `${toPct(highValue)}%` }"
                    @mouseenter="hoveredThumb = 1"
                    @mouseleave="hoveredThumb = null"
                    @keydown="onThumbKeydown(1, $event)"
                >
                    <span
                        v-if="activeThumb === 1 || hoveredThumb === 1"
                        class="pointer-events-none absolute bottom-full left-1/2 -translate-x-1/2 mb-2 rounded-[var(--radius-xs)] bg-[var(--tooltip-bg)] px-2 py-0.5 text-[11px] font-semibold tabular-nums text-[var(--tooltip-fg)] whitespace-nowrap shadow-attio-popover"
                    >
                        {{ display(highValue) }}
                    </span>
                </button>
            </div>

            <div v-if="showTicks" class="flex items-center justify-between text-[11px] text-[var(--text-muted)] tabular-nums mt-2">
                <span>{{ display(min) }}</span>
                <span>{{ display(max) }}</span>
            </div>
        </div>

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
        <p v-else-if="hint" class="text-[11.5px] text-[var(--text-muted)]">{{ hint }}</p>
    </div>
</template>
