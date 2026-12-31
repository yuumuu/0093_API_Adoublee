<script setup lang="ts">
import UiKbd from '@/components/ui/Primitives/UiKbd.vue';
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition, type FloatingPlacement } from '@/composables/useFloatingPosition';
import { ref } from 'vue';

const props = withDefaults(
    defineProps<{
        text: string;
        keys?: string[];
        placement?: FloatingPlacement;
        trigger?: 'hover' | 'click';
    }>(),
    {
        keys: () => [],
        placement: 'top',
        trigger: 'hover',
    },
);

const open = ref(false);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open,
    placement: props.placement,
    align: 'center',
    offset: 8,
});

function close() {
    open.value = false;
}

function onClick() {
    if (props.trigger === 'click') {
        open.value = !open.value;
    }
}

useClickOutside([triggerRef, floatingRef], close, open);
useEscapeKey(close, open);
</script>

<template>
    <span
        ref="triggerRef"
        class="inline-flex"
        @mouseenter="trigger === 'hover' && (open = true)"
        @mouseleave="trigger === 'hover' && (open = false)"
        @focusin="trigger === 'hover' && (open = true)"
        @focusout="trigger === 'hover' && (open = false)"
        @click="onClick"
    >
        <slot />

        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-120 ease-out"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-95"
            >
                <span
                    v-if="open"
                    ref="floatingRef"
                    role="tooltip"
                    :style="style"
                    class="z-[70] pointer-events-none inline-flex items-center gap-2 rounded-[var(--radius-sm)] bg-[var(--tooltip-bg)] px-2.5 py-1.5 text-[11.5px] font-medium text-[var(--tooltip-fg)] shadow-attio-popover whitespace-nowrap"
                >
                    <span>{{ text }}</span>
                    <span v-if="keys.length > 0" class="inline-flex items-center gap-1">
                        <template v-for="(key, idx) in keys" :key="`${key}-${idx}`">
                            <span v-if="idx > 0" class="text-[10.5px] text-[var(--tooltip-muted)]">lalu</span>
                            <UiKbd variant="tooltip">{{ key }}</UiKbd>
                        </template>
                    </span>
                </span>
            </Transition>
        </Teleport>
    </span>
</template>
