<script setup lang="ts">
import { useToast, type ToastItem, type ToastVariant } from '@/composables/useToast';
import { AlertCircle, AlertTriangle, CheckCircle2, Info, X } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        position?: 'bottom-right' | 'top-right' | 'bottom-left' | 'top-left';
    }>(),
    {
        position: 'bottom-right',
    },
);

const { toasts, dismiss, pause, resume } = useToast();

const containerClass = computed(() => ({
    'bottom-right': 'bottom-4 right-4 items-end',
    'top-right': 'top-4 right-4 items-end',
    'bottom-left': 'bottom-4 left-4 items-start',
    'top-left': 'top-4 left-4 items-start',
}[props.position]));

function iconFor(variant: ToastVariant) {
    return {
        success: CheckCircle2,
        error: AlertCircle,
        warning: AlertTriangle,
        info: Info,
    }[variant];
}

function accentClass(variant: ToastVariant): string {
    return {
        success: 'text-[var(--success-fg)]',
        error: 'text-[var(--danger-fg)]',
        warning: 'text-[var(--warn-fg)]',
        info: 'text-[var(--info-fg)]',
    }[variant];
}

function barClass(variant: ToastVariant): string {
    return {
        success: 'bg-emerald-500',
        error: 'bg-rose-500',
        warning: 'bg-amber-500',
        info: 'bg-[var(--brand-accent)]',
    }[variant];
}

function runAction(item: ToastItem) {
    item.action?.onClick();
    dismiss(item.id);
}
</script>

<template>
    <Teleport to="body">
        <div
            class="fixed z-[80] flex flex-col gap-2.5 w-full max-w-sm pointer-events-none px-2 sm:px-0"
            :class="containerClass"
            aria-live="polite"
            aria-relevant="additions"
        >
            <TransitionGroup
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0 translate-y-2 scale-95"
                enter-to-class="opacity-100 translate-y-0 scale-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100 translate-y-0 scale-100"
                leave-to-class="opacity-0 translate-y-1 scale-95"
                move-class="transition duration-200 ease-out"
            >
                <div
                    v-for="item in toasts"
                    :key="item.id"
                    role="status"
                    class="pointer-events-auto relative w-full overflow-hidden rounded-[var(--radius-lg)] border border-[var(--border-strong)] bg-[var(--bg-surface)] shadow-attio-popover"
                    @mouseenter="pause(item.id)"
                    @mouseleave="resume(item.id)"
                >
                    <div class="p-3.5 flex items-start gap-2.5">
                        <component :is="iconFor(item.variant)" class="w-4 h-4 shrink-0 mt-0.5" :class="accentClass(item.variant)" aria-hidden="true" />
                        <div class="flex-1 min-w-0">
                            <div class="text-[13px] font-semibold text-[var(--text-primary)] leading-snug">{{ item.title }}</div>
                            <p v-if="item.message" class="text-[12px] text-[var(--text-secondary)] mt-0.5 leading-relaxed">{{ item.message }}</p>
                            <div v-if="item.action" class="mt-2">
                                <button
                                    type="button"
                                    class="inline-flex items-center rounded-[var(--radius-xs)] border border-[var(--border-default)] bg-[var(--bg-subtle)] px-2.5 py-1 text-[11.5px] font-semibold text-[var(--link-fg)] hover:bg-[var(--bg-hover)] transition"
                                    @click="runAction(item)"
                                >
                                    {{ item.action.label }}
                                </button>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="p-1 rounded-[var(--radius-xs)] text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] shrink-0"
                            aria-label="Tutup notifikasi"
                            @click="dismiss(item.id)"
                        >
                            <X class="w-3.5 h-3.5" aria-hidden="true" />
                        </button>
                    </div>

                    <!-- Progress bar auto-dismiss (berhenti saat hover) -->
                    <div v-if="item.duration > 0" class="h-0.5 w-full bg-[var(--bg-subtle)] overflow-hidden">
                        <div
                            class="h-full origin-left toast-progress"
                            :class="barClass(item.variant)"
                            :style="{
                                animationDuration: `${item.duration}ms`,
                                animationPlayState: item.paused ? 'paused' : 'running',
                            }"
                        />
                    </div>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>

<style scoped>
@keyframes toast-shrink {
    from {
        transform: scaleX(1);
    }
    to {
        transform: scaleX(0);
    }
}

.toast-progress {
    animation-name: toast-shrink;
    animation-timing-function: linear;
    animation-fill-mode: forwards;
}
</style>
