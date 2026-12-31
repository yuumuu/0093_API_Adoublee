<script setup lang="ts">
const props = withDefaults(
    defineProps<{
        modelValue: boolean;
        id?: string;
        label?: string;
        description?: string;
        disabled?: boolean;
        error?: string;
        size?: 'sm' | 'md';
    }>(),
    {
        disabled: false,
        size: 'md',
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: boolean): void;
}>();

function toggle() {
    if (props.disabled) return;
    emit('update:modelValue', !props.modelValue);
}
</script>

<template>
    <div class="space-y-1">
        <div
            class="inline-flex items-start gap-2.5 select-none"
            :class="disabled ? 'opacity-60 cursor-not-allowed' : ''"
        >
            <button
                :id="id"
                type="button"
                role="switch"
                :aria-checked="modelValue"
                :aria-invalid="error ? 'true' : undefined"
                :disabled="disabled"
                class="mt-0.5 relative inline-flex shrink-0 rounded-full border transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)] focus-visible:ring-offset-1 disabled:cursor-not-allowed"
                :class="[
                    size === 'sm' ? 'h-4 w-7' : 'h-5 w-9',
                    modelValue
                        ? 'bg-[var(--btn-primary-bg)] border-[var(--btn-primary-bg)]'
                        : error
                            ? 'bg-[var(--danger-bg)] border-[var(--danger-border)]'
                            : 'bg-[var(--bg-subtle)] border-[var(--border-strong)]',
                ]"
                @click="toggle"
            >
                <span
                    class="pointer-events-none inline-block rounded-full bg-white shadow-attio-xs transform transition-transform"
                    :class="[
                        size === 'sm' ? 'h-3 w-3 mt-[1px]' : 'h-4 w-4 mt-[1px]',
                        modelValue
                            ? size === 'sm' ? 'translate-x-[13px]' : 'translate-x-[17px]'
                            : 'translate-x-[1px]',
                    ]"
                />
            </button>
            <div v-if="label || description" class="space-y-0.5" :class="disabled ? 'cursor-not-allowed' : 'cursor-pointer'" @click="toggle">
                <span v-if="label" class="block text-[13px] font-medium text-[var(--text-primary)] leading-snug">{{ label }}</span>
                <span v-if="description" class="block text-[12px] text-[var(--text-secondary)] leading-snug">{{ description }}</span>
            </div>
        </div>
        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
    </div>
</template>
