<script setup lang="ts">
import { Pencil } from 'lucide-vue-next';
import { nextTick, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: string;
        placeholder?: string;
        label?: string;
        disabled?: boolean;
        error?: string;
        required?: boolean;
        multiline?: boolean;
        maxlength?: number;
        tabularNums?: boolean;
    }>(),
    {
        placeholder: 'Klik untuk mengisi...',
        disabled: false,
        required: false,
        multiline: false,
        tabularNums: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
    (e: 'save', value: string): void;
    (e: 'cancel'): void;
}>();

const editing = ref(false);
const draft = ref('');
const inputRef = ref<HTMLInputElement | HTMLTextAreaElement | null>(null);

function startEdit() {
    if (props.disabled) return;
    draft.value = props.modelValue;
    editing.value = true;
    nextTick(() => {
        inputRef.value?.focus();
        inputRef.value?.select();
    });
}

function commitEdit() {
    if (!editing.value) return;
    editing.value = false;
    const trimmed = draft.value.trim();
    if (trimmed !== props.modelValue) {
        emit('update:modelValue', trimmed);
        emit('save', trimmed);
    }
}

function cancelEdit() {
    editing.value = false;
    draft.value = props.modelValue;
    emit('cancel');
}

function onKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        event.preventDefault();
        cancelEdit();
    } else if (event.key === 'Enter' && !props.multiline) {
        event.preventDefault();
        commitEdit();
    }
}
</script>

<template>
    <div class="space-y-1">
        <div v-if="label" class="text-[11.5px] font-medium text-[var(--text-secondary)]">
            {{ label }}<span v-if="required" class="ml-0.5 text-[var(--danger-fg)]" aria-hidden="true">*</span>
        </div>

        <template v-if="editing">
            <textarea
                v-if="multiline"
                ref="inputRef"
                v-model="draft"
                :maxlength="maxlength"
                rows="2"
                class="w-full rounded-[var(--radius-xs)] border border-[var(--brand-accent)] bg-[var(--bg-surface)] px-2.5 py-1.5 text-[13px] text-[var(--text-primary)] ring-2 ring-[var(--brand-accent)]/20 focus:outline-none"
                @blur="commitEdit"
                @keydown="onKeydown"
            />
            <input
                v-else
                ref="inputRef"
                v-model="draft"
                type="text"
                :maxlength="maxlength"
                class="w-full h-8 rounded-[var(--radius-xs)] border border-[var(--brand-accent)] bg-[var(--bg-surface)] px-2.5 text-[13px] text-[var(--text-primary)] ring-2 ring-[var(--brand-accent)]/20 focus:outline-none"
                :class="tabularNums ? 'tabular-nums' : ''"
                @blur="commitEdit"
                @keydown="onKeydown"
            />
        </template>

        <button
            v-else
            type="button"
            :disabled="disabled"
            class="group inline-flex items-center gap-1.5 max-w-full rounded-[var(--radius-xs)] px-1.5 py-1 -mx-1.5 text-left text-[13px] transition hover:bg-[var(--bg-hover)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)] disabled:opacity-55 disabled:cursor-not-allowed"
            :class="[
                tabularNums ? 'tabular-nums' : '',
                modelValue ? 'text-[var(--text-primary)] font-medium' : 'text-[var(--text-muted)] italic',
            ]"
            @click="startEdit"
        >
            <span class="truncate">{{ modelValue || placeholder }}</span>
            <Pencil v-if="!disabled" class="w-3 h-3 text-[var(--text-muted)] opacity-0 group-hover:opacity-100 transition shrink-0" aria-hidden="true" />
        </button>

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
    </div>
</template>
