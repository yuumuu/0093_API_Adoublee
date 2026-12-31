<script setup lang="ts">
import { AlertCircle, Check } from 'lucide-vue-next';

export type StepStatus = 'completed' | 'current' | 'upcoming' | 'error';

export interface StepItem {
    key: string;
    title: string;
    description?: string;
    status?: StepStatus;
}

const props = withDefaults(
    defineProps<{
        steps: StepItem[];
        currentStep?: number;
        orientation?: 'horizontal' | 'vertical';
        clickable?: boolean;
    }>(),
    {
        currentStep: 0,
        orientation: 'horizontal',
        clickable: false,
    },
);

const emit = defineEmits<{
    (e: 'select', index: number, step: StepItem): void;
}>();

function resolveStatus(step: StepItem, idx: number): StepStatus {
    if (step.status) return step.status;
    if (idx < props.currentStep) return 'completed';
    if (idx === props.currentStep) return 'current';
    return 'upcoming';
}

function circleClass(status: StepStatus): string {
    return {
        completed: 'bg-[var(--btn-primary-bg)] border-[var(--btn-primary-bg)] text-white',
        current: 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)] ring-2 ring-[var(--brand-accent)]/20',
        upcoming: 'border-[var(--border-strong)] bg-[var(--bg-surface)] text-[var(--text-muted)]',
        error: 'border-[var(--danger-fg)] bg-[var(--danger-bg)] text-[var(--danger-fg)]',
    }[status];
}

function onStepClick(idx: number, step: StepItem) {
    if (!props.clickable) return;
    emit('select', idx, step);
}
</script>

<template>
    <ol
        class="flex"
        :class="orientation === 'vertical' ? 'flex-col' : 'flex-col sm:flex-row sm:items-start gap-3 sm:gap-0'"
        aria-label="Tahapan proses"
    >
        <li
            v-for="(step, idx) in steps"
            :key="step.key"
            :class="orientation === 'vertical' ? 'relative flex gap-3 pb-6 last:pb-0' : 'relative flex-1 flex sm:flex-col items-start sm:items-center gap-3 sm:gap-2'"
        >
            <!-- Garis konektor horizontal -->
            <span
                v-if="orientation === 'horizontal' && idx < steps.length - 1"
                aria-hidden="true"
                class="hidden sm:block absolute top-3.5 left-[calc(50%+18px)] right-[calc(-50%+18px)] h-[2px] transition-colors"
                :class="resolveStatus(step, idx) === 'completed' ? 'bg-[var(--btn-primary-bg)]' : 'bg-[var(--border-default)]'"
            />

            <!-- Garis konektor vertikal -->
            <span
                v-if="orientation === 'vertical' && idx < steps.length - 1"
                aria-hidden="true"
                class="absolute top-8 bottom-1 left-3.5 w-[2px] -translate-x-1/2 transition-colors"
                :class="resolveStatus(step, idx) === 'completed' ? 'bg-[var(--btn-primary-bg)]' : 'bg-[var(--border-default)]'"
            />

            <button
                type="button"
                :disabled="!clickable"
                :data-step-status="resolveStatus(step, idx)"
                class="relative z-10 w-7 h-7 rounded-full border-2 grid place-items-center text-[12px] font-semibold tabular-nums shrink-0 transition disabled:cursor-default"
                :class="[circleClass(resolveStatus(step, idx)), clickable ? 'cursor-pointer hover:opacity-90' : '']"
                @click="onStepClick(idx, step)"
            >
                <Check v-if="resolveStatus(step, idx) === 'completed'" class="w-3.5 h-3.5 stroke-[2.5]" aria-hidden="true" />
                <AlertCircle v-else-if="resolveStatus(step, idx) === 'error'" class="w-3.5 h-3.5" aria-hidden="true" />
                <span v-else>{{ idx + 1 }}</span>
            </button>

            <div
                class="min-w-0"
                :class="orientation === 'horizontal' ? 'sm:text-center sm:px-2' : 'pt-0.5'"
            >
                <div
                    class="text-[13px] font-semibold leading-snug"
                    :class="resolveStatus(step, idx) === 'error'
                        ? 'text-[var(--danger-fg)]'
                        : resolveStatus(step, idx) === 'upcoming'
                            ? 'text-[var(--text-muted)]'
                            : 'text-[var(--text-primary)]'"
                >
                    {{ step.title }}
                </div>
                <p v-if="step.description" class="text-[11.5px] text-[var(--text-secondary)] mt-0.5">
                    {{ step.description }}
                </p>
            </div>
        </li>
    </ol>
</template>
