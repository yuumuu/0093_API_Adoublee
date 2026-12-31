<script setup lang="ts">
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition } from '@/composables/useFloatingPosition';
import {
    AlertOctagon,
    Check,
    ChevronDown,
    Minus,
    SignalHigh,
    SignalLow,
    SignalMedium,
} from 'lucide-vue-next';
import { computed, ref, type Component } from 'vue';

export type TaskPriority = 'urgent' | 'high' | 'medium' | 'low' | 'none';

interface PriorityMeta {
    value: TaskPriority;
    label: string;
    icon: Component;
    badgeClass: string;
    iconClass: string;
}

const PRIORITY_LIST: PriorityMeta[] = [
    {
        value: 'urgent',
        label: 'Urgent',
        icon: AlertOctagon,
        badgeClass: 'border-[var(--danger-border)] bg-[var(--danger-bg)] text-[var(--danger-fg)]',
        iconClass: 'text-[var(--danger-fg)]',
    },
    {
        value: 'high',
        label: 'High',
        icon: SignalHigh,
        badgeClass: 'border-[var(--warn-border)] bg-[var(--warn-bg)] text-[var(--warn-fg)]',
        iconClass: 'text-[var(--warn-fg)]',
    },
    {
        value: 'medium',
        label: 'Medium',
        icon: SignalMedium,
        badgeClass: 'border-[var(--info-border)] bg-[var(--info-bg)] text-[var(--info-fg)]',
        iconClass: 'text-[var(--info-fg)]',
    },
    {
        value: 'low',
        label: 'Low',
        icon: SignalLow,
        badgeClass: 'border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-secondary)]',
        iconClass: 'text-[var(--text-secondary)]',
    },
    {
        value: 'none',
        label: 'Tanpa Prioritas',
        icon: Minus,
        badgeClass: 'border-[var(--border-subtle)] bg-[var(--bg-canvas)] text-[var(--text-muted)]',
        iconClass: 'text-[var(--text-muted)]',
    },
];

const props = withDefaults(
    defineProps<{
        modelValue: TaskPriority;
        editable?: boolean;
        size?: 'sm' | 'md';
        disabled?: boolean;
    }>(),
    {
        editable: true,
        size: 'sm',
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: TaskPriority): void;
    (e: 'change', value: TaskPriority): void;
}>();

const open = ref(false);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);

const canEdit = computed(() => props.editable && !props.disabled);

const current = computed<PriorityMeta>(
    () => PRIORITY_LIST.find((item) => item.value === props.modelValue) ?? PRIORITY_LIST[4],
);

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open,
    placement: 'bottom',
    align: 'start',
    offset: 4,
});

function close() {
    open.value = false;
}

useClickOutside([triggerRef, floatingRef], close, open);
useEscapeKey(close, open);

function toggle() {
    if (!canEdit.value) return;
    open.value = !open.value;
}

function select(value: TaskPriority) {
    if (!canEdit.value) return;
    emit('update:modelValue', value);
    emit('change', value);
    close();
}
</script>

<template>
    <span ref="triggerRef" class="inline-flex">
        <component
            :is="canEdit ? 'button' : 'span'"
            :type="canEdit ? 'button' : undefined"
            :aria-expanded="canEdit ? open : undefined"
            :aria-label="canEdit ? `Prioritas ${current.label}, klik untuk ubah` : `Prioritas ${current.label}`"
            class="inline-flex items-center gap-1 rounded-[var(--radius-sm)] border font-medium whitespace-nowrap transition"
            :class="[
                current.badgeClass,
                size === 'md' ? 'px-2.5 py-1 text-[12px]' : 'px-2 py-0.5 text-[11px]',
                canEdit ? 'cursor-pointer hover:brightness-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]/35' : '',
                disabled ? 'opacity-60 cursor-not-allowed' : '',
            ]"
            @click.stop="toggle"
        >
            <component :is="current.icon" class="w-3.5 h-3.5 shrink-0" :class="current.iconClass" aria-hidden="true" />
            <span>{{ current.label }}</span>
            <ChevronDown v-if="canEdit" class="w-3 h-3 opacity-70 shrink-0" aria-hidden="true" />
        </component>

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
                    role="listbox"
                    aria-label="Pilih prioritas"
                    :style="style"
                    class="z-[70] min-w-[172px] rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-1 shadow-attio-popover"
                >
                    <button
                        v-for="item in PRIORITY_LIST"
                        :key="item.value"
                        type="button"
                        role="option"
                        :aria-selected="item.value === modelValue"
                        class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-[var(--radius-xs)] text-[12.5px] text-left transition"
                        :class="
                            item.value === modelValue
                                ? 'bg-[var(--bg-active)] font-semibold text-[var(--text-primary)]'
                                : 'text-[var(--text-primary)] hover:bg-[var(--bg-hover)]'
                        "
                        @click.stop="select(item.value)"
                    >
                        <component :is="item.icon" class="w-3.5 h-3.5 shrink-0" :class="item.iconClass" aria-hidden="true" />
                        <span class="flex-1">{{ item.label }}</span>
                        <Check v-if="item.value === modelValue" class="w-3.5 h-3.5 text-[var(--brand-accent)] shrink-0" aria-hidden="true" />
                    </button>
                </div>
            </Transition>
        </Teleport>
    </span>
</template>
