<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        value?: number;
        indeterminate?: boolean;
        label?: string;
        variant?: 'brand' | 'success' | 'warning' | 'danger';
        showActualValue?: boolean;
        maxDecimals?: number;
    }>(),
    {
        value: 0,
        indeterminate: false,
        variant: 'brand',
        showActualValue: false,
        maxDecimals: 0,
    },
);

const fillWidth = computed(() => Math.max(0, Math.min(100, props.value)));

const displayValue = computed(() => {
    const safe = Math.max(0, Number.isFinite(props.value) ? props.value : 0);
    if (props.showActualValue) {
        return Number(safe.toFixed(props.maxDecimals));
    }
    return Math.min(100, Math.round(safe));
});

const formattedValue = computed(() => {
    if (props.showActualValue) {
        return displayValue.value.toLocaleString('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: props.maxDecimals,
        });
    }
    return String(displayValue.value);
});

const isExceeded = computed(() => props.showActualValue && props.value >= 100);

const ariaMax = computed(() => (props.showActualValue ? Math.max(100, Math.ceil(displayValue.value)) : 100));

const fillClass = computed(() => ({
    brand: 'bg-[var(--brand-accent)]',
    success: 'bg-emerald-500',
    warning: 'bg-amber-500',
    danger: 'bg-rose-500',
}[props.variant]));
</script>

<template>
    <div class="space-y-1.5">
        <div v-if="label || !indeterminate" class="flex items-center justify-between text-[12px]">
            <span class="font-medium text-[var(--text-secondary)]">{{ label || 'Progres' }}</span>
            <span
                v-if="!indeterminate"
                class="font-sans tabular-nums font-semibold"
                :class="isExceeded ? 'text-[var(--danger-fg)]' : 'text-[var(--text-primary)]'"
            >
                {{ formattedValue }}%
            </span>
        </div>
        <div
            role="progressbar"
            :aria-valuenow="indeterminate ? undefined : Math.round(displayValue)"
            aria-valuemin="0"
            :aria-valuemax="ariaMax"
            class="w-full h-2 rounded-full bg-[var(--bg-active)] overflow-hidden"
        >
            <div
                class="h-full rounded-full transition-all duration-300"
                :class="[fillClass, indeterminate ? 'w-1/3 animate-pulse' : '']"
                :style="indeterminate ? undefined : { width: `${fillWidth}%` }"
            />
        </div>
    </div>
</template>
