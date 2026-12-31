<script setup lang="ts">
import { useFloatingPosition, type FloatingPlacement } from '@/composables/useFloatingPosition';
import { Check, Copy } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        text: string;
        label?: string;
        copiedLabel?: string;
        tooltip?: string;
        copiedTooltip?: string;
        duration?: number;
        size?: 'xs' | 'sm' | 'md';
        variant?: 'ghost' | 'secondary' | 'outline';
        placement?: FloatingPlacement;
        disabled?: boolean;
    }>(),
    {
        copiedLabel: 'Tersalin!',
        tooltip: 'Salin',
        copiedTooltip: 'Tersalin!',
        duration: 2000,
        size: 'sm',
        variant: 'outline',
        placement: 'top',
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'copied', text: string): void;
    (e: 'error', error: unknown): void;
}>();

const copied = ref(false);
const hovered = ref(false);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);

let resetTimer: ReturnType<typeof setTimeout> | null = null;

const tooltipOpen = computed(() => !props.disabled && (copied.value || hovered.value));

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open: tooltipOpen,
    placement: props.placement,
    align: 'center',
    offset: 8,
});

const sizeClass = computed(() => {
    const iconOnly = !props.label;
    return {
        xs: iconOnly ? 'h-6 w-6' : 'h-6 px-2 text-[11.5px] gap-1',
        sm: iconOnly ? 'h-[var(--control-sm)] w-[var(--control-sm)]' : 'h-[var(--control-sm)] px-2.5 text-[12px] gap-1.5',
        md: iconOnly ? 'h-[var(--control-md)] w-[var(--control-md)]' : 'h-[var(--control-md)] px-3 text-[13px] gap-1.5',
    }[props.size];
});

const variantClass = computed(
    () =>
        ({
            ghost: 'border border-transparent bg-transparent text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]',
            secondary: 'border border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-primary)] hover:bg-[var(--bg-active)]',
            outline: 'border border-[var(--border-strong)] bg-[var(--bg-surface)] text-[var(--text-primary)] hover:bg-[var(--bg-hover)]',
        })[props.variant],
);

const iconSizeClass = computed(() => (props.size === 'xs' ? 'w-3 h-3' : 'w-3.5 h-3.5'));

function fallbackCopy(value: string): boolean {
    const textarea = document.createElement('textarea');
    textarea.value = value;
    textarea.setAttribute('readonly', 'true');
    textarea.style.position = 'fixed';
    textarea.style.top = '-9999px';
    textarea.style.left = '-9999px';
    document.body.appendChild(textarea);
    textarea.select();
    let ok = false;
    try {
        ok = document.execCommand('copy');
    } finally {
        document.body.removeChild(textarea);
    }
    return ok;
}

function clearResetTimer() {
    if (resetTimer !== null) {
        clearTimeout(resetTimer);
        resetTimer = null;
    }
}

async function copyText() {
    if (props.disabled) return;
    try {
        if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(props.text);
        } else {
            const ok = fallbackCopy(props.text);
            if (!ok) {
                throw new Error('Clipboard API tidak tersedia.');
            }
        }
        copied.value = true;
        emit('copied', props.text);
        clearResetTimer();
        resetTimer = setTimeout(() => {
            copied.value = false;
            resetTimer = null;
        }, props.duration);
    } catch (error) {
        emit('error', error);
    }
}

onBeforeUnmount(clearResetTimer);
</script>

<template>
    <span
        ref="triggerRef"
        class="inline-flex"
        @mouseenter="hovered = true"
        @mouseleave="hovered = false"
        @focusin="hovered = true"
        @focusout="hovered = false"
    >
        <button
            type="button"
            :disabled="disabled"
            :aria-label="copied ? copiedTooltip : tooltip"
            class="inline-flex items-center justify-center rounded-[var(--radius-sm)] font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]/35 disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap"
            :class="[sizeClass, variantClass, copied ? 'text-[var(--success-fg)] border-[var(--success-border)]' : '']"
            @click="copyText"
        >
            <Check v-if="copied" :class="iconSizeClass" class="text-[var(--success-fg)] shrink-0" aria-hidden="true" />
            <Copy v-else :class="iconSizeClass" class="shrink-0" aria-hidden="true" />
            <span v-if="label">{{ copied ? copiedLabel : label }}</span>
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
                <span
                    v-if="tooltipOpen"
                    ref="floatingRef"
                    role="tooltip"
                    :style="style"
                    class="z-[70] pointer-events-none inline-flex items-center gap-1 rounded-[var(--radius-sm)] px-2.5 py-1 text-[11.5px] font-medium shadow-attio-popover whitespace-nowrap"
                    :class="
                        copied
                            ? 'bg-[var(--success-fg)] text-white dark:text-[var(--bg-canvas)]'
                            : 'bg-[var(--tooltip-bg)] text-[var(--tooltip-fg)]'
                    "
                >
                    {{ copied ? copiedTooltip : tooltip }}
                </span>
            </Transition>
        </Teleport>
    </span>
</template>
