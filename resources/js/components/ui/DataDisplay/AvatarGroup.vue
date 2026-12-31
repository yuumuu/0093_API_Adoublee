<script setup lang="ts">
import { computed } from 'vue';
import Avatar from './Avatar.vue';

export interface AvatarGroupItem {
    name: string;
    src?: string | null;
    status?: 'online' | 'offline' | 'busy' | 'away' | null;
}

const props = withDefaults(
    defineProps<{
        items: AvatarGroupItem[];
        max?: number;
        size?: 'xs' | 'sm' | 'md' | 'lg';
    }>(),
    {
        max: 4,
        size: 'md',
    },
);

const visibleItems = computed(() => props.items.slice(0, Math.max(1, props.max)));
const overflowCount = computed(() => Math.max(0, props.items.length - visibleItems.value.length));

const overflowSizeClass = computed(() => ({
    xs: 'w-6 h-6 text-[10px]',
    sm: 'w-7 h-7 text-[10.5px]',
    md: 'w-9 h-9 text-[11.5px]',
    lg: 'w-11 h-11 text-[13px]',
}[props.size]));
</script>

<template>
    <div class="inline-flex items-center -space-x-2">
        <Avatar
            v-for="(item, idx) in visibleItems"
            :key="`${item.name}-${idx}`"
            :name="item.name"
            :src="item.src"
            :status="item.status"
            :size="size"
            class="rounded-full ring-2 ring-[var(--bg-canvas)]"
        />
        <span
            v-if="overflowCount > 0"
            class="inline-flex items-center justify-center rounded-full border border-[var(--border-default)] bg-[var(--bg-subtle)] font-semibold tabular-nums text-[var(--text-secondary)] ring-2 ring-[var(--bg-canvas)]"
            :class="overflowSizeClass"
            :aria-label="`${overflowCount} anggota lainnya`"
        >
            +{{ overflowCount }}
        </span>
    </div>
</template>
