<script setup lang="ts">
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: string;
        length?: 4 | 5 | 6;
        id?: string;
        label?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
        mask?: boolean;
        alphanumeric?: boolean;
    }>(),
    {
        length: 6,
        disabled: false,
        mask: false,
        alphanumeric: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
    (e: 'complete', value: string): void;
}>();

const inputRefs = ref<Array<HTMLInputElement | null>>([]);

const digits = computed(() => {
    const clean = props.modelValue ?? '';
    return Array.from({ length: props.length }, (_, idx) => clean[idx] ?? '');
});

function setRef(el: unknown, index: number) {
    inputRefs.value[index] = el instanceof HTMLInputElement ? el : null;
}

function sanitize(raw: string): string {
    return props.alphanumeric ? raw.replace(/[^a-zA-Z0-9]/g, '') : raw.replace(/\D/g, '');
}

function updateAt(chars: string[]) {
    const joined = chars.join('').slice(0, props.length);
    emit('update:modelValue', joined);
    if (joined.length === props.length) {
        emit('complete', joined);
    }
}

function focusIndex(idx: number) {
    const clamped = Math.max(0, Math.min(props.length - 1, idx));
    inputRefs.value[clamped]?.focus();
    inputRefs.value[clamped]?.select();
}

function onInput(index: number, event: Event) {
    if (props.disabled) return;
    const input = event.target as HTMLInputElement;
    const cleaned = sanitize(input.value);
    const next = [...digits.value];

    if (cleaned.length === 0) {
        next[index] = '';
        input.value = '';
        updateAt(next);
        return;
    }

    if (cleaned.length > 1) {
        for (let i = 0; i < cleaned.length && index + i < props.length; i++) {
            next[index + i] = cleaned[i];
        }
        updateAt(next);
        focusIndex(Math.min(index + cleaned.length, props.length - 1));
        return;
    }

    next[index] = cleaned;
    input.value = cleaned;
    updateAt(next);
    if (index < props.length - 1) {
        focusIndex(index + 1);
    }
}

function onKeydown(index: number, event: KeyboardEvent) {
    if (props.disabled) return;
    if (event.key === 'Backspace') {
        const next = [...digits.value];
        if (next[index]) {
            next[index] = '';
            updateAt(next);
        } else if (index > 0) {
            next[index - 1] = '';
            updateAt(next);
            focusIndex(index - 1);
        }
        event.preventDefault();
    } else if (event.key === 'ArrowLeft' && index > 0) {
        event.preventDefault();
        focusIndex(index - 1);
    } else if (event.key === 'ArrowRight' && index < props.length - 1) {
        event.preventDefault();
        focusIndex(index + 1);
    }
}

function onPaste(index: number, event: ClipboardEvent) {
    if (props.disabled) return;
    event.preventDefault();
    const pasted = sanitize(event.clipboardData?.getData('text') ?? '');
    if (!pasted) return;

    const next = [...digits.value];
    for (let i = 0; i < pasted.length && index + i < props.length; i++) {
        next[index + i] = pasted[i];
    }
    updateAt(next);
    focusIndex(Math.min(index + pasted.length - 1, props.length - 1));
}
</script>

<template>
    <div class="space-y-1.5">
        <label v-if="label" :for="id ? `${id}-0` : undefined" class="block text-[12px] font-medium text-[var(--text-secondary)]">
            {{ label }}
        </label>

        <div class="inline-flex items-center gap-2" role="group" :aria-label="label || 'Kode verifikasi'">
            <input
                v-for="(char, idx) in digits"
                :key="idx"
                :id="id ? `${id}-${idx}` : undefined"
                :ref="(el) => setRef(el, idx)"
                :type="mask ? 'password' : 'text'"
                :inputmode="alphanumeric ? 'text' : 'numeric'"
                :value="char"
                :maxlength="length"
                :disabled="disabled"
                :aria-label="`Digit ${idx + 1} dari ${length}`"
                :aria-invalid="error ? 'true' : undefined"
                autocomplete="one-time-code"
                class="w-10 h-11 text-center text-[16px] font-semibold tabular-nums rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] text-[var(--text-primary)] transition focus:outline-none focus:ring-2 disabled:bg-[var(--bg-subtle)] disabled:text-[var(--text-secondary)] disabled:cursor-not-allowed"
                :class="error
                    ? 'border-[var(--danger-border)] focus:ring-[var(--danger-fg)]/25'
                    : 'border-[var(--border-strong)] focus:border-[var(--brand-accent)] focus:ring-[var(--brand-accent)]/20'"
                @input="onInput(idx, $event)"
                @keydown="onKeydown(idx, $event)"
                @paste="onPaste(idx, $event)"
            />
        </div>

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
        <p v-else-if="hint" class="text-[11.5px] text-[var(--text-muted)]">{{ hint }}</p>
    </div>
</template>
