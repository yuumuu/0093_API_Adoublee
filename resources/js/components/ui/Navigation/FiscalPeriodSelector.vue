<script setup lang="ts">
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition } from '@/composables/useFloatingPosition';
import { CalendarDays, ChevronLeft, ChevronRight, Lock } from 'lucide-vue-next';
import { computed, ref } from 'vue';

export type FiscalPeriodMode = 'month' | 'quarter';
export type FiscalPeriodStatus = 'open' | 'locked';

export interface FiscalPeriodValue {
    year: number;
    month?: number; // 1..12
    quarter?: 1 | 2 | 3 | 4;
}

const MONTHS = [
    'Januari', 'Februari', 'Maret', 'April',
    'Mei', 'Juni', 'Juli', 'Agustus',
    'September', 'Oktober', 'November', 'Desember',
];
const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const QUARTER_ROMAN = ['I', 'II', 'III', 'IV'];

const props = withDefaults(
    defineProps<{
        modelValue: FiscalPeriodValue;
        mode?: FiscalPeriodMode;
        status?: FiscalPeriodStatus;
        minYear?: number;
        maxYear?: number;
        allowModeSwitch?: boolean;
        disabled?: boolean;
        hideOpenStatus?: boolean;
        lockedLabel?: string;
    }>(),
    {
        mode: 'month',
        status: 'open',
        minYear: 2020,
        maxYear: 2035,
        allowModeSwitch: false,
        disabled: false,
        hideOpenStatus: false,
        lockedLabel: 'Terkunci',
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: FiscalPeriodValue): void;
    (e: 'update:mode', mode: FiscalPeriodMode): void;
    (e: 'change', value: FiscalPeriodValue): void;
}>();

const open = ref(false);
const pickerYear = ref(props.modelValue.year);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open,
    placement: 'bottom',
    align: 'center',
    offset: 6,
});

function close() {
    open.value = false;
}

useClickOutside([triggerRef, floatingRef], close, open);
useEscapeKey(close, open);

const activeMonth = computed(() => Math.min(12, Math.max(1, props.modelValue.month ?? 1)));
const activeQuarter = computed<1 | 2 | 3 | 4>(() => {
    const q = props.modelValue.quarter ?? (Math.ceil(activeMonth.value / 3) as 1 | 2 | 3 | 4);
    return Math.min(4, Math.max(1, q)) as 1 | 2 | 3 | 4;
});

const displayLabel = computed(() => {
    if (props.mode === 'quarter') {
        return `Kuartal ${QUARTER_ROMAN[activeQuarter.value - 1]} ${props.modelValue.year}`;
    }
    return `${MONTHS[activeMonth.value - 1]} ${props.modelValue.year}`;
});

const canGoPrev = computed(() => {
    if (props.disabled) return false;
    if (props.mode === 'quarter') {
        return !(props.modelValue.year <= props.minYear && activeQuarter.value <= 1);
    }
    return !(props.modelValue.year <= props.minYear && activeMonth.value <= 1);
});

const canGoNext = computed(() => {
    if (props.disabled) return false;
    if (props.mode === 'quarter') {
        return !(props.modelValue.year >= props.maxYear && activeQuarter.value >= 4);
    }
    return !(props.modelValue.year >= props.maxYear && activeMonth.value >= 12);
});

function emitValue(next: FiscalPeriodValue) {
    emit('update:modelValue', next);
    emit('change', next);
}

function goPrev() {
    if (!canGoPrev.value) return;
    if (props.mode === 'quarter') {
        const nextQ = activeQuarter.value === 1 ? 4 : activeQuarter.value - 1;
        const nextY = activeQuarter.value === 1 ? props.modelValue.year - 1 : props.modelValue.year;
        emitValue({ year: nextY, quarter: nextQ as 1 | 2 | 3 | 4 });
        return;
    }
    const nextM = activeMonth.value === 1 ? 12 : activeMonth.value - 1;
    const nextY = activeMonth.value === 1 ? props.modelValue.year - 1 : props.modelValue.year;
    emitValue({ year: nextY, month: nextM });
}

function goNext() {
    if (!canGoNext.value) return;
    if (props.mode === 'quarter') {
        const nextQ = activeQuarter.value === 4 ? 1 : activeQuarter.value + 1;
        const nextY = activeQuarter.value === 4 ? props.modelValue.year + 1 : props.modelValue.year;
        emitValue({ year: nextY, quarter: nextQ as 1 | 2 | 3 | 4 });
        return;
    }
    const nextM = activeMonth.value === 12 ? 1 : activeMonth.value + 1;
    const nextY = activeMonth.value === 12 ? props.modelValue.year + 1 : props.modelValue.year;
    emitValue({ year: nextY, month: nextM });
}

function togglePicker() {
    if (props.disabled) return;
    if (!open.value) {
        pickerYear.value = props.modelValue.year;
    }
    open.value = !open.value;
}

function pickMonth(month: number) {
    emitValue({ year: pickerYear.value, month });
    close();
}

function pickQuarter(quarter: 1 | 2 | 3 | 4) {
    emitValue({ year: pickerYear.value, quarter });
    close();
}

