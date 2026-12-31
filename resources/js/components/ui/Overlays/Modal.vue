<script setup lang="ts">
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFocusTrap } from '@/composables/useFocusTrap';
import { X } from 'lucide-vue-next';
import { computed, ref, toRef } from 'vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description?: string;
        size?: 'sm' | 'md' | 'lg' | 'xl' | '2xl' | 'full';
        closeOnBackdrop?: boolean;
        closeOnEscape?: boolean;
        showClose?: boolean;
    }>(),
    {
        size: 'md',
        closeOnBackdrop: true,
        closeOnEscape: true,
        showClose: true,
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const panelRef = ref<HTMLElement | null>(null);
const isOpen = toRef(props, 'open');
const escapeActive = computed(() => props.open && props.closeOnEscape);

useFocusTrap(panelRef, isOpen);
useEscapeKey(() => emit('close'), escapeActive);

function onBackdropClick() {
    if (props.closeOnBackdrop) {
        emit('close');
    }
}

const sizeClass = computed(() => ({
    sm: 'max-w-sm',
    md: 'max-w-lg',
    lg: 'max-w-2xl',
    xl: 'max-w-4xl',
    '2xl': 'max-w-6xl',
    full: 'max-w-[calc(100vw-1.5rem)] min-h-[calc(100vh-1.5rem)]',
}[props.size]));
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
                class="fixed inset-0 z-50 flex items-center justify-center p-3 md:p-4 bg-black/45 backdrop-blur-sm overflow-y-auto"
                @mousedown.self="onBackdropClick"
            >
                <Transition
                    appear
                    enter-active-class="transition duration-200 ease-out"
                    enter-from-class="opacity-0 scale-95 translate-y-1"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition duration-150 ease-in"
                    leave-from-class="opacity-100 scale-100"
                    leave-to-class="opacity-0 scale-95"
                >
                    <div
                        ref="panelRef"
                        role="dialog"
                        aria-modal="true"
                        :aria-label="title"
                        tabindex="-1"
                        class="relative w-full my-auto flex flex-col rounded-[var(--radius-xl)] border border-[var(--border-default)] bg-[var(--bg-surface)] shadow-attio-modal overflow-hidden focus:outline-none"
                        :class="sizeClass"
                    >
                        <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] shrink-0">
                            <div class="min-w-0">
                                <h3 class="text-[15px] font-semibold text-[var(--text-primary)]">{{ title }}</h3>
                                <p v-if="description" class="mt-0.5 text-[12.5px] text-[var(--text-secondary)]">{{ description }}</p>
                            </div>
                            <button
                                v-if="showClose"
                                type="button"
                                class="w-8 h-8 rounded-[var(--radius-sm)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] shrink-0"
                                aria-label="Tutup dialog"
                                @click="emit('close')"
                            >
                                <X class="w-4 h-4" aria-hidden="true" />
                            </button>
                        </div>

                        <div class="p-5 flex-1 overflow-y-auto">
                            <slot />
                        </div>

                        <div v-if="$slots.footer" class="px-5 py-3 border-t border-[var(--border-default)] bg-[var(--bg-sidebar)] flex flex-wrap justify-end gap-2 shrink-0">
                            <slot name="footer" />
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
