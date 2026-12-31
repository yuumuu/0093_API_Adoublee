<script setup lang="ts">
import { Star } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: number;
        max?: number;
        allowHalf?: boolean;
        size?: 'sm' | 'md' | 'lg';
        readonly?: boolean;
        disabled?: boolean;
        showValue?: boolean;
        label?: string;
        error?: string;
    }>(),
    {
        max: 5,
        allowHalf: true,
        size: 'md',
        readonly: false,
        disabled: false,
        showValue: true,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: number): void;
    (e: 'change', value: number): void;
}>();

const hoverValue = ref<number | null>(null);
const interactive = computed(() => !props.readonly && !props.disabled);
const displayValue = computed(() => hoverValue.value ?? props.modelValue);

const starSizeClass = computed(
    () =>
        ({
            sm: 'w-4 h-4',
            md: 'w-5 h-5',
            lg: 'w-7 h-7',
        })[props.size],
);

const formattedValue = computed(() =>
    props.modelValue.toLocaleString('id-ID', {
        minimumFractionDigits: props.modelValue % 1 === 0 ? 0 : 1,
        maximumFractionDigits: 1,
    }),
);

function starFillPercent(starIndex: number): number {
    const diff = displayValue.value - (starIndex - 1);
    if (diff >= 1) return 100;
    if (diff >= 0.5) return 50;
    return 0;
}

function resolveValueFromPointer(starIndex: number, event: MouseEvent): number {
    if (!props.allowHalf) return starIndex;
    const target = event.currentTarget as HTMLElement | null;
    if (!target) return starIndex;
    const rect = target.getBoundingClientRect();
    if (rect.width <= 0) return starIndex;
    const isLeftHalf = event.clientX - rect.left < rect.width / 2;
    return isLeftHalf ? starIndex - 0.5 : starIndex;
}

function onPointerMove(starIndex: number, event: MouseEvent) {
    if (!interactive.value) return;
    hoverValue.value = resolveValueFromPointer(starIndex, event);
}

function onPointerLeave() {
    hoverValue.value = null;
}

function commitValue(val: number) {
    if (!interactive.value) return;
    const clamped = Math.min(props.max, Math.max(0, Math.round(val * 2) / 2));
    emit('update:modelValue', clamped);
    emit('change', clamped);
}

function onClick(starIndex: number, event: MouseEvent) {
    if (!interactive.value) return;
    commitValue(hoverValue.value ?? resolveValueFromPointer(starIndex, event));
}

function onKeydown(event: KeyboardEvent) {
    if (!interactive.value) return;
    const step = props.allowHalf ? 0.5 : 1;
    if (event.key === 'ArrowRight' || event.key === 'ArrowUp') {
        event.preventDefault();
        commitValue(props.modelValue + step);
    } else if (event.key === 'ArrowLeft' || event.key === 'ArrowDown') {
        event.preventDefault();
        commitValue(props.modelValue - step);
    } else if (event.key === 'Home') {
        event.preventDefault();
        commitValue(0);
    } else if (event.key === 'End') {
        event.preventDefault();
        commitValue(props.max);
    }
}
</script>

<template>
    <div class="space-y-1">
        <span v-if="label" class="block text-[12px] font-medium text-[var(--text-secondary)]">
            {{ label }}
        </span>

        <div class="inline-flex items-center gap-2">
            <div
                :role="interactive ? 'slider' : 'img'"
                :tabindex="interactive ? 0 : -1"
                :aria-label="label ?? `Rating ${formattedValue} dari ${max}`"
                :aria-valuemin="interactive ? 0 : undefined"
                :aria-valuemax="interactive ? max : undefined"
                :aria-valuenow="interactive ? modelValue : undefined"
                :aria-disabled="disabled ? 'true' : undefined"
                class="inline-flex items-center gap-0.5 rounded-[var(--radius-xs)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]/40"
                :class="disabled ? 'opacity-50 cursor-not-allowed' : ''"
                @mouseleave="onPointerLeave"
                @keydown="onKeydown"
            >
                <span
                    v-for="i in max"
                    :key="i"
                    class="relative inline-flex shrink-0"
                    :class="interactive ? 'cursor-pointer transition-transform hover:scale-110' : ''"
                    @mousemove="onPointerMove(i, $event)"
                    @click="onClick(i, $event)"
                >
                    <Star
                        :class="starSizeClass"
                        class="text-[var(--border-strong)] fill-[var(--bg-subtle)]"
                        aria-hidden="true"
                    />
                    <span
                        v-if="starFillPercent(i) > 0"
                        class="absolute inset-y-0 left-0 overflow-hidden pointer-events-none"
                        :style="{ width: `${starFillPercent(i)}%` }"
                    >
                        <Star
                            :class="starSizeClass"
                            class="text-amber-400 fill-amber-400 shrink-0"
                            aria-hidden="true"
                        />
                    </span>
                </span>
            </div>

            <span
                v-if="showValue"
                class="text-[12.5px] font-semibold text-[var(--text-primary)] font-sans tabular-nums"
            >
                {{ formattedValue }} / {{ max }}
            </span>
        </div>

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">
            {{ error }}
        </p>
    </div>
</template>
