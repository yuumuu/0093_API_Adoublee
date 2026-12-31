<script setup lang="ts">
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition } from '@/composables/useFloatingPosition';
import { Clock, MapPin, User, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

export type ScheduleTone = 'brand' | 'success' | 'warning' | 'danger' | 'info' | 'neutral';

export interface ScheduleEvent {
    id: string | number;
    title: string;
    dayIndex: 0 | 1 | 2 | 3 | 4 | 5 | 6;
    startHour: number;
    endHour: number;
    tone?: ScheduleTone;
    location?: string;
    organizer?: string;
    status?: string;
    description?: string;
}

const props = withDefaults(
    defineProps<{
        events: ScheduleEvent[];
        startHour?: number;
        endHour?: number;
        hourHeight?: number;
        dayLabels?: string[];
        weekLabel?: string;
        activeDayIndex?: number | null;
    }>(),
    {
        startHour: 7,
        endHour: 18,
        hourHeight: 52,
        dayLabels: () => ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
        activeDayIndex: null,
    },
);

const emit = defineEmits<{
    (e: 'select-event', event: ScheduleEvent): void;
}>();

const hours = computed(() => {
    const list: number[] = [];
    for (let h = props.startHour; h <= props.endHour; h += 1) {
        list.push(h);
    }
    return list;
});

const totalGridHeight = computed(() => Math.max(1, props.endHour - props.startHour) * props.hourHeight);

function formatHour(hour: number): string {
    const whole = Math.floor(hour);
    const mins = Math.round((hour - whole) * 60);
    return `${String(whole).padStart(2, '0')}:${String(mins).padStart(2, '0')}`;
}

function eventsForDay(dayIdx: number): ScheduleEvent[] {
    return props.events.filter((e) => e.dayIndex === dayIdx);
}

function eventStyle(ev: ScheduleEvent): Record<string, string> {
    const clampedStart = Math.max(props.startHour, ev.startHour);
    const clampedEnd = Math.min(props.endHour, Math.max(clampedStart + 0.5, ev.endHour));
    const top = (clampedStart - props.startHour) * props.hourHeight + 2;
    const height = Math.max(24, (clampedEnd - clampedStart) * props.hourHeight - 4);
    return {
        top: `${top}px`,
        height: `${height}px`,
    };
}

function toneClasses(tone?: ScheduleTone): string {
    return {
        brand: 'border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)]',
        success: 'border-[var(--success-border)] bg-[var(--success-bg)] text-[var(--success-fg)]',
        warning: 'border-[var(--warn-border)] bg-[var(--warn-bg)] text-[var(--warn-fg)]',
        danger: 'border-[var(--danger-border)] bg-[var(--danger-bg)] text-[var(--danger-fg)]',
        info: 'border-[var(--info-border)] bg-[var(--info-bg)] text-[var(--info-fg)]',
        neutral: 'border-[var(--border-strong)] bg-[var(--bg-subtle)] text-[var(--text-primary)]',
    }[tone ?? 'brand'];
}

function badgeVariant(tone?: ScheduleTone): 'brand' | 'success' | 'warning' | 'danger' | 'info' | 'neutral' {
    return tone ?? 'brand';
}

// Detail popover
const activeEvent = ref<ScheduleEvent | null>(null);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);
const popoverOpen = computed(() => activeEvent.value !== null);

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open: popoverOpen,
    placement: 'right',
    align: 'start',
    offset: 8,
});

function closePopover() {
    activeEvent.value = null;
}

useClickOutside([triggerRef, floatingRef], closePopover, popoverOpen);
useEscapeKey(closePopover, popoverOpen);

