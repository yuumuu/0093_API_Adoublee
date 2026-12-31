<script setup lang="ts">
import { useIconPack, type IconPack } from '@/composables/useIconPack';
import { computed } from 'vue';
import { ICON_REGISTRY, type AppIconName } from './iconRegistry';

const props = withDefaults(
    defineProps<{
        name: AppIconName;
        size?: number | string;
        title?: string;
        pack?: IconPack;
    }>(),
    {
        size: 18,
    },
);

const { iconPack } = useIconPack();

const resolvedComponent = computed(() => {
    const activePack = props.pack ?? iconPack.value;
    return ICON_REGISTRY[activePack]?.[props.name] ?? ICON_REGISTRY.sticker[props.name];
});
</script>

<template>
    <component :is="resolvedComponent" :size="size" :title="title" class="shrink-0" />
</template>
