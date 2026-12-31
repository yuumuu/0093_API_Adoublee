<script setup lang="ts">
import { terbilangRupiah } from '@/utils/terbilang';
import { Minus, Plus } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: number;
        id?: string;
        label?: string;
        placeholder?: string;
        hint?: string;
        error?: string;
        currency?: string;
        locale?: string;
        min?: number;
        max?: number;
        step?: number;
        allowNegative?: boolean;
        disabled?: boolean;
        readonly?: boolean;
        required?: boolean;
        showStepper?: boolean;
        showTerbilang?: boolean;
        holdDelay?: number;
        holdInterval?: number;
    }>(),
    {
        placeholder: 'Rp 0',
        currency: 'Rp',
        locale: 'id-ID',
        min: 0,
        step: 10000,
        allowNegative: false,
        disabled: false,
        readonly: false,
        required: false,
        showStepper: true,
        showTerbilang: true,
        holdDelay: 380,
        holdInterval: 70,
    },
);

const terbilangText = computed(() => {
    if (!props.showTerbilang || props.currency !== 'Rp' || !props.modelValue || !Number.isFinite(props.modelValue)) {
        return '';
    }
    return terbilangRupiah(props.modelValue);
});

const emit = defineEmits<{
    (e: 'update:modelValue', value: number): void;
    (e: 'change', value: number): void;
}>();

const inputRef = ref<HTMLInputElement | null>(null);
const displayValue = ref('');

let holdTimeout: ReturnType<typeof setTimeout> | null = null;
let holdTimer: ReturnType<typeof setInterval> | null = null;
let pointerStepped = false;

const formatter = computed(
    () =>
        new Intl.NumberFormat(props.locale, {
            maximumFractionDigits: 0,
            useGrouping: true,
        }),
);

function formatCurrency(value: number): string {
    const safe = Number.isFinite(value) ? Math.trunc(value) : 0;
    const isNeg = props.allowNegative && safe < 0;
    const formatted = formatter.value.format(Math.abs(safe));
    const prefix = props.currency ? `${props.currency} ` : '';
    return `${isNeg ? '-' : ''}${prefix}${formatted}`;
}

function clamp(value: number): number {
    let result = Math.trunc(Number.isFinite(value) ? value : 0);
    if (!props.allowNegative && result < 0) {
        result = 0;
    }
    if (props.min !== undefined && result < props.min) {
        result = props.min;
    }
    if (props.max !== undefined && result > props.max) {
        result = props.max;
    }
    return result;
}

function parseRaw(raw: string): number {
    const trimmed = raw.trim();
    const isNeg = props.allowNegative && trimmed.startsWith('-');
    const digits = trimmed.replace(/\D/g, '');
    if (!digits) {
        return 0;
    }
    const parsed = Number(digits);
    if (!Number.isFinite(parsed)) {
        return 0;
    }
    return isNeg && parsed > 0 ? -parsed : parsed;
}

watch(
    () => [props.modelValue, props.currency, props.locale, props.allowNegative],
    () => {
        displayValue.value = formatCurrency(props.modelValue);
    },
    { immediate: true },
);

function positionCaretByTrailingDigits(el: HTMLInputElement, trailingDigits: number) {
    const text = el.value;
    if (trailingDigits <= 0) {
        el.setSelectionRange(text.length, text.length);
        return;
    }
    let count = 0;
    for (let i = text.length - 1; i >= 0; i -= 1) {
        if (/\d/.test(text[i])) {
            count += 1;
            if (count === trailingDigits) {
                el.setSelectionRange(i, i);
                return;
            }
        }
    }
    const firstDigit = text.search(/\d/);
    const fallback = firstDigit >= 0 ? firstDigit : text.length;
    el.setSelectionRange(fallback, fallback);
}

async function onInput(event: Event) {
    if (props.disabled || props.readonly) return;
    const el = event.target as HTMLInputElement;
    const raw = el.value;
    const caret = el.selectionStart ?? raw.length;
    const trailingDigits = raw.slice(caret).replace(/\D/g, '').length;

    const numeric = parseRaw(raw);
    const formatted = formatCurrency(numeric);
    displayValue.value = formatted;

    emit('update:modelValue', numeric);
    emit('change', numeric);

    await nextTick();
    if (inputRef.value && document.activeElement === inputRef.value) {
        inputRef.value.value = formatted;
        positionCaretByTrailingDigits(inputRef.value, trailingDigits);
    }
}

function onBlur() {
    const clamped = clamp(props.modelValue);
    displayValue.value = formatCurrency(clamped);
    if (clamped !== props.modelValue) {
        emit('update:modelValue', clamped);
        emit('change', clamped);
    }
}

function stepBy(delta: number) {
    if (props.disabled || props.readonly) return;
    const current = Number.isFinite(props.modelValue) ? props.modelValue : 0;
    const next = clamp(current + delta);
    displayValue.value = formatCurrency(next);
    if (next !== props.modelValue) {
        emit('update:modelValue', next);
        emit('change', next);
    }
}

