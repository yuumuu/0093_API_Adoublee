<script setup lang="ts">
import { Check, Minus } from 'lucide-vue-next';
import { onMounted, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: boolean;
        indeterminate?: boolean;
        id?: string;
        label?: string;
        description?: string;
        disabled?: boolean;
        error?: string;
    }>(),
    {
        indeterminate: false,
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: boolean): void;
}>();

const inputRef = ref<HTMLInputElement | null>(null);

function syncIndeterminate() {
    if (inputRef.value) {
        inputRef.value.indeterminate = props.indeterminate;
    }
}

watch(() => props.indeterminate, syncIndeterminate);
onMounted(syncIndeterminate);

function toggle() {
    if (props.disabled) return;
    emit('update:modelValue', props.indeterminate ? true : !props.modelValue);
}
</script>

<template>
    <div class="space-y-1">
        <label
            :for="id"
            class="inline-flex items-start gap-2.5 select-none"
            :class="disabled ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'"
        >
            <input
                ref="inputRef"
                :id="id"
                type="checkbox"
                class="sr-only peer"
                :checked="modelValue"
                :disabled="disabled"
                :aria-checked="indeterminate ? 'mixed' : modelValue"
                :aria-invalid="error ? 'true' : undefined"
                @change="toggle"
            />
            <span
                class="mt-0.5 w-4 h-4 shrink-0 rounded-[var(--radius-xs)] border grid place-items-center transition peer-focus-visible:ring-2 peer-focus-visible:ring-[var(--brand-accent)] peer-focus-visible:ring-offset-1"
                :class="indeterminate || modelValue
                    ? 'bg-[var(--btn-primary-bg)] border-[var(--btn-primary-bg)] text-white'
                    : error
                        ? 'border-[var(--danger-border)] bg-[var(--bg-surface)]'
                        : 'border-[var(--border-strong)] bg-[var(--bg-surface)]'"
            >
                <Minus v-if="indeterminate" class="w-3 h-3 stroke-[3]" aria-hidden="true" />
                <Check v-else-if="modelValue" class="w-3 h-3 stroke-[3]" aria-hidden="true" />
            </span>
            <span v-if="label || description" class="space-y-0.5">
                <span v-if="label" class="block text-[13px] font-medium text-[var(--text-primary)] leading-snug">{{ label }}</span>
                <span v-if="description" class="block text-[12px] text-[var(--text-secondary)] leading-snug">{{ description }}</span>
            </span>
        </label>
        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
    </div>
</template>
