<script setup lang="ts">
import Button from '@/components/ui/Primitives/Button.vue';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFocusTrap } from '@/composables/useFocusTrap';
import { AlertTriangle } from 'lucide-vue-next';
import { computed, ref, toRef } from 'vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description: string;
        variant?: 'danger' | 'warning';
        confirmLabel?: string;
        cancelLabel?: string;
        loading?: boolean;
        closeOnEscape?: boolean;
    }>(),
    {
        variant: 'danger',
        confirmLabel: 'Ya, Lanjutkan',
        cancelLabel: 'Batal',
        loading: false,
        closeOnEscape: false,
    },
);

const emit = defineEmits<{
    (e: 'confirm'): void;
    (e: 'cancel'): void;
}>();

const panelRef = ref<HTMLElement | null>(null);
const shake = ref(false);
const isOpen = toRef(props, 'open');
const escapeActive = computed(() => props.open && props.closeOnEscape && !props.loading);

useFocusTrap(panelRef, isOpen);
useEscapeKey(() => emit('cancel'), escapeActive);

// AlertDialog sengaja tidak bisa ditutup lewat klik backdrop — beri umpan balik visual singkat.
function onBackdropAttempt() {
    shake.value = false;
    requestAnimationFrame(() => {
        shake.value = true;
        setTimeout(() => {
            shake.value = false;
        }, 280);
    });
}
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open"
                class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
                @mousedown.self="onBackdropAttempt"
            >
                <Transition
                    appear
                    enter-active-class="transition duration-200 ease-out"
                    enter-from-class="opacity-0 scale-95"
                    enter-to-class="opacity-100 scale-100"
                    leave-active-class="transition duration-150 ease-in"
                    leave-from-class="opacity-100 scale-100"
                    leave-to-class="opacity-0 scale-95"
                >
                    <div
                        ref="panelRef"
                        role="alertdialog"
                        aria-modal="true"
                        :aria-label="title"
                        tabindex="-1"
                        class="w-full max-w-md rounded-[var(--radius-xl)] border bg-[var(--bg-surface)] p-5 shadow-attio-modal space-y-4 transition-transform duration-150 focus:outline-none"
                        :class="[
                            variant === 'danger' ? 'border-[var(--danger-border)]' : 'border-[var(--warn-border)]',
                            shake ? 'scale-[1.015]' : '',
                        ]"
                    >
                        <div class="flex items-start gap-3">
                            <span
                                class="w-9 h-9 rounded-full grid place-items-center shrink-0"
                                :class="variant === 'danger'
                                    ? 'bg-[var(--danger-bg)] text-[var(--danger-fg)]'
                                    : 'bg-[var(--warn-bg)] text-[var(--warn-fg)]'"
                            >
                                <AlertTriangle class="w-4 h-4" aria-hidden="true" />
                            </span>
                            <div class="space-y-1 min-w-0">
                                <h3 class="text-[15px] font-semibold text-[var(--text-primary)]">{{ title }}</h3>
                                <p class="text-[12.5px] leading-relaxed text-[var(--text-secondary)]">{{ description }}</p>
                            </div>
                        </div>

                        <slot />

                        <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-[var(--border-subtle)]">
                            <Button variant="secondary" :disabled="loading" @click="emit('cancel')">
                                {{ cancelLabel }}
                            </Button>
                            <Button
                                :variant="variant === 'danger' ? 'danger' : 'primary'"
                                :loading="loading"
                                @click="emit('confirm')"
                            >
                                {{ confirmLabel }}
                            </Button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