function onKeydown(event: KeyboardEvent) {
    if (props.disabled || props.readonly) return;
    if (event.key === 'ArrowUp') {
        event.preventDefault();
        stepBy(event.shiftKey ? props.step * 10 : props.step);
    } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        stepBy(-(event.shiftKey ? props.step * 10 : props.step));
    }
}

const canDecrement = computed(
    () => !props.disabled && !props.readonly && (props.min === undefined || props.modelValue > props.min),
);
const canIncrement = computed(
    () => !props.disabled && !props.readonly && (props.max === undefined || props.modelValue < props.max),
);

function stopHold() {
    if (holdTimeout !== null) {
        clearTimeout(holdTimeout);
        holdTimeout = null;
    }
    if (holdTimer !== null) {
        clearInterval(holdTimer);
        holdTimer = null;
    }
}

function startHold(direction: -1 | 1, event: PointerEvent) {
    if (event.button !== 0 || props.disabled || props.readonly) return;
    if (direction === -1 && !canDecrement.value) return;
    if (direction === 1 && !canIncrement.value) return;

    stopHold();
    pointerStepped = true;
    stepBy(direction * props.step);

    holdTimeout = setTimeout(() => {
        holdTimer = setInterval(() => {
            if (direction === -1 && !canDecrement.value) {
                stopHold();
                return;
            }
            if (direction === 1 && !canIncrement.value) {
                stopHold();
                return;
            }
            stepBy(direction * props.step);
        }, props.holdInterval);
    }, props.holdDelay);
}

function onStepClick(direction: -1 | 1) {
    if (pointerStepped) {
        pointerStepped = false;
        return;
    }
    stepBy(direction * props.step);
}

onBeforeUnmount(stopHold);
</script>

<template>
    <div class="space-y-1">
        <label
            v-if="label"
            :for="id"
            class="flex items-center gap-1.5 text-[12px] font-medium text-[var(--text-secondary)]"
        >
            <span>{{ label }}</span>
            <span v-if="required" class="text-[var(--danger-fg)]" aria-hidden="true">*</span>
        </label>

        <div
            class="flex items-center h-[var(--control-md)] rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] transition focus-within:ring-2 overflow-hidden"
            :class="[
                error
                    ? 'border-[var(--danger-border)] focus-within:ring-[var(--danger-fg)]/25'
                    : 'border-[var(--border-strong)] focus-within:border-[var(--brand-accent)] focus-within:ring-[var(--brand-accent)]/20',
                disabled ? 'bg-[var(--bg-subtle)] text-[var(--text-secondary)] cursor-not-allowed' : '',
            ]"
        >
            <button
                v-if="showStepper"
                type="button"
                aria-label="Kurangi nominal"
                :disabled="!canDecrement"
                class="w-9 h-full shrink-0 grid place-items-center border-r border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] active:bg-[var(--bg-active)] disabled:opacity-45 disabled:cursor-not-allowed transition select-none touch-none"
                @pointerdown="startHold(-1, $event)"
                @pointerup="stopHold"
                @pointerleave="stopHold"
                @pointercancel="stopHold"
                @blur="stopHold"
                @click="onStepClick(-1)"
            >
                <Minus class="w-3.5 h-3.5" aria-hidden="true" />
            </button>

            <input
                :id="id"
                ref="inputRef"
                type="text"
                inputmode="numeric"
                autocomplete="off"
                :value="displayValue"
                :placeholder="placeholder"
                :disabled="disabled"
                :readonly="readonly"
                :required="required"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="error && id ? `${id}-error` : hint && id ? `${id}-hint` : undefined"
                class="w-full h-full min-w-0 bg-transparent px-3 text-[13px] font-medium font-sans tabular-nums text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none disabled:cursor-not-allowed disabled:text-[var(--text-secondary)]"
                @input="onInput"
                @blur="onBlur"
                @keydown="onKeydown"
            />

            <button
                v-if="showStepper"
                type="button"
                aria-label="Tambah nominal"
                :disabled="!canIncrement"
                class="w-9 h-full shrink-0 grid place-items-center border-l border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] active:bg-[var(--bg-active)] disabled:opacity-45 disabled:cursor-not-allowed transition select-none touch-none"
                @pointerdown="startHold(1, $event)"
                @pointerup="stopHold"
                @pointerleave="stopHold"
                @pointercancel="stopHold"
                @blur="stopHold"
                @click="onStepClick(1)"
            >
                <Plus class="w-3.5 h-3.5" aria-hidden="true" />
            </button>
        </div>

        <p v-if="error" :id="id ? `${id}-error` : undefined" role="alert" class="text-[12px] text-[var(--danger-fg)]">
            {{ error }}
        </p>
        <p v-else-if="terbilangText" class="text-[11px] italic text-[var(--text-muted)]">
            Terbilang: {{ terbilangText }}
        </p>
        <p v-else-if="hint" :id="id ? `${id}-hint` : undefined" class="text-[11.5px] text-[var(--text-muted)]">
            {{ hint }}
        </p>
    </div>
</template>
