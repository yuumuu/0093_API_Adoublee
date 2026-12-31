<script setup lang="ts">
import { computed, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        name: string;
        src?: string | null;
        alt?: string;
        size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl';
        status?: 'online' | 'offline' | 'busy' | 'away' | null;
    }>(),
    {
        src: null,
        alt: undefined,
        size: 'md',
        status: null,
    },
);

const imageFailed = ref(false);
watch(() => props.src, () => {
    imageFailed.value = false;
});

const initials = computed(() => {
    const parts = props.name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return '?';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0].charAt(0)}${parts[parts.length - 1].charAt(0)}`.toUpperCase();
});

const paletteClasses = [
    'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-800/60',
    'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-800/60',
    'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-500/15 dark:text-violet-300 dark:border-violet-800/60',
    'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-700/60',
    'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-800/60',
];

const colorClass = computed(() => {
    let sum = 0;
    for (let i = 0; i < props.name.length; i++) sum += props.name.charCodeAt(i);
    return paletteClasses[sum % paletteClasses.length];
});

const sizeClass = computed(() => ({
    xs: 'w-6 h-6 text-[10px]',
    sm: 'w-7 h-7 text-[11px]',
    md: 'w-9 h-9 text-[12px]',
    lg: 'w-11 h-11 text-[14px]',
    xl: 'w-14 h-14 text-[17px]',
}[props.size]));

const statusSizeClass = computed(() => ({
    xs: 'w-1.5 h-1.5 ring-1',
    sm: 'w-2 h-2 ring-[1.5px]',
    md: 'w-2.5 h-2.5 ring-2',
    lg: 'w-3 h-3 ring-2',
    xl: 'w-3.5 h-3.5 ring-2',
}[props.size]));

const statusColorClass = computed(() => ({
    online: 'bg-emerald-500',
    offline: 'bg-slate-400',
    busy: 'bg-rose-500',
    away: 'bg-amber-500',
}[props.status ?? 'offline']));
</script>

<template>
    <span class="relative inline-flex shrink-0" :title="name">
        <span
            class="inline-flex items-center justify-center rounded-full border font-semibold overflow-hidden select-none"
            :class="[sizeClass, colorClass]"
        >
            <img
                v-if="src && !imageFailed"
                :src="src"
                :alt="alt || name"
                class="w-full h-full object-cover"
                @error="imageFailed = true"
            />
            <span v-else>{{ initials }}</span>
        </span>

        <span
            v-if="status"
            class="absolute bottom-0 right-0 rounded-full ring-[var(--bg-canvas)]"
            :class="[statusSizeClass, statusColorClass]"
            :aria-label="`Status: ${status}`"
        />
    </span>
</template>
