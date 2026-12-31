<script setup lang="ts">
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition } from '@/composables/useFloatingPosition';
import {
    Check,
    CheckCircle2,
    ChevronDown,
    Circle,
    CircleDashed,
    Clock,
    Eye,
    XCircle,
} from 'lucide-vue-next';
import { computed, ref, type Component } from 'vue';

export type TaskStatus = 'backlog' | 'todo' | 'in_progress' | 'in_review' | 'done' | 'cancelled';

export interface StatusOption {
    value: string;
    label: string;
    tone: 'neutral' | 'brand' | 'info' | 'warning' | 'success' | 'danger';
}

const props = withDefaults(
    defineProps<{
        modelValue: string;
        options?: StatusOption[];
        editable?: boolean;
        size?: 'sm' | 'md';
        disabled?: boolean;
    }>(),
    {
        options: () => [
            { value: 'backlog', label: 'Backlog', tone: 'neutral' },
            { value: 'todo', label: 'To Do', tone: 'info' },
            { value: 'in_progress', label: 'In Progress', tone: 'brand' },
            { value: 'in_review', label: 'In Review', tone: 'warning' },
            { value: 'done', label: 'Done', tone: 'success' },
            { value: 'cancelled', label: 'Dibatalkan', tone: 'danger' },
        ],
        editable: true,
        size: 'sm',
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
    (e: 'change', value: string): void;
}>();

const open = ref(false);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);

const canEdit = computed(() => props.editable && !props.disabled);

const current = computed<StatusOption>(
    () =>
        props.options.find((opt) => opt.value === props.modelValue) ?? {
            value: props.modelValue,
            label: props.modelValue,
            tone: 'neutral',
        },
);

function toneClass(tone: StatusOption['tone']): string {
    return {
        neutral: 'border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-secondary)]',
        brand: 'border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)]',
        info: 'border-[var(--info-border)] bg-[var(--info-bg)] text-[var(--info-fg)]',
        warning: 'border-[var(--warn-border)] bg-[var(--warn-bg)] text-[var(--warn-fg)]',
        success: 'border-[var(--success-border)] bg-[var(--success-bg)] text-[var(--success-fg)]',
        danger: 'border-[var(--danger-border)] bg-[var(--danger-bg)] text-[var(--danger-fg)]',
    }[tone];
}

function dotClass(tone: StatusOption['tone']): string {
    return {
        neutral: 'bg-[var(--text-muted)]',
        brand: 'bg-[var(--brand-accent)]',
        info: 'bg-blue-500',
        warning: 'bg-amber-500',
        success: 'bg-emerald-500',
        danger: 'bg-rose-500',
    }[tone];
}

function iconForStatus(value: string): Component | null {
    const map: Record<string, Component> = {
        backlog: CircleDashed,
        todo: Circle,
        in_progress: Clock,
        in_review: Eye,
        done: CheckCircle2,
        cancelled: XCircle,
    };
    return map[value] ?? null;
}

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

function select(value: string) {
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
            :aria-label="canEdit ? `Status ${current.label}, klik untuk ubah` : `Status ${current.label}`"
            class="inline-flex items-center gap-1.5 rounded-full border font-medium whitespace-nowrap transition"
            :class="[
                toneClass(current.tone),
                size === 'md' ? 'px-3 py-1 text-[12px]' : 'px-2.5 py-0.5 text-[11px]',
                canEdit ? 'cursor-pointer hover:brightness-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]/35' : '',
                disabled ? 'opacity-60 cursor-not-allowed' : '',
            ]"
            @click.stop="toggle"
        >
            <component
                :is="iconForStatus(current.value)"
                v-if="iconForStatus(current.value)"
                class="w-3 h-3 shrink-0"
                aria-hidden="true"
            />
            <span v-else class="w-1.5 h-1.5 rounded-full shrink-0" :class="dotClass(current.tone)" aria-hidden="true" />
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
                    aria-label="Pilih status"
                    :style="style"
                    class="z-[70] min-w-[172px] rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-1 shadow-attio-popover"
                >
                    <button
                        v-for="opt in options"
                        :key="opt.value"
                        type="button"
                        role="option"
                        :aria-selected="opt.value === modelValue"
                        class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-[var(--radius-xs)] text-[12.5px] text-left transition"
                        :class="
                            opt.value === modelValue
                                ? 'bg-[var(--bg-active)] font-semibold text-[var(--text-primary)]'
                                : 'text-[var(--text-primary)] hover:bg-[var(--bg-hover)]'
                        "
                        @click.stop="select(opt.value)"
                    >
                        <span class="w-2 h-2 rounded-full shrink-0" :class="dotClass(opt.tone)" aria-hidden="true" />
                        <span class="flex-1">{{ opt.label }}</span>
                        <Check v-if="opt.value === modelValue" class="w-3.5 h-3.5 text-[var(--brand-accent)] shrink-0" aria-hidden="true" />
                    </button>
                </div>
            </Transition>
        </Teleport>
    </span>
</template>