function switchMode(nextMode: FiscalPeriodMode) {
    if (props.disabled || nextMode === props.mode) return;
    emit('update:mode', nextMode);
    if (nextMode === 'quarter') {
        const q = Math.ceil(activeMonth.value / 3) as 1 | 2 | 3 | 4;
        emitValue({ year: props.modelValue.year, quarter: q });
    } else {
        const m = (activeQuarter.value - 1) * 3 + 1;
        emitValue({ year: props.modelValue.year, month: m });
    }
}
</script>

<template>
    <div class="inline-flex flex-wrap items-center gap-2">
        <div
            v-if="allowModeSwitch"
            class="inline-flex items-center rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5"
        >
            <button
                type="button"
                class="px-2 py-1 rounded-[var(--radius-xs)] text-[11.5px] font-medium transition"
                :class="mode === 'month' ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-attio-xs' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                @click="switchMode('month')"
            >
                Bulan
            </button>
            <button
                type="button"
                class="px-2 py-1 rounded-[var(--radius-xs)] text-[11.5px] font-medium transition"
                :class="mode === 'quarter' ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-attio-xs' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                @click="switchMode('quarter')"
            >
                Kuartal
            </button>
        </div>

        <div
            ref="triggerRef"
            class="inline-flex items-center h-[var(--control-md)] rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-surface)] overflow-hidden shadow-attio-xs"
            :class="disabled ? 'opacity-60' : ''"
        >
            <button
                type="button"
                aria-label="Periode sebelumnya"
                :disabled="!canGoPrev"
                class="w-8 h-full grid place-items-center border-r border-[var(--border-default)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] disabled:opacity-40 disabled:cursor-not-allowed transition"
                @click="goPrev"
            >
                <ChevronLeft class="w-4 h-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                :disabled="disabled"
                class="h-full px-3 inline-flex items-center gap-2 text-[13px] font-semibold text-[var(--text-primary)] font-sans tabular-nums hover:bg-[var(--bg-hover)] transition whitespace-nowrap"
                @click="togglePicker"
            >
                <CalendarDays class="w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                <span>{{ displayLabel }}</span>
            </button>

            <button
                type="button"
                aria-label="Periode berikutnya"
                :disabled="!canGoNext"
                class="w-8 h-full grid place-items-center border-l border-[var(--border-default)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] disabled:opacity-40 disabled:cursor-not-allowed transition"
                @click="goNext"
            >
                <ChevronRight class="w-4 h-4" aria-hidden="true" />
            </button>
        </div>

        <Badge v-if="status === 'open' && !hideOpenStatus" variant="success" size="md" dot>
            Terbuka
        </Badge>
        <Badge v-else-if="status === 'locked'" variant="warning" size="md">
            <Lock class="w-3 h-3 shrink-0" aria-hidden="true" />
            <span>{{ lockedLabel }}</span>
        </Badge>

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
                    v-if="open"
                    ref="floatingRef"
                    :style="style"
                    class="z-[60] w-64 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-3 shadow-attio-popover space-y-2.5"
                >
                    <div class="flex items-center justify-between">
                        <button
                            type="button"
                            aria-label="Tahun sebelumnya"
                            :disabled="pickerYear <= minYear"
                            class="w-7 h-7 rounded-[var(--radius-xs)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] disabled:opacity-40"
                            @click="pickerYear -= 1"
                        >
                            <ChevronLeft class="w-4 h-4" aria-hidden="true" />
                        </button>
                        <span class="text-[13px] font-semibold text-[var(--text-primary)] font-sans tabular-nums">
                            {{ pickerYear }}
                        </span>
                        <button
                            type="button"
                            aria-label="Tahun berikutnya"
                            :disabled="pickerYear >= maxYear"
                            class="w-7 h-7 rounded-[var(--radius-xs)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] disabled:opacity-40"
                            @click="pickerYear += 1"
                        >
                            <ChevronRight class="w-4 h-4" aria-hidden="true" />
                        </button>
                    </div>

                    <div v-if="mode === 'month'" class="grid grid-cols-3 gap-1.5">
                        <button
                            v-for="(short, idx) in MONTHS_SHORT"
                            :key="short"
                            type="button"
                            class="py-1.5 rounded-[var(--radius-xs)] text-[12px] font-medium transition"
                            :class="
                                pickerYear === modelValue.year && idx + 1 === activeMonth
                                    ? 'bg-[var(--btn-primary-bg)] text-[var(--btn-primary-fg)]'
                                    : 'text-[var(--text-primary)] hover:bg-[var(--bg-hover)]'
                            "
                            @click="pickMonth(idx + 1)"
                        >
                            {{ short }}
                        </button>
                    </div>

                    <div v-else class="grid grid-cols-2 gap-2">
                        <button
                            v-for="q in ([1, 2, 3, 4] as const)"
                            :key="q"
                            type="button"
                            class="py-2 rounded-[var(--radius-xs)] text-[12.5px] font-medium transition"
                            :class="
                                pickerYear === modelValue.year && q === activeQuarter
                                    ? 'bg-[var(--btn-primary-bg)] text-[var(--btn-primary-fg)]'
                                    : 'text-[var(--text-primary)] hover:bg-[var(--bg-hover)] border border-[var(--border-subtle)]'
                            "
                            @click="pickQuarter(q)"
                        >
                            Kuartal {{ QUARTER_ROMAN[q - 1] }}
                        </button>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
