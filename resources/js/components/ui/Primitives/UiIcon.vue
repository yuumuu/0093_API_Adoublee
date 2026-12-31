<script setup lang="ts">
import { computed } from 'vue';
import { UI_ICON_PATHS, type UiIconName } from './uiIconRegistry';

export type UiIconSize = 'xs' | 'sm' | 'md' | 'lg';

const props = withDefaults(
    defineProps<{
        name?: UiIconName;
        size?: UiIconSize;
        strokeWidth?: number;
        title?: string;
    }>(),
    {
        size: 'sm',
        strokeWidth: 2,
    },
);

const sizeClass = computed(
    () =>
        ({
            xs: 'w-3.5 h-3.5',
            sm: 'w-4 h-4',
            md: 'w-5 h-5',
            lg: 'w-6 h-6',
        })[props.size],
);

const inner = computed(() => (props.name ? UI_ICON_PATHS[props.name] : ''));
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        :stroke-width="strokeWidth"
        stroke-linecap="round"
        stroke-linejoin="round"
        class="shrink-0"
        :class="sizeClass"
        :role="title ? 'img' : undefined"
        :aria-label="title"
        :aria-hidden="title ? undefined : 'true'"
        data-ui-icon
    >
        <title v-if="title">{{ title }}</title>
        <g v-if="name" v-html="inner" />
        <slot v-else />
    </svg>
</template>
