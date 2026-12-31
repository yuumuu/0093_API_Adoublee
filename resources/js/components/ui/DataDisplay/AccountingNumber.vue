<script setup lang="ts">
import { computed } from 'vue';

export type AccountingColorMode = 'none' | 'auto' | 'income' | 'expense' | 'debit' | 'credit';

const props = withDefaults(
    defineProps<{
        value: number | null | undefined;
        currency?: string;
        showCurrency?: boolean;
        locale?: string;
        decimals?: number;
        negativeFormat?: 'parentheses' | 'minus';
        showSign?: boolean;
        colorMode?: AccountingColorMode;
        align?: 'right' | 'left' | 'center';
        bold?: boolean;
        zeroDisplay?: string;
    }>(),
    {
        currency: 'Rp',
        showCurrency: true,
        locale: 'id-ID',
        decimals: 0,
        negativeFormat: 'parentheses',
        showSign: false,
        colorMode: 'none',
        align: 'right',
        bold: false,
    },
);

const isEmpty = computed(
    () => props.value === null || props.value === undefined || !Number.isFinite(props.value),
);

const formattedText = computed(() => {
    if (isEmpty.value) {
        return '—';
    }
    const num = props.value as number;
    if (num === 0 && props.zeroDisplay !== undefined) {
        return props.zeroDisplay;
    }

    const formatted = new Intl.NumberFormat(props.locale, {
        minimumFractionDigits: props.decimals,
        maximumFractionDigits: props.decimals,
    }).format(Math.abs(num));

    const prefix = props.showCurrency && props.currency ? `${props.currency} ` : '';

    if (num < 0) {
        return props.negativeFormat === 'parentheses'
            ? `(${prefix}${formatted})`
            : `-${prefix}${formatted}`;
    }

    if (num > 0 && props.showSign) {
        return `+${prefix}${formatted}`;
    }

    return `${prefix}${formatted}`;
});

const alignClass = computed(
    () =>
        ({
            right: 'text-right',
            left: 'text-left',
            center: 'text-center',
        })[props.align],
);

const colorClass = computed(() => {
    if (isEmpty.value) {
        return 'text-[var(--text-muted)]';
    }
    const num = props.value as number;
    switch (props.colorMode) {
        case 'auto':
            if (num > 0) return 'text-[var(--in-fg)]';
            if (num < 0) return 'text-[var(--out-fg)]';
            return 'text-[var(--text-muted)]';
        case 'income':
        case 'debit':
            return 'text-[var(--in-fg)]';
        case 'expense':
        case 'credit':
            return 'text-[var(--out-fg)]';
        default:
            return 'text-[var(--text-primary)]';
    }
});
</script>

<template>
    <span
        class="inline-block font-sans tabular-nums whitespace-nowrap"
        :class="[alignClass, colorClass, bold ? 'font-semibold' : '']"
    >
        {{ formattedText }}
    </span>
</template>
