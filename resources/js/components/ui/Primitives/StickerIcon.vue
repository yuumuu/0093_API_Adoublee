<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import type { AppIconName } from '@/components/iconRegistry';
import { computed } from 'vue';

export type StickerIconSize = 'sm' | 'md' | 'lg' | 'xl';

const props = withDefaults(
    defineProps<{
        name?: AppIconName;
        size?: StickerIconSize;
        interactive?: boolean;
        title?: string;
    }>(),
    {
        size: 'md',
        interactive: false,
    },
);

const sizeClass = computed(
    () =>
        ({
            sm: 'w-8 h-8',
            md: 'w-12 h-12',
            lg: 'w-16 h-16',
            xl: 'w-24 h-24',
        })[props.size],
);

const pixelSize = computed(
    () =>
        ({
            sm: 32,
            md: 48,
            lg: 64,
            xl: 96,
        })[props.size],
);
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center justify-center drop-shadow-sm [&>svg]:w-full [&>svg]:h-full"
        :class="[sizeClass, interactive ? 'hover:scale-105 transition-transform duration-200' : '']"
        :role="title ? 'img' : undefined"
        :aria-label="title"
        :aria-hidden="title ? undefined : 'true'"
        data-sticker-icon
    >
        <slot>
            <AppIcon v-if="name" :name="name" :size="pixelSize" :title="title" />
        </slot>
    </span>
</template>
