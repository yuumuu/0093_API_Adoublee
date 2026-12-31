<script setup lang="ts">
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition, type FloatingAlign, type FloatingPlacement } from '@/composables/useFloatingPosition';
import { onBeforeUnmount, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        trigger?: 'click' | 'hover';
        placement?: FloatingPlacement;
        align?: FloatingAlign;
        offset?: number;
    }>(),
    {
        trigger: 'click',
        placement: 'bottom',
        align: 'start',
        offset: 6,
    },
);

const open = ref(false);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);
let hoverTimer: ReturnType<typeof setTimeout> | null = null;

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open,
    placement: props.placement,
    align: props.align,
    offset: props.offset,
});

function clearHoverTimer() {
    if (hoverTimer) {
        clearTimeout(hoverTimer);
        hoverTimer = null;
    }
}

function close() {
    clearHoverTimer();
    open.value = false;
}

function onTriggerClick() {
    if (props.trigger === 'click') {
        open.value = !open.value;
    }
}

function onMouseEnter() {
    if (props.trigger !== 'hover') return;
    clearHoverTimer();
    open.value = true;
}

function onMouseLeave() {
    if (props.trigger !== 'hover') return;
    clearHoverTimer();
    hoverTimer = setTimeout(() => {
        open.value = false;
    }, 120);
}

useClickOutside([triggerRef, floatingRef], close, open);
useEscapeKey(close, open);
onBeforeUnmount(clearHoverTimer);
</script>

<template>
    <div
        ref="triggerRef"
        class="inline-flex"
        @mouseenter="onMouseEnter"
        @mouseleave="onMouseLeave"
    >
        <div @click="onTriggerClick">
            <slot name="trigger" :open="open" />
        </div>

        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-95"
            >
                <div
                    v-if="open"
                    ref="floatingRef"
                    :style="style"
                    class="z-50 min-w-[220px] rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-2 shadow-attio-popover"
                    @mouseenter="onMouseEnter"
                    @mouseleave="onMouseLeave"
                >
                    <slot :close="close" />
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