function onEventClick(ev: ScheduleEvent, event: MouseEvent) {
    triggerRef.value = event.currentTarget instanceof HTMLElement ? event.currentTarget : null;
    activeEvent.value = activeEvent.value?.id === ev.id ? null : ev;
    emit('select-event', ev);
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
        <div
            v-if="weekLabel"
            class="px-4 py-2.5 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] flex items-center justify-between gap-2"
        >
            <h3 class="text-[13.5px] font-semibold text-[var(--text-primary)]">{{ weekLabel }}</h3>
            <span class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums">
                {{ events.length }} agenda terdaftar
            </span>
        </div>

        <div class="overflow-x-auto">
            <div class="min-w-[760px]">
                <!-- Day Headers -->
                <div class="grid grid-cols-[64px_repeat(7,minmax(0,1fr))] border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                    <div class="h-10 border-r border-[var(--border-default)]" />
                    <div
                        v-for="(label, idx) in dayLabels.slice(0, 7)"
                        :key="label"
                        class="h-10 px-2 flex items-center justify-center text-[12px] font-semibold border-r border-[var(--border-subtle)] last:border-r-0"
                        :class="
                            activeDayIndex === idx
                                ? 'bg-[var(--brand-accent-soft)] text-[var(--link-fg)]'
                                : 'text-[var(--text-secondary)]'
                        "
                    >
                        {{ label }}
                    </div>
                </div>

                <!-- Grid Body -->
                <div class="grid grid-cols-[64px_repeat(7,minmax(0,1fr))]" :style="{ height: `${totalGridHeight}px` }">
                    <!-- Hour Axis -->
                    <div class="relative border-r border-[var(--border-default)] bg-[var(--bg-canvas)]">
                        <div
                            v-for="hour in hours.slice(0, -1)"
                            :key="hour"
                            class="absolute inset-x-0 flex justify-end pr-2 -mt-2 text-[10.5px] font-medium text-[var(--text-muted)] font-sans tabular-nums"
                            :style="{ top: `${(hour - startHour) * hourHeight + 10}px` }"
                        >
                            {{ formatHour(hour) }}
                        </div>
                    </div>

                    <!-- Day Columns -->
                    <div
                        v-for="dayIdx in 7"
                        :key="dayIdx"
                        class="relative border-r border-[var(--border-subtle)] last:border-r-0"
                        :class="activeDayIndex === dayIdx - 1 ? 'bg-[var(--brand-accent-soft)]/25' : ''"
                    >
                        <!-- Hour Horizontal Lines -->
                        <div
                            v-for="hour in hours.slice(0, -1)"
                            :key="hour"
                            class="border-b border-[var(--border-subtle)]/80"
                            :style="{ height: `${hourHeight}px` }"
                        />

                        <!-- Event Blocks -->
                        <button
                            v-for="ev in eventsForDay(dayIdx - 1)"
                            :key="ev.id"
                            type="button"
                            :data-schedule-event="ev.id"
                            :style="eventStyle(ev)"
                            class="absolute left-1 right-1 rounded-[var(--radius-sm)] border px-2 py-1 text-left overflow-hidden shadow-attio-xs transition hover:brightness-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]"
                            :class="toneClasses(ev.tone)"
                            @click="onEventClick(ev, $event)"
                        >
                            <div class="text-[11px] font-semibold leading-tight truncate">
                                {{ ev.title }}
                            </div>
                            <div class="text-[10px] opacity-80 font-sans tabular-nums truncate mt-0.5">
                                {{ formatHour(ev.startHour) }}–{{ formatHour(ev.endHour) }}
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Event Detail Popover -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-120 ease-out"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-95"
            >
                <div
                    v-if="activeEvent"
                    ref="floatingRef"
                    role="dialog"
                    aria-label="Detail jadwal"
                    :style="style"
                    class="z-[70] w-72 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-3.5 shadow-attio-popover space-y-2.5"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 space-y-1">
                            <h4 class="text-[13.5px] font-semibold text-[var(--text-primary)] leading-snug">
                                {{ activeEvent.title }}
                            </h4>
                            <Badge v-if="activeEvent.status" :variant="badgeVariant(activeEvent.tone)" size="sm">
                                {{ activeEvent.status }}
                            </Badge>
                        </div>
                        <button
                            type="button"
                            aria-label="Tutup detail jadwal"
                            class="w-6 h-6 shrink-0 rounded-[var(--radius-xs)] grid place-items-center text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]"
                            @click="closePopover"
                        >
                            <X class="w-3.5 h-3.5" aria-hidden="true" />
                        </button>
                    </div>

                    <div class="space-y-1.5 text-[12px] text-[var(--text-secondary)]">
                        <div class="flex items-center gap-2 font-sans tabular-nums">
                            <Clock class="w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                            <span>
                                {{ dayLabels[activeEvent.dayIndex] }}, {{ formatHour(activeEvent.startHour) }} – {{ formatHour(activeEvent.endHour) }}
                            </span>
                        </div>
                        <div v-if="activeEvent.location" class="flex items-center gap-2">
                            <MapPin class="w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                            <span>{{ activeEvent.location }}</span>
                        </div>
                        <div v-if="activeEvent.organizer" class="flex items-center gap-2">
                            <User class="w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                            <span>{{ activeEvent.organizer }}</span>
                        </div>
                    </div>

                    <p v-if="activeEvent.description" class="text-[12px] text-[var(--text-muted)] leading-relaxed border-t border-[var(--border-subtle)] pt-2">
                        {{ activeEvent.description }}
                    </p>

                    <div v-if="$slots['event-actions']" class="pt-1 flex justify-end gap-1.5">
                        <slot name="event-actions" :event="activeEvent" :close="closePopover" />
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
