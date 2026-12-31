<script setup lang="ts">
import type { AppIconName } from '@/components/iconRegistry';
import StickerIcon from '@/components/ui/Primitives/StickerIcon.vue';

withDefaults(
    defineProps<{
        title: string;
        description?: string;
        icon?: AppIconName;
        sticker?: AppIconName;
    }>(),
    {
        icon: 'empty-folder',
    },
);
</script>

<template>
    <div class="py-12 px-4 text-center flex flex-col items-center gap-2.5">
        <slot name="sticker">
            <StickerIcon :name="sticker ?? icon" size="lg" />
        </slot>
        <h3 class="text-[14px] font-semibold text-[var(--text-primary)]">{{ title }}</h3>
        <p v-if="description" class="max-w-sm text-[12.5px] text-[var(--text-secondary)]">
            {{ description }}
        </p>
        <div v-if="$slots.action" class="pt-1">
            <slot name="action" />
        </div>
    </div>
</template>
