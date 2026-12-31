<script setup lang="ts">
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition, type FloatingAlign, type FloatingPlacement } from '@/composables/useFloatingPosition';
import { nextTick, ref } from 'vue';
import MenuPanel from './MenuPanel.vue';
import type { MenuItem } from './menuTypes';

const props = withDefaults(
    defineProps<{
        items: MenuItem[];
        placement?: FloatingPlacement;
        align?: FloatingAlign;
    }>(),
    {
        placement: 'bottom',
        align: 'start',
    },
);

const emit = defineEmits<{
    (e: 'select', item: MenuItem): void;
}>();

const open = ref(false);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);
const menuPanelRef = ref<InstanceType<typeof MenuPanel> | null>(null);

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open,
    placement: props.placement,
    align: props.align,
    offset: 6,
});

function close() {
    open.value = false;
}

function toggle() {
    open.value = !open.value;
    if (open.value) {
        nextTick(() => menuPanelRef.value?.focusFirst());
    }
}

function handleSelect(item: MenuItem) {
    emit('select', item);
    close();
}

useClickOutside([triggerRef, floatingRef], close, open);
useEscapeKey(close, open);
</script>

<template>
    <div ref="triggerRef" class="inline-flex">
        <div @click="toggle" @keydown.enter.prevent="toggle" @keydown.space.prevent="toggle" @keydown.down.prevent="() => { if (!open) toggle(); }">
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
                <div v-if="open" ref="floatingRef" :style="style" class="z-50">
                    <MenuPanel
                        ref="menuPanelRef"
                        :items="items"
                        @select="handleSelect"
                        @close-all="close"
                    />
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
