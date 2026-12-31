<script setup lang="ts">
import { Link2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

export interface GanttTask {
    id: string | number;
    title: string;
    group?: string;
    startDate: string; // YYYY-MM-DD
    endDate: string; // YYYY-MM-DD
    progress?: number; // 0..100
    tone?: 'brand' | 'success' | 'warning' | 'danger' | 'info' | 'neutral';
    assignee?: string;
    dependsOn?: Array<string | number>;
}

const DAY_MS = 86_400_000;
const WEEKDAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

const props = withDefaults(
    defineProps<{
        tasks: GanttTask[];
        today?: string;
        scale?: 'day' | 'week';
        allowScaleToggle?: boolean;
        title?: string;
    }>(),
    {
        scale: 'day',
        allowScaleToggle: true,
    },
);

const emit = defineEmits<{
    (e: 'select-task', task: GanttTask): void;
}>();

const activeScale = ref<'day' | 'week'>(props.scale);

watch(
    () => props.scale,
    (next) => {
        activeScale.value = next;
    },
);

function parseIso(iso: string): Date {
    const [y, m, d] = iso.split('-').map(Number);
    return new Date(Date.UTC(y || 2026, (m || 1) - 1, d || 1));
}

function addDays(date: Date, days: number): Date {
    return new Date(date.getTime() + days * DAY_MS);
}

function diffDays(a: Date, b: Date): number {
    return Math.round((b.getTime() - a.getTime()) / DAY_MS);
}

function toIso(date: Date): string {
    const y = date.getUTCFullYear();
    const m = String(date.getUTCMonth() + 1).padStart(2, '0');
    const d = String(date.getUTCDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

const dayWidth = computed(() => (activeScale.value === 'day' ? 40 : 20));

const timelineBounds = computed(() => {
    if (props.tasks.length === 0) {
        const base = parseIso(props.today ?? '2026-12-25');
        return { start: addDays(base, -2), totalDays: 14 };
    }

    let minDate = parseIso(props.tasks[0].startDate);
    let maxDate = parseIso(props.tasks[0].endDate);

    for (const task of props.tasks) {
        const s = parseIso(task.startDate);
        const e = parseIso(task.endDate);
        if (s < minDate) minDate = s;
        if (e > maxDate) maxDate = e;
    }

    if (props.today) {
        const t = parseIso(props.today);
        if (t < minDate) minDate = t;
        if (t > maxDate) maxDate = t;
    }

    const start = addDays(minDate, -1);
    const end = addDays(maxDate, 2);
    const totalDays = Math.max(7, diffDays(start, end) + 1);
    return { start, totalDays };
});

const days = computed(() => {
    const list: Array<{ iso: string; day: number; weekday: string; month: string; isWeekend: boolean }> = [];
    for (let i = 0; i < timelineBounds.value.totalDays; i += 1) {
        const d = addDays(timelineBounds.value.start, i);
        const wd = d.getUTCDay();
        list.push({
            iso: toIso(d),
            day: d.getUTCDate(),
            weekday: WEEKDAYS[wd],
            month: MONTHS_SHORT[d.getUTCMonth()],
            isWeekend: wd === 0 || wd === 6,
        });
    }
    return list;
});

const weekChunks = computed(() => {
    const chunks: Array<{ key: string; label: string; span: number }> = [];
    const total = days.value.length;
    for (let i = 0; i < total; i += 7) {
        const first = days.value[i];
        const last = days.value[Math.min(total - 1, i + 6)];
        const span = Math.min(7, total - i);
        chunks.push({
            key: first.iso,
            label: `${first.day} ${first.month} – ${last.day} ${last.month}`,
            span,
        });
    }
    return chunks;
});

const gridWidthPx = computed(() => days.value.length * dayWidth.value);

const todayOffsetPx = computed<number | null>(() => {
    if (!props.today) return null;
    const idx = diffDays(timelineBounds.value.start, parseIso(props.today));
    if (idx < 0 || idx >= days.value.length) return null;
    return idx * dayWidth.value + dayWidth.value / 2;
});

function barStyle(task: GanttTask): Record<string, string> {
    const startIdx = diffDays(timelineBounds.value.start, parseIso(task.startDate));
    const duration = Math.max(1, diffDays(parseIso(task.startDate), parseIso(task.endDate)) + 1);
    return {
        left: `${startIdx * dayWidth.value + 2}px`,
        width: `${Math.max(24, duration * dayWidth.value - 4)}px`,
    };
}

function barClasses(tone?: GanttTask['tone']): { track: string; fill: string } {
    return {
        brand: { track: 'bg-blue-500/20 border-blue-500/45 text-[var(--info-fg)]', fill: 'bg-blue-500/70' },
        info: { track: 'bg-sky-500/20 border-sky-500/45 text-sky-800 dark:text-sky-200', fill: 'bg-sky-500/70' },
        success: { track: 'bg-emerald-500/20 border-emerald-500/45 text-[var(--success-fg)]', fill: 'bg-emerald-500/70' },
        warning: { track: 'bg-amber-500/20 border-amber-500/45 text-[var(--warn-fg)]', fill: 'bg-amber-500/70' },
        danger: { track: 'bg-rose-500/20 border-rose-500/45 text-[var(--danger-fg)]', fill: 'bg-rose-500/70' },
        neutral: { track: 'bg-slate-400/20 border-slate-400/45 text-[var(--text-primary)]', fill: 'bg-slate-500/60' },
    }[tone ?? 'brand'];
}

function dependencyTooltip(task: GanttTask): string {
    if (!task.dependsOn?.length) return '';
    const names = task.dependsOn
        .map((id) => props.tasks.find((t) => t.id === id)?.title ?? String(id))
        .join(', ');
    return `Bergantung pada: ${names}`;
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
        <!-- Toolbar -->
        <div
            v-if="title || allowScaleToggle"
            class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]"
        >
            <h3 v-if="title" class="text-[13.5px] font-semibold text-[var(--text-primary)]">{{ title }}</h3>
            <div v-if="allowScaleToggle" class="inline-flex items-center rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-0.5 ml-auto">
                <button
                    type="button"
                    class="px-2.5 py-1 rounded-[var(--radius-xs)] text-[11.5px] font-medium transition"
                    :class="activeScale === 'day' ? 'bg-[var(--brand-accent-soft)] text-[var(--link-fg)]' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                    @click="activeScale = 'day'"
                >
                    Hari
                </button>
                <button
                    type="button"
                    class="px-2.5 py-1 rounded-[var(--radius-xs)] text-[11.5px] font-medium transition"
                    :class="activeScale === 'week' ? 'bg-[var(--brand-accent-soft)] text-[var(--link-fg)]' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                    @click="activeScale = 'week'"
                >
                    Minggu
                </button>
            </div>
        </div>

        <div class="flex overflow-x-auto">
            <!-- Fixed Left Task Column -->
            <div class="w-56 shrink-0 border-r border-[var(--border-default)] bg-[var(--bg-canvas)] sticky left-0 z-20">
                <div class="h-12 px-3 flex items-center text-[11.5px] font-semibold uppercase tracking-wide text-[var(--text-secondary)] border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                    Tugas / Aktivitas
                </div>
                <button
                    v-for="task in tasks"
                    :key="task.id"
                    type="button"
                    class="w-full h-11 px-3 flex flex-col justify-center text-left border-b border-[var(--border-subtle)] last:border-b-0 hover:bg-[var(--bg-hover)] transition"
                    @click="emit('select-task', task)"
                >
                    <span class="text-[12.5px] font-medium text-[var(--text-primary)] truncate">
                        {{ task.title }}
                    </span>
                    <span v-if="task.assignee || task.group" class="text-[10.5px] text-[var(--text-muted)] truncate">
                        {{ [task.group, task.assignee].filter(Boolean).join(' · ') }}
                    </span>
                </button>
            </div>

            <!-- Scrollable Timeline Grid -->
            <div class="relative flex-1" :style="{ minWidth: `${gridWidthPx}px` }">
                <!-- Timeline Header -->
                <div class="h-12 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] flex">
                    <template v-if="activeScale === 'day'">
                        <div
                            v-for="d in days"
                            :key="d.iso"
                            class="shrink-0 flex flex-col items-center justify-center border-r border-[var(--border-subtle)] text-[10.5px] font-sans tabular-nums"
                            :class="d.isWeekend ? 'bg-[var(--bg-subtle)] text-[var(--text-muted)]' : 'text-[var(--text-secondary)]'"
                            :style="{ width: `${dayWidth}px` }"
                        >
                            <span class="text-[10px] opacity-75">{{ d.weekday }}</span>
                            <span class="font-semibold">{{ d.day }}</span>
                        </div>
                    </template>
                    <template v-else>
                        <div
                            v-for="wk in weekChunks"
                            :key="wk.key"
                            class="shrink-0 flex items-center justify-center border-r border-[var(--border-default)] text-[11px] font-semibold text-[var(--text-secondary)] font-sans tabular-nums px-1 truncate"
                            :style="{ width: `${wk.span * dayWidth}px` }"
                        >
                            {{ wk.label }}
                        </div>
                    </template>
                </div>

                <!-- Today Marker Line -->
                <div
                    v-if="todayOffsetPx !== null"
                    data-today-marker
                    class="pointer-events-none absolute top-0 bottom-0 z-10 w-px border-l-2 border-dashed border-rose-500"
                    :style="{ left: `${todayOffsetPx}px` }"
                >
                    <span class="absolute top-1 left-1/2 -translate-x-1/2 px-1.5 py-0.5 rounded bg-rose-500 text-white text-[9.5px] font-semibold whitespace-nowrap">
                        Hari Ini
                    </span>
                </div>

                <!-- Task Rows -->
                <div class="relative">
                    <div
                        v-for="task in tasks"
                        :key="task.id"
                        class="relative h-11 border-b border-[var(--border-subtle)] last:border-b-0 flex"
                    >
                        <div
                            v-for="d in days"
                            :key="d.iso"
                            class="shrink-0 h-full border-r border-[var(--border-subtle)]/60"
                            :class="d.isWeekend ? 'bg-[var(--bg-subtle)]/50' : ''"
                            :style="{ width: `${dayWidth}px` }"
                        />

                        <!-- Duration Bar -->
                        <button
                            type="button"
                            :data-gantt-bar="task.id"
                            :style="barStyle(task)"
                            :title="`${task.title} (${task.startDate} s.d. ${task.endDate}) — ${task.progress ?? 0}%${task.dependsOn?.length ? ' · ' + dependencyTooltip(task) : ''}`"
                            class="absolute top-2 h-7 rounded-[var(--radius-sm)] border overflow-hidden flex items-center text-left transition hover:brightness-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]"
                            :class="barClasses(task.tone).track"
                            @click="emit('select-task', task)"
                        >
                            <span
                                class="absolute inset-y-0 left-0 transition-all duration-200"
                                :class="barClasses(task.tone).fill"
                                :style="{ width: `${Math.min(100, Math.max(0, task.progress ?? 0))}%` }"
                                aria-hidden="true"
                            />
                            <span class="relative z-10 px-2 flex items-center gap-1.5 text-[11px] font-semibold font-sans tabular-nums text-[var(--text-primary)] truncate">
                                <Link2
                                    v-if="task.dependsOn?.length"
                                    class="w-3 h-3 shrink-0"
                                    aria-hidden="true"
                                />
                                <span>{{ Math.min(100, Math.max(0, task.progress ?? 0)) }}%</span>
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
