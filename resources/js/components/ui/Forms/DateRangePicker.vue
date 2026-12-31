<script setup lang="ts">
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition } from '@/composables/useFloatingPosition';
import { CalendarRange, ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    buildCalendarMatrix,
    DAY_NAMES_SHORT_ID,
    defaultRangePresets,
    formatIsoShortId,
    getTodayIso,
    MONTH_NAMES_ID,
    parseIsoDate,
    type DateRangePreset,
    type DateRangeValue,
} from './calendarUtils';

const props = withDefaults(
    defineProps<{
        modelValue: DateRangeValue;
        id?: string;
        label?: string;
        placeholder?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
        minDate?: string;
        maxDate?: string;
        disabledDates?: (iso: string) => boolean;
        presets?: DateRangePreset[];
    }>(),
    {
        placeholder: 'Pilih rentang tanggal...',
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: DateRangeValue): void;
}>();

const open = ref(false);
const hoverDate = ref<string | null>(null);
const pickingEnd = ref(false);
const initial = parseIsoDate(props.modelValue.start) ?? parseIsoDate(getTodayIso())!;
const viewYear = ref(initial.year);
const viewMonth = ref(initial.month);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);

const presetList = computed(() => props.presets ?? defaultRangePresets());
const cells = computed(() => buildCalendarMatrix(viewYear.value, viewMonth.value));

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open,
    placement: 'bottom',
    align: 'start',
    offset: 6,
});

const displayText = computed(() => {
    if (props.modelValue.start && props.modelValue.end) {
        return `${formatIsoShortId(props.modelValue.start)} – ${formatIsoShortId(props.modelValue.end)}`;
    }
    if (props.modelValue.start) {
        return `${formatIsoShortId(props.modelValue.start)} – ...`;
    }
    return '';
});

function isDateDisabled(iso: string): boolean {
    if (props.minDate && iso < props.minDate) return true;
    if (props.maxDate && iso > props.maxDate) return true;
    if (props.disabledDates && props.disabledDates(iso)) return true;
    return false;
}

function inRange(iso: string): boolean {
    const start = props.modelValue.start;
    const end = pickingEnd.value ? hoverDate.value : props.modelValue.end;
    if (!start || !end) return false;
    const [low, high] = start <= end ? [start, end] : [end, start];
    return iso > low && iso < high;
}

function isEdge(iso: string): boolean {
    return iso === props.modelValue.start || iso === props.modelValue.end;
}

function shiftMonth(delta: number) {
    const d = new Date(viewYear.value, viewMonth.value + delta, 1);
    viewYear.value = d.getFullYear();
    viewMonth.value = d.getMonth();
}

function pickDate(iso: string) {
    if (isDateDisabled(iso)) return;
    if (!pickingEnd.value || !props.modelValue.start) {
        emit('update:modelValue', { start: iso, end: null });
        pickingEnd.value = true;
    } else {
        const [low, high] = props.modelValue.start <= iso ? [props.modelValue.start, iso] : [iso, props.modelValue.start];
        emit('update:modelValue', { start: low, end: high });
        pickingEnd.value = false;
        open.value = false;
    }
}

function applyPreset(preset: DateRangePreset) {
    const range = preset.getRange();
    emit('update:modelValue', range);
    pickingEnd.value = false;
    open.value = false;
}

useClickOutside([triggerRef, floatingRef], () => (open.value = false), open);
useEscapeKey(() => (open.value = false), open);
</script>

