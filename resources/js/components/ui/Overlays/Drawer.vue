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
        side?: 'right' | 'left' | 'top' | 'bottom';
        size?: 'sm' | 'md' | 'lg';
    }>(),
    {
        side: 'right',
        size: 'md',
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const panelRef = ref<HTMLElement | null>(null);
const isOpen = toRef(props, 'open');

useFocusTrap(panelRef, isOpen);
useEscapeKey(() => emit('close'), isOpen);

const containerAlignClass = computed(() => ({
    right: 'justify-end items-stretch',
    left: 'justify-start items-stretch',
    top: 'items-start justify-stretch flex-col',
    bottom: 'items-end justify-end flex-col',
}[props.side]));

const panelSizeClass = computed(() => {
    if (props.side === 'right' || props.side === 'left') {
        const w = { sm: 'max-w-[300px]', md: 'max-w-[400px]', lg: 'max-w-[540px]' }[props.size];
        const border = props.side === 'right' ? 'border-l' : 'border-r';
        return `h-full w-full ${w} ${border}`;
    }
    const h = { sm: 'max-h-[35vh]', md: 'max-h-[55vh]', lg: 'max-h-[80vh]' }[props.size];
    const border = props.side === 'top' ? 'border-b' : 'border-t';
    return `w-full ${h} ${border}`;
});

const transitionFrom = computed(() => ({
    right: 'translate-x-full',
    left: '-translate-x-full',
    top: '-translate-y-full',
    bottom: 'translate-y-full',
}[props.side]));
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
                class="fixed inset-0 z-50 flex bg-black/45 backdrop-blur-sm"
                :class="containerAlignClass"
                @mousedown.self="emit('close')"
            >
                <Transition
                    appear
                    enter-active-class="transition transform duration-200 ease-out"
                    :enter-from-class="transitionFrom"
                    enter-to-class="translate-x-0 translate-y-0"
                    leave-active-class="transition transform duration-150 ease-in"
                    leave-from-class="translate-x-0 translate-y-0"
                    :leave-to-class="transitionFrom"
                >
                    <aside
                        ref="panelRef"
                        role="dialog"
                        aria-modal="true"
                        :aria-label="title"
                        tabindex="-1"
                        class="relative bg-[var(--bg-surface)] border-[var(--border-default)] shadow-attio-modal flex flex-col focus:outline-none"
                        :class="panelSizeClass"
                    >
                        <div class="flex items-start justify-between gap-2 px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] shrink-0">
                            <div class="min-w-0">
                                <h3 class="text-[14px] font-semibold text-[var(--text-primary)] truncate">{{ title }}</h3>
                                <p v-if="description" class="text-[12px] text-[var(--text-secondary)] mt-0.5">{{ description }}</p>
                            </div>
                            <button
                                type="button"
                                class="w-8 h-8 rounded-[var(--radius-sm)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] shrink-0"
                                aria-label="Tutup panel"
                                @click="emit('close')"
                            >
                                <X class="w-4 h-4" aria-hidden="true" />
                            </button>
                        </div>

                        <div class="flex-1 overflow-y-auto p-4">
                            <slot />
                        </div>

                        <div v-if="$slots.footer" class="px-4 py-3 border-t border-[var(--border-default)] bg-[var(--bg-sidebar)] flex justify-end gap-2 shrink-0">
                            <slot name="footer" />
                        </div>
                    </aside>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
