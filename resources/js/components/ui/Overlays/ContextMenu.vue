<script setup lang="ts">
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition, type VirtualPoint } from '@/composables/useFloatingPosition';
import { nextTick, ref } from 'vue';
import MenuPanel from './MenuPanel.vue';
import type { MenuItem } from './menuTypes';

defineProps<{
    items: MenuItem[];
}>();

const emit = defineEmits<{
    (e: 'select', item: MenuItem): void;
}>();

const open = ref(false);
const point = ref<VirtualPoint | null>(null);
const floatingRef = ref<HTMLElement | null>(null);
const menuPanelRef = ref<InstanceType<typeof MenuPanel> | null>(null);

const { style } = useFloatingPosition({
    floatingRef,
    open,
    placement: 'bottom',
    align: 'start',
    offset: 2,
    virtualPoint: point,
});

function close() {
    open.value = false;
}

function onContextMenu(event: MouseEvent) {
    event.preventDefault();
    point.value = { x: event.clientX, y: event.clientY };
    open.value = true;
    nextTick(() => menuPanelRef.value?.focusFirst());
}

function handleSelect(item: MenuItem) {
    emit('select', item);
    close();
}

useClickOutside(floatingRef, close, open);
useEscapeKey(close, open);
</script>

<template>
    <div @contextmenu="onContextMenu">
        <slot />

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
