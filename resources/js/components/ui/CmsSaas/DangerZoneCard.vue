<script setup lang="ts">
import Input from '@/components/ui/Forms/Input.vue';
import Button from '@/components/ui/Primitives/Button.vue';
import { AlertTriangle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        title?: string;
        description?: string;
        actionLabel?: string;
        confirmText: string;
        confirmPlaceholder?: string;
        loading?: boolean;
        disabled?: boolean;
    }>(),
    {
        title: 'Zona Berbahaya',
        description: 'Tindakan ini bersifat permanen dan tidak dapat dibatalkan.',
        actionLabel: 'Hapus Permanen',
        loading: false,
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'confirm'): void;
}>();

const typed = ref('');
const isMatched = computed(() => typed.value === props.confirmText);
const canExecute = computed(() => isMatched.value && !props.disabled && !props.loading);

function execute() {
    if (!canExecute.value) return;
    emit('confirm');
    typed.value = '';
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--danger-border)] bg-[var(--danger-bg)]/45 p-4 sm:p-5 space-y-4">
        <div class="flex items-start gap-3">
            <span class="w-8 h-8 rounded-[var(--radius-sm)] border border-[var(--danger-border)] bg-[var(--danger-bg)] grid place-items-center shrink-0">
                <AlertTriangle class="w-4 h-4 text-[var(--danger-fg)]" aria-hidden="true" />
            </span>
            <div class="min-w-0 space-y-1">
                <h3 class="text-[14px] font-semibold text-[var(--danger-fg)]">{{ title }}</h3>
                <p class="text-[12.5px] text-[var(--text-secondary)] leading-relaxed">{{ description }}</p>
            </div>
        </div>

        <div v-if="$slots.details" class="text-[12.5px] text-[var(--text-secondary)]">
            <slot name="details" />
        </div>

        <div class="flex flex-col sm:flex-row sm:items-end gap-3 pt-2 border-t border-[var(--danger-border)]/50">
            <div class="flex-1 min-w-0">
                <Input
                    v-model="typed"
                    :label="`Ketik &quot;${confirmText}&quot; untuk mengonfirmasi`"
                    :placeholder="confirmPlaceholder ?? confirmText"
                    :disabled="disabled || loading"
                    @keydown.enter.prevent="execute"
                />
            </div>
            <Button
                variant="danger"
                size="md"
                :loading="loading"
                :disabled="!canExecute"
                @click="execute"
            >
                {{ actionLabel }}
            </Button>
        </div>
    </div>
</template>
