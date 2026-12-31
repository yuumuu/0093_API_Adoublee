<script setup lang="ts">
export interface RadioOption {
    value: string | number;
    label: string;
    description?: string;
    disabled?: boolean;
}

const props = withDefaults(
    defineProps<{
        modelValue: string | number | null;
        name: string;
        options: RadioOption[];
        label?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
        required?: boolean;
        orientation?: 'vertical' | 'horizontal';
        variant?: 'default' | 'card';
    }>(),
    {
        disabled: false,
        required: false,
        orientation: 'vertical',
        variant: 'default',
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string | number): void;
}>();

function selectOption(opt: RadioOption) {
    if (props.disabled || opt.disabled) return;
    emit('update:modelValue', opt.value);
}
</script>

<template>
    <fieldset class="space-y-2" :disabled="disabled" :aria-invalid="error ? 'true' : undefined">
        <legend v-if="label" class="block text-[12px] font-medium text-[var(--text-secondary)]">
            {{ label }}<span v-if="required" class="ml-0.5 text-[var(--danger-fg)]" aria-hidden="true">*</span>
        </legend>

        <div
            class="flex gap-2.5"
            :class="orientation === 'horizontal' ? 'flex-row flex-wrap' : 'flex-col'"
        >
            <label
                v-for="opt in options"
                :key="opt.value"
                class="flex items-start gap-2.5 select-none transition"
                :class="[
                    variant === 'card'
                        ? modelValue === opt.value
                            ? 'flex-1 min-w-[180px] rounded-[var(--radius-md)] border border-[var(--brand-accent)] bg-[var(--brand-accent-soft)] px-3.5 py-2.5'
                            : 'flex-1 min-w-[180px] rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] px-3.5 py-2.5 hover:border-[var(--border-strong)] hover:bg-[var(--bg-hover)]'
                        : '',
                    disabled || opt.disabled ? 'opacity-55 cursor-not-allowed' : 'cursor-pointer',
                ]"
            >
                <input
                    type="radio"
                    :name="name"
                    :value="opt.value"
                    :checked="modelValue === opt.value"
                    :disabled="disabled || opt.disabled"
                    class="sr-only peer"
                    @change="selectOption(opt)"
                />
                <span
                    class="mt-0.5 w-4 h-4 rounded-full border shrink-0 grid place-items-center transition peer-focus-visible:ring-2 peer-focus-visible:ring-[var(--brand-accent)] peer-focus-visible:ring-offset-1"
                    :class="modelValue === opt.value
                        ? 'border-[var(--btn-primary-bg)] bg-[var(--btn-primary-bg)]'
                        : error
                            ? 'border-[var(--danger-border)] bg-[var(--bg-surface)]'
                            : 'border-[var(--border-strong)] bg-[var(--bg-surface)]'"
                    aria-hidden="true"
                >
                    <span
                        class="w-1.5 h-1.5 rounded-full bg-white transition-transform"
                        :class="modelValue === opt.value ? 'scale-100' : 'scale-0'"
                    />
                </span>
                <span class="space-y-0.5">
                    <span class="block text-[13px] font-medium text-[var(--text-primary)] leading-snug">{{ opt.label }}</span>
                    <span v-if="opt.description" class="block text-[12px] text-[var(--text-secondary)] leading-snug">{{ opt.description }}</span>
                </span>
            </label>
        </div>

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
        <p v-else-if="hint" class="text-[11.5px] text-[var(--text-muted)]">{{ hint }}</p>
    </fieldset>
</template>
