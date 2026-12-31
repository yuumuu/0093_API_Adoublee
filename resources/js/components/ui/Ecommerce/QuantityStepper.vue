<script setup lang="ts">
import { Minus, Plus } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: number;
        min?: number;
        max?: number;
        size?: 'sm' | 'md';
        disabled?: boolean;
    }>(),
    {
        min: 1,
        size: 'sm',
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: number): void;
    (e: 'limit-reached', edge: 'min' | 'max'): void;
}>();

const canDec = computed(() => !props.disabled && props.modelValue > props.min);
const canInc = computed(() => !props.disabled && (props.max === undefined || props.modelValue < props.max));

const heightClass = computed(() => (props.size === 'md' ? 'h-9' : 'h-7'));
const btnWidthClass = computed(() => (props.size === 'md' ? 'w-9' : 'w-7'));

function clampAndEmit(rawValue: number) {
    let next = Math.trunc(Number.isFinite(rawValue) ? rawValue : props.min);
    if (next < props.min) {
        next = props.min;
        emit('limit-reached', 'min');
    } else if (props.max !== undefined && next > props.max) {
        next = props.max;
        emit('limit-reached', 'max');
    }
    emit('update:modelValue', next);
}

function decrement() {
    if (props.disabled) return;
    if (props.modelValue <= props.min) {
        emit('limit-reached', 'min');
        return;
    }
    clampAndEmit(props.modelValue - 1);
}

function increment() {
    if (props.disabled) return;
    if (props.max !== undefined && props.modelValue >= props.max) {
        emit('limit-reached', 'max');
        return;
    }
    clampAndEmit(props.modelValue + 1);
}

function onInput(event: Event) {
    if (props.disabled) return;
    const el = event.target as HTMLInputElement;
    const digits = el.value.replace(/\D/g, '');
    if (!digits) {
        clampAndEmit(props.min);
        el.value = String(props.min);
        return;
    }
    const parsed = Number.parseInt(digits, 10);
    let next = parsed;
    if (next < props.min) {
        next = props.min;
        emit('limit-reached', 'min');
    } else if (props.max !== undefined && next > props.max) {
        next = props.max;
        emit('limit-reached', 'max');
    }
    el.value = String(next);
    emit('update:modelValue', next);
}
</script>

<template>
    <div
        class="inline-flex items-center rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-surface)] overflow-hidden"
        :class="[heightClass, disabled ? 'opacity-55 cursor-not-allowed' : '']"
    >
        <button
            type="button"
            aria-label="Kurangi jumlah"
            :disabled="!canDec"
            class="h-full shrink-0 grid place-items-center border-r border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] disabled:opacity-40 disabled:cursor-not-allowed transition"
            :class="btnWidthClass"
            @click="decrement"
        >
            <Minus class="w-3.5 h-3.5" aria-hidden="true" />
        </button>

        <input
            type="text"
            inputmode="numeric"
            aria-label="Jumlah barang"
            :value="modelValue"
            :disabled="disabled"
            class="w-10 h-full bg-transparent text-center text-[12.5px] font-semibold text-[var(--text-primary)] font-sans tabular-nums focus:outline-none disabled:cursor-not-allowed"
            @input="onInput"
        />

        <button
            type="button"
            aria-label="Tambah jumlah"
            :disabled="!canInc"
            class="h-full shrink-0 grid place-items-center border-l border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] disabled:opacity-40 disabled:cursor-not-allowed transition"
            :class="btnWidthClass"
            @click="increment"
        >
            <Plus class="w-3.5 h-3.5" aria-hidden="true" />
        </button>
    </div>
</template>