<template>
    <div class="space-y-1">
        <label v-if="label" :for="id" class="block text-[12px] font-medium text-[var(--text-secondary)]">
            {{ label }}
        </label>

        <div ref="triggerRef" class="relative">
            <button
                :id="id"
                type="button"
                :disabled="disabled"
                :aria-expanded="open"
                class="w-full h-[var(--control-md)] flex items-center gap-2 rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] px-3 text-[13px] transition focus-visible:outline-none focus-visible:ring-2 disabled:bg-[var(--bg-subtle)] disabled:text-[var(--text-secondary)] disabled:cursor-not-allowed"
                :class="error
                    ? 'border-[var(--danger-border)] focus-visible:ring-[var(--danger-fg)]/25'
                    : 'border-[var(--border-strong)] focus-visible:border-[var(--brand-accent)] focus-visible:ring-[var(--brand-accent)]/20'"
                @click="!disabled && (open = !open)"
            >
                <CalendarRange class="w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                <span class="tabular-nums truncate" :class="displayText ? 'text-[var(--text-primary)] font-medium' : 'text-[var(--text-muted)]'">
                    {{ displayText || placeholder }}
                </span>
            </button>

            <Teleport to="body">
                <div
                    v-if="open"
                    ref="floatingRef"
                    :style="style"
                    class="z-50 flex flex-col sm:flex-row rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] shadow-attio-popover overflow-hidden"
                >
                    <!-- Preset Rentang Waktu -->
                    <div class="sm:w-40 p-2 border-b sm:border-b-0 sm:border-r border-[var(--border-default)] bg-[var(--bg-sidebar)] flex sm:flex-col gap-1 overflow-x-auto">
                        <button
                            v-for="preset in presetList"
                            :key="preset.key"
                            type="button"
                            class="whitespace-nowrap text-left px-2.5 py-1.5 rounded-[var(--radius-xs)] text-[12px] font-medium text-[var(--text-secondary)] hover:bg-[var(--bg-active)] hover:text-[var(--text-primary)] transition"
                            @click="applyPreset(preset)"
                        >
                            {{ preset.label }}
                        </button>
                    </div>

                    <!-- Kalender -->
                    <div class="w-[280px] p-3 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <button type="button" aria-label="Bulan sebelumnya" class="w-7 h-7 rounded grid place-items-center hover:bg-[var(--bg-hover)]" @click="shiftMonth(-1)">
                                <ChevronLeft class="w-4 h-4" aria-hidden="true" />
                            </button>
                            <span class="text-[12.5px] font-semibold tabular-nums">
                                {{ MONTH_NAMES_ID[viewMonth] }} {{ viewYear }}
                            </span>
                            <button type="button" aria-label="Bulan berikutnya" class="w-7 h-7 rounded grid place-items-center hover:bg-[var(--bg-hover)]" @click="shiftMonth(1)">
                                <ChevronRight class="w-4 h-4" aria-hidden="true" />
                            </button>
                        </div>

                        <div class="grid grid-cols-7 gap-0.5 text-center">
                            <span v-for="day in DAY_NAMES_SHORT_ID" :key="day" class="text-[10.5px] font-semibold text-[var(--text-muted)] py-1">
                                {{ day }}
                            </span>
                            <button
                                v-for="cell in cells"
                                :key="cell.iso"
                                type="button"
                                :disabled="isDateDisabled(cell.iso)"
                                class="h-8 text-[12px] tabular-nums transition disabled:opacity-30 disabled:cursor-not-allowed"
                                :class="[
                                    isEdge(cell.iso)
                                        ? 'rounded-[var(--radius-xs)] bg-[var(--btn-primary-bg)] text-white font-semibold'
                                        : inRange(cell.iso)
                                            ? 'bg-[var(--brand-accent-soft)] text-[var(--link-fg)]'
                                            : cell.inCurrentMonth
                                                ? 'rounded-[var(--radius-xs)] text-[var(--text-primary)] hover:bg-[var(--bg-hover)]'
                                                : 'rounded-[var(--radius-xs)] text-[var(--text-muted)] hover:bg-[var(--bg-hover)]',
                                ]"
                                @mouseenter="hoverDate = cell.iso"
                                @click="pickDate(cell.iso)"
                            >
                                {{ cell.day }}
                            </button>
                        </div>
                    </div>
                </div>
            </Teleport>
        </div>

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
        <p v-else-if="hint" class="text-[11.5px] text-[var(--text-muted)]">{{ hint }}</p>
    </div>
</template>
