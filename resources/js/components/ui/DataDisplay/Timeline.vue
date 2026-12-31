<script setup lang="ts">
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import type { Component } from 'vue';

export type TimelineTone = 'neutral' | 'brand' | 'info' | 'success' | 'warning' | 'danger';

export interface TimelineItem {
    id: string | number;
    title: string;
    timestamp: string;
    actor?: string;
    description?: string;
    icon?: Component;
    badge?: string;
    badgeVariant?: TimelineTone;
    tone?: TimelineTone;
}

withDefaults(
    defineProps<{
        items: TimelineItem[];
        compact?: boolean;
    }>(),
    {
        compact: false,
    },
);

function dotTone(tone?: TimelineTone): string {
    return {
        neutral: 'bg-[var(--text-muted)]',
        brand: 'bg-[var(--brand-accent)]',
        info: 'bg-blue-500',
        success: 'bg-emerald-500',
        warning: 'bg-amber-500',
        danger: 'bg-rose-500',
    }[tone ?? 'neutral'];
}

function iconBoxTone(tone?: TimelineTone): string {
    return {
        neutral: 'border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-secondary)]',
        brand: 'border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)]',
        info: 'border-[var(--info-border)] bg-[var(--info-bg)] text-[var(--info-fg)]',
        success: 'border-[var(--success-border)] bg-[var(--success-bg)] text-[var(--success-fg)]',
        warning: 'border-[var(--warn-border)] bg-[var(--warn-bg)] text-[var(--warn-fg)]',
        danger: 'border-[var(--danger-border)] bg-[var(--danger-bg)] text-[var(--danger-fg)]',
    }[tone ?? 'neutral'];
}
</script>

<template>
    <ol class="relative">
        <li
            v-for="(item, index) in items"
            :key="item.id"
            class="relative flex gap-3"
            :class="index < items.length - 1 ? (compact ? 'pb-3.5' : 'pb-5') : ''"
        >
            <!-- Rail & Marker -->
            <div class="relative flex flex-col items-center shrink-0 w-7">
                <span
                    v-if="index < items.length - 1"
                    class="absolute top-7 bottom-0 left-1/2 -translate-x-1/2 w-px bg-[var(--border-default)]"
                    aria-hidden="true"
                />

                <span
                    v-if="item.icon || $slots.icon"
                    class="relative z-10 w-7 h-7 rounded-full border grid place-items-center shrink-0"
                    :class="iconBoxTone(item.tone)"
                >
                    <slot name="icon" :item="item">
                        <component :is="item.icon" class="w-3.5 h-3.5" aria-hidden="true" />
                    </slot>
                </span>
                <span
                    v-else
                    class="relative z-10 mt-1.5 w-2.5 h-2.5 rounded-full ring-4 ring-[var(--bg-surface)] shrink-0"
                    :class="dotTone(item.tone)"
                    aria-hidden="true"
                />
            </div>

            <!-- Content -->
            <div class="flex-1 min-w-0 pt-0.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <slot name="title" :item="item">
                            <span class="text-[13px] font-semibold text-[var(--text-primary)]">{{ item.title }}</span>
                        </slot>
                        <Badge
                            v-if="item.badge"
                            :variant="item.badgeVariant ?? item.tone ?? 'neutral'"
                            size="sm"
                        >
                            {{ item.badge }}
                        </Badge>
                    </div>
                    <time class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums shrink-0">
                        {{ item.timestamp }}
                    </time>
                </div>

                <p v-if="item.actor" class="text-[12px] text-[var(--text-secondary)] mt-0.5">
                    Oleh {{ item.actor }}
                </p>

                <slot name="description" :item="item">
                    <p v-if="item.description" class="text-[12px] text-[var(--text-muted)] mt-1 leading-relaxed">
                        {{ item.description }}
                    </p>
                </slot>

                <div v-if="$slots.footer" class="mt-2">
                    <slot name="footer" :item="item" />
                </div>
            </div>
        </li>
    </ol>
</template>
