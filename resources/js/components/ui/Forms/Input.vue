<script setup lang="ts">
import { Eye, EyeOff, Lock, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: string | number;
        id?: string;
        label?: string;
        type?: string;
        placeholder?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
        readonly?: boolean;
        locked?: boolean;
        required?: boolean;
        tabularNums?: boolean;
        prefix?: string;
        suffix?: string;
        clearable?: boolean;
        passwordToggle?: boolean;
        maxlength?: number;
        showCount?: boolean;
    }>(),
    {
        type: 'text',
        disabled: false,
        readonly: false,
        locked: false,
        required: false,
        tabularNums: false,
        clearable: false,
        passwordToggle: false,
        showCount: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
    (e: 'clear'): void;
}>();

const showPassword = ref(false);
const hasPasswordToggle = computed(() => props.passwordToggle || props.type === 'password');
const resolvedType = computed(() => {
    if (hasPasswordToggle.value) {
        return showPassword.value ? 'text' : 'password';
    }
    return props.type;
});

const stringValue = computed(() => String(props.modelValue ?? ''));
const charCount = computed(() => stringValue.value.length);
const canClear = computed(
    () => props.clearable && charCount.value > 0 && !props.disabled && !props.readonly && !props.locked,
);

function onInput(event: Event) {
    emit('update:modelValue', (event.target as HTMLInputElement).value);
}

function handleClear() {
    emit('update:modelValue', '');
    emit('clear');
}
</script>

<template>
    <div class="space-y-1">
        <div v-if="label || showCount" class="flex items-center justify-between gap-2">
            <label
                v-if="label"
                :for="id"
                class="flex items-center gap-1.5 text-[12px] font-medium text-[var(--text-secondary)]"
            >
                <span>{{ label }}</span>
                <span v-if="required" class="text-[var(--danger-fg)]" aria-hidden="true">*</span>
                <Lock v-if="locked" class="w-3 h-3 text-[var(--warn-fg)]" aria-label="Terkunci" />
            </label>
            <span
                v-if="showCount"
                class="text-[11px] tabular-nums ml-auto"
                :class="maxlength && charCount >= maxlength ? 'text-[var(--warn-fg)] font-medium' : 'text-[var(--text-muted)]'"
            >
                {{ maxlength ? `${charCount} / ${maxlength}` : `${charCount}` }}
            </span>
        </div>

        <div
            class="flex items-center h-[var(--control-md)] rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] transition focus-within:ring-2 overflow-hidden"
            :class="[
                error
                    ? 'border-[var(--danger-border)] focus-within:ring-[var(--danger-fg)]/25'
                    : 'border-[var(--border-strong)] focus-within:border-[var(--brand-accent)] focus-within:ring-[var(--brand-accent)]/20',
                disabled || locked ? 'bg-[var(--bg-subtle)] text-[var(--text-secondary)] cursor-not-allowed' : '',
            ]"
        >
            <span
                v-if="prefix || $slots.prefix"
                class="h-full inline-flex items-center px-2.5 text-[12.5px] text-[var(--text-muted)] bg-[var(--bg-subtle)] border-r border-[var(--border-default)] shrink-0 select-none"
            >
                <slot name="prefix">{{ prefix }}</slot>
            </span>

            <input
                :id="id"
                :type="resolvedType"
                :value="modelValue"
                :placeholder="placeholder"
                :disabled="disabled || locked"
                :readonly="readonly || locked"
                :required="required"
                :maxlength="maxlength"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="error && id ? `${id}-error` : hint && id ? `${id}-hint` : undefined"
                class="w-full h-full bg-transparent px-3 text-[13px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none disabled:cursor-not-allowed disabled:text-[var(--text-secondary)] read-only:text-[var(--text-secondary)]"
                :class="tabularNums ? 'tabular-nums' : ''"
                @input="onInput"
            />

            <div v-if="canClear || hasPasswordToggle" class="flex items-center gap-0.5 pr-1.5 shrink-0">
                <button
                    v-if="canClear"
                    type="button"
                    aria-label="Hapus isi input"
                    class="w-6 h-6 rounded grid place-items-center text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                    @click="handleClear"
                >
                    <X class="w-3.5 h-3.5" aria-hidden="true" />
                </button>
                <button
                    v-if="hasPasswordToggle"
                    type="button"
                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    class="w-6 h-6 rounded grid place-items-center text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                    @click="showPassword = !showPassword"
                >
                    <EyeOff v-if="showPassword" class="w-3.5 h-3.5" aria-hidden="true" />
                    <Eye v-else class="w-3.5 h-3.5" aria-hidden="true" />
                </button>
            </div>

            <span
                v-if="suffix || $slots.suffix"
                class="h-full inline-flex items-center px-2.5 text-[12.5px] text-[var(--text-muted)] bg-[var(--bg-subtle)] border-l border-[var(--border-default)] shrink-0 select-none"
            >
                <slot name="suffix">{{ suffix }}</slot>
            </span>
        </div>

        <p v-if="error" :id="id ? `${id}-error` : undefined" role="alert" class="text-[12px] text-[var(--danger-fg)]">
            {{ error }}
        </p>
        <p v-else-if="hint" :id="id ? `${id}-hint` : undefined" class="text-[11.5px] text-[var(--text-muted)]">
            {{ hint }}
        </p>
    </div>
</template>
