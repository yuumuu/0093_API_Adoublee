<script setup lang="ts">
import Button from '@/components/ui/Primitives/Button.vue';
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition } from '@/composables/useFloatingPosition';
import { ChevronDown, Minus, Plus, Users } from 'lucide-vue-next';
import { computed, ref } from 'vue';

export interface GuestCategory {
    key: string;
    label: string;
    description?: string;
    min?: number;
    max?: number;
    countsTowardCapacity?: boolean;
}

const props = withDefaults(
    defineProps<{
        categories: GuestCategory[];
        modelValue: Record<string, number>;
        maxTotal?: number;
        minTotal?: number;
        placeholder?: string;
        disabled?: boolean;
    }>(),
    {
        minTotal: 1,
        placeholder: 'Pilih jumlah peserta',
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: Record<string, number>): void;
    (e: 'change', value: Record<string, number>): void;
}>();

const open = ref(false);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open,
    placement: 'bottom',
    align: 'start',
    offset: 6,
});

function close() {
    open.value = false;
}

useClickOutside([triggerRef, floatingRef], close, open);
useEscapeKey(close, open);

function countFor(key: string): number {
    return props.modelValue[key] ?? 0;
}

const capacityTotal = computed(() =>
    props.categories
        .filter((cat) => cat.countsTowardCapacity !== false)
        .reduce((sum, cat) => sum + countFor(cat.key), 0),
);

const summaryText = computed(() => {
    const parts = props.categories
        .map((cat) => ({ label: cat.label, count: countFor(cat.key) }))
        .filter((item) => item.count > 0)
        .map((item) => `${item.count} ${item.label}`);
    return parts.length > 0 ? parts.join(', ') : props.placeholder;
});

function canDecrement(cat: GuestCategory): boolean {
    if (props.disabled) return false;
    const current = countFor(cat.key);
    const catMin = cat.min ?? 0;
    if (current <= catMin) return false;
    if (cat.countsTowardCapacity !== false && capacityTotal.value <= props.minTotal) {
        return false;
    }
    return true;
}

function canIncrement(cat: GuestCategory): boolean {
    if (props.disabled) return false;
    const current = countFor(cat.key);
    if (cat.max !== undefined && current >= cat.max) return false;
    if (cat.countsTowardCapacity !== false && props.maxTotal !== undefined && capacityTotal.value >= props.maxTotal) {
        return false;
    }
    return true;
}

function adjust(cat: GuestCategory, delta: -1 | 1) {
    if (delta === -1 && !canDecrement(cat)) return;
    if (delta === 1 && !canIncrement(cat)) return;
    const next = {
        ...props.modelValue,
        [cat.key]: Math.max(0, countFor(cat.key) + delta),
    };
    emit('update:modelValue', next);
    emit('change', next);
}
</script>

<template>
    <span ref="triggerRef" class="inline-flex">
        <button
            type="button"
            :disabled="disabled"
            :aria-expanded="open"
            class="h-[var(--control-md)] min-w-[220px] px-3 inline-flex items-center justify-between gap-3 rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-surface)] text-[13px] text-[var(--text-primary)] hover:bg-[var(--bg-hover)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]/35 disabled:opacity-55 disabled:cursor-not-allowed transition"
            @click="open = !open"
        >
            <span class="inline-flex items-center gap-2 min-w-0">
                <Users class="w-4 h-4 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                <span class="truncate font-medium font-sans tabular-nums">{{ summaryText }}</span>
            </span>
            <ChevronDown
                class="w-4 h-4 text-[var(--text-muted)] shrink-0 transition-transform"
                :class="open ? 'rotate-180' : ''"
                aria-hidden="true"
            />
        </button>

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
                    role="dialog"
                    aria-label="Atur jumlah peserta"
                    :style="style"
                    class="z-[70] w-72 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-3.5 shadow-attio-popover space-y-3"
                >
                    <ul class="divide-y divide-[var(--border-subtle)]">
                        <li
                            v-for="cat in categories"
                            :key="cat.key"
                            class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3"
                        >
                            <div class="min-w-0">
                                <div class="text-[13px] font-semibold text-[var(--text-primary)]">{{ cat.label }}</div>
                                <div v-if="cat.description" class="text-[11.5px] text-[var(--text-muted)]">
                                    {{ cat.description }}
                                </div>
                            </div>

                            <div class="inline-flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    :aria-label="`Kurangi ${cat.label}`"
                                    :disabled="!canDecrement(cat)"
                                    class="w-7 h-7 rounded-full border border-[var(--border-strong)] bg-[var(--bg-surface)] grid place-items-center text-[var(--text-primary)] hover:bg-[var(--bg-hover)] disabled:opacity-35 disabled:cursor-not-allowed transition"
                                    @click="adjust(cat, -1)"
                                >
                                    <Minus class="w-3.5 h-3.5" aria-hidden="true" />
                                </button>

                                <span
                                    :data-guest-count="cat.key"
                                    class="w-6 text-center text-[13px] font-semibold font-sans tabular-nums text-[var(--text-primary)]"
                                >
                                    {{ countFor(cat.key) }}
                                </span>

                                <button
                                    type="button"
                                    :aria-label="`Tambah ${cat.label}`"
                                    :disabled="!canIncrement(cat)"
                                    class="w-7 h-7 rounded-full border border-[var(--border-strong)] bg-[var(--bg-surface)] grid place-items-center text-[var(--text-primary)] hover:bg-[var(--bg-hover)] disabled:opacity-35 disabled:cursor-not-allowed transition"
                                    @click="adjust(cat, 1)"
                                >
                                    <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                                </button>
                            </div>
                        </li>
                    </ul>

                    <div class="pt-2.5 border-t border-[var(--border-subtle)] flex items-center justify-between gap-2">
                        <span class="text-[11.5px] text-[var(--text-secondary)] font-sans tabular-nums">
                            Total peserta: <strong>{{ capacityTotal }}</strong>
                            <template v-if="maxTotal !== undefined"> / {{ maxTotal }}</template>
                        </span>
                        <Button size="xs" variant="primary" @click="close">Selesai</Button>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </span>
</template>
