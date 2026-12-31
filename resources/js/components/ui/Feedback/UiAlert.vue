<script setup lang="ts">
import { AlertCircle, AlertTriangle, CheckCircle2, Info, X } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        variant?: 'info' | 'success' | 'warning' | 'danger';
        title?: string;
        dismissible?: boolean;
    }>(),
    {
        variant: 'info',
        dismissible: false,
    },
);

const emit = defineEmits<{
    (e: 'dismiss'): void;
}>();

const toneClass = computed(() => ({
    info: 'border-[var(--info-border)] bg-[var(--info-bg)] text-[var(--info-fg)]',
    success: 'border-[var(--success-border)] bg-[var(--success-bg)] text-[var(--success-fg)]',
    warning: 'border-[var(--warn-border)] bg-[var(--warn-bg)] text-[var(--warn-fg)]',
    danger: 'border-[var(--danger-border)] bg-[var(--danger-bg)] text-[var(--danger-fg)]',
}[props.variant]));

const iconComponent = computed(() => ({
    info: Info,
    success: CheckCircle2,
    warning: AlertTriangle,
    danger: AlertCircle,
}[props.variant]));
</script>

<template>
    <div
        role="status"
        class="flex items-start gap-2.5 rounded-[var(--radius-md)] border px-3.5 py-2.5 text-[12.5px]"
        :class="toneClass"
    >
        <component :is="iconComponent" class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true" />
        <div class="flex-1 min-w-0 space-y-0.5">
            <div v-if="title" class="font-semibold leading-snug">{{ title }}</div>
            <div class="leading-relaxed opacity-95">
                <slot />
            </div>
        </div>
        <button
            v-if="dismissible"
            type="button"
            class="p-0.5 rounded hover:bg-black/10 transition shrink-0"
            aria-label="Tutup pemberitahuan"
            @click="emit('dismiss')"
        >
            <X class="w-3.5 h-3.5" aria-hidden="true" />
        </button>
    </div>
</template>
