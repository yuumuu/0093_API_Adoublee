<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: string;
        id?: string;
        label?: string;
        rows?: number;
        placeholder?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
        readonly?: boolean;
        required?: boolean;
        maxlength?: number;
        showCount?: boolean;
        autoResize?: boolean;
        maxHeight?: number;
    }>(),
    {
        rows: 3,
        disabled: false,
        readonly: false,
        required: false,
        showCount: false,
        autoResize: false,
        maxHeight: 320,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const textareaRef = ref<HTMLTextAreaElement | null>(null);
const charCount = computed(() => (props.modelValue ?? '').length);

function resize() {
    if (!props.autoResize || !textareaRef.value) return;
    const el = textareaRef.value;
    el.style.height = 'auto';
    const nextHeight = Math.min(el.scrollHeight, props.maxHeight);
    el.style.height = `${nextHeight}px`;
    el.style.overflowY = el.scrollHeight > props.maxHeight ? 'auto' : 'hidden';
}

function onInput(event: Event) {
    emit('update:modelValue', (event.target as HTMLTextAreaElement).value);
    if (props.autoResize) {
        nextTick(resize);
    }
}

watch(() => props.modelValue, () => {
    if (props.autoResize) {
        nextTick(resize);
    }
});

onMounted(() => {
    if (props.autoResize) {
        resize();
    }
});
</script>

<template>
    <div class="space-y-1">
        <div v-if="label || showCount" class="flex items-center justify-between gap-2">
            <label v-if="label" :for="id" class="block text-[12px] font-medium text-[var(--text-secondary)]">
                {{ label }}<span v-if="required" class="ml-0.5 text-[var(--danger-fg)]" aria-hidden="true">*</span>
            </label>
            <span
                v-if="showCount"
                class="text-[11px] tabular-nums ml-auto"
                :class="maxlength && charCount >= maxlength ? 'text-[var(--warn-fg)] font-medium' : 'text-[var(--text-muted)]'"
            >
                {{ maxlength ? `${charCount} / ${maxlength}` : `${charCount}` }}
            </span>
        </div>

        <textarea
            ref="textareaRef"
            :id="id"
            :value="modelValue"
            :rows="rows"
            :placeholder="placeholder"
            :disabled="disabled"
            :readonly="readonly"
            :required="required"
            :maxlength="maxlength"
            :aria-invalid="error ? 'true' : undefined"
            class="w-full rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] px-3 py-2 text-[13px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] transition focus:outline-none focus:ring-2 disabled:bg-[var(--bg-subtle)] disabled:text-[var(--text-secondary)] disabled:cursor-not-allowed"
            :class="[
                error
                    ? 'border-[var(--danger-border)] focus:ring-[var(--danger-fg)]/25'
                    : 'border-[var(--border-strong)] focus:border-[var(--brand-accent)] focus:ring-[var(--brand-accent)]/20',
                autoResize ? 'resize-none overflow-hidden' : 'resize-y',
            ]"
            @input="onInput"
        />

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
        <p v-else-if="hint" class="text-[11.5px] text-[var(--text-muted)]">{{ hint }}</p>
    </div>
</template>
