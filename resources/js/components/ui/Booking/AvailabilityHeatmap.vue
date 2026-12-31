<script setup lang="ts">
import {
    buildCalendarMatrix,
    DAY_NAMES_SHORT_ID,
    formatIsoShortId,
    MONTH_NAMES_ID,
    parseIsoDate,
} from '@/components/ui/Forms/calendarUtils';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

export type AvailabilityLevel = 'high' | 'limited' | 'full';

export interface DayAvailability {
    date: string; // YYYY-MM-DD
    availableSlots: number;
    totalSlots?: number;
    level?: AvailabilityLevel;
    note?: string;
}

const props = withDefaults(
    defineProps<{
        modelValue?: string | null;
        year?: number;
        month?: number; // 0..11
        availability: DayAvailability[];
        allowSelectFull?: boolean;
        showLegend?: boolean;
    }>(),
    {
        modelValue: null,
        allowSelectFull: false,
        showLegend: true,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', date: string | null): void;
    (e: 'select', payload: { date: string; info: DayAvailability | null }): void;
    (e: 'month-change', payload: { year: number; month: number }): void;
}>();

const parsedInit = parseIsoDate(props.modelValue);
const now = new Date();
const viewYear = ref(props.year ?? parsedInit?.year ?? now.getFullYear());
const viewMonth = ref(props.month ?? parsedInit?.month ?? now.getMonth());

watch(
    () => [props.year, props.month],
    ([y, m]) => {
        if (y !== undefined) viewYear.value = y;
        if (m !== undefined) viewMonth.value = m;
    },
);

const availabilityMap = computed(() => {
    const map = new Map<string, DayAvailability>();
    for (const item of props.availability) {
        map.set(item.date, item);
    }
    return map;
});

const matrix = computed(() => buildCalendarMatrix(viewYear.value, viewMonth.value));

function resolveLevel(info?: DayAvailability): AvailabilityLevel | null {
    if (!info) return null;
    if (info.level) return info.level;
    if (info.availableSlots <= 0) return 'full';
    if (info.totalSlots && info.totalSlots > 0) {
        const ratio = info.availableSlots / info.totalSlots;
        return ratio > 0.4 ? 'high' : 'limited';
    }
    return info.availableSlots >= 4 ? 'high' : 'limited';
}

function cellClasses(iso: string, inCurrentMonth: boolean): string {
    const info = availabilityMap.value.get(iso);
    const level = resolveLevel(info);
    const isSelected = props.modelValue === iso;

    if (!inCurrentMonth) {
        return 'text-[var(--text-muted)] opacity-35 border-transparent bg-transparent';
    }
    if (isSelected) {
        return 'bg-[var(--btn-primary-bg)] border-[var(--brand-accent)] text-white font-semibold shadow-attio-xs';
    }
    if (level === 'high') {
        return 'bg-emerald-500/10 border-emerald-500/25 text-[var(--text-primary)] hover:bg-emerald-500/20';
    }
    if (level === 'limited') {
        return 'bg-amber-500/12 border-amber-500/30 text-[var(--text-primary)] hover:bg-amber-500/22';
    }
    if (level === 'full') {
        return 'bg-[var(--bg-subtle)] border-[var(--border-default)] text-[var(--text-muted)]';
    }
    return 'bg-[var(--bg-surface)] border-[var(--border-subtle)] text-[var(--text-primary)] hover:bg-[var(--bg-hover)]';
}

function dotClass(iso: string): string {
    const info = availabilityMap.value.get(iso);
    const level = resolveLevel(info);
    if (props.modelValue === iso) return 'bg-white';
    if (level === 'high') return 'bg-emerald-500';
    if (level === 'limited') return 'bg-amber-500';
    if (level === 'full') return 'bg-[var(--text-muted)]';
    return '';
}

function isDisabled(iso: string, inCurrentMonth: boolean): boolean {
    if (!inCurrentMonth) return true;
    const info = availabilityMap.value.get(iso);
    return !props.allowSelectFull && resolveLevel(info) === 'full';
}

function shiftMonth(delta: number) {
    const d = new Date(viewYear.value, viewMonth.value + delta, 1);
    viewYear.value = d.getFullYear();
    viewMonth.value = d.getMonth();
    emit('month-change', { year: viewYear.value, month: viewMonth.value });
}

function selectDate(iso: string, inCurrentMonth: boolean) {
    if (isDisabled(iso, inCurrentMonth)) return;
    const info = availabilityMap.value.get(iso) ?? null;
    emit('update:modelValue', iso);
    emit('select', { date: iso, info });
}

const selectedInfo = computed(() =>
    props.modelValue ? availabilityMap.value.get(props.modelValue) ?? null : null,
);
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 space-y-3">
        <!-- Header Navigation -->
        <div class="flex items-center justify-between gap-2">
            <button
                type="button"
                aria-label="Bulan sebelumnya"
                class="w-7 h-7 rounded-[var(--radius-xs)] border border-[var(--border-default)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                @click="shiftMonth(-1)"
            >
                <ChevronLeft class="w-4 h-4" aria-hidden="true" />
            </button>

            <h3 class="text-[13.5px] font-semibold text-[var(--text-primary)] font-sans tabular-nums">
                {{ MONTH_NAMES_ID[viewMonth] }} {{ viewYear }}
            </h3>

            <button
                type="button"
                aria-label="Bulan berikutnya"
                class="w-7 h-7 rounded-[var(--radius-xs)] border border-[var(--border-default)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                @click="shiftMonth(1)"
            >
                <ChevronRight class="w-4 h-4" aria-hidden="true" />
            </button>
        </div>

        <!-- Day Names -->
        <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold text-[var(--text-muted)]">
            <span v-for="day in DAY_NAMES_SHORT_ID" :key="day" class="py-1">{{ day }}</span>
        </div>

        <!-- Calendar Grid -->
        <div class="grid grid-cols-7 gap-1">
            <button
                v-for="cell in matrix"
                :key="cell.iso"
                type="button"
                :disabled="isDisabled(cell.iso, cell.inCurrentMonth)"
                :data-heatmap-date="cell.iso"
                :data-heatmap-level="resolveLevel(availabilityMap.get(cell.iso)) ?? 'none'"
                :title="
                    availabilityMap.get(cell.iso)
                        ? `${formatIsoShortId(cell.iso)}: ${availabilityMap.get(cell.iso)?.availableSlots} slot tersedia`
                        : formatIsoShortId(cell.iso)
                "
                class="h-10 rounded-[var(--radius-sm)] border flex flex-col items-center justify-center gap-0.5 text-[12px] font-sans tabular-nums transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]/40 disabled:cursor-not-allowed"
                :class="cellClasses(cell.iso, cell.inCurrentMonth)"
                @click="selectDate(cell.iso, cell.inCurrentMonth)"
            >
                <span :class="cell.isToday && modelValue !== cell.iso ? 'underline font-bold' : ''">
                    {{ cell.day }}
                </span>
                <span
                    v-if="cell.inCurrentMonth && dotClass(cell.iso)"
                    class="w-1.5 h-1.5 rounded-full"
                    :class="dotClass(cell.iso)"
                    aria-hidden="true"
                />
            </button>
        </div>

        <!-- Legend & Selected Summary -->
        <div class="pt-2.5 border-t border-[var(--border-subtle)] flex flex-wrap items-center justify-between gap-2 text-[11.5px]">
            <div v-if="showLegend" class="flex flex-wrap items-center gap-3 text-[var(--text-secondary)]">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500" aria-hidden="true" />
                    Banyak Slot
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-500" aria-hidden="true" />
                    Terbatas
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[var(--text-muted)]" aria-hidden="true" />
                    Penuh
                </span>
            </div>

            <span v-if="modelValue" class="text-[var(--text-primary)] font-medium font-sans tabular-nums ml-auto">
                {{ formatIsoShortId(modelValue) }}
                <template v-if="selectedInfo">
                    · {{ selectedInfo.availableSlots }} slot
                </template>
            </span>
        </div>
    </div>
</template>
