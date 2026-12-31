<script setup lang="ts">
import { GripHorizontal, GripVertical } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue?: number;
        direction?: 'horizontal' | 'vertical';
        minFirst?: number;
        maxFirst?: number;
        storageKey?: string;
        disabled?: boolean;
    }>(),
    {
        modelValue: 50,
        direction: 'horizontal',
        minFirst: 20,
        maxFirst: 80,
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', ratio: number): void;
    (e: 'resize-start', ratio: number): void;
    (e: 'resize-end', ratio: number): void;
}>();

const containerRef = ref<HTMLElement | null>(null);
const dragging = ref(false);
const ratio = ref(clampRatio(props.modelValue));

function clampRatio(value: number): number {
    const safe = Number.isFinite(value) ? value : 50;
    const clamped = Math.min(props.maxFirst, Math.max(props.minFirst, safe));
    return Math.round(clamped * 10) / 10;
}

function readStoredRatio(): number | null {
    if (!props.storageKey || typeof window === 'undefined') return null;
    try {
        const raw = window.localStorage.getItem(props.storageKey);
        if (!raw) return null;
        const parsed = Number(raw);
        return Number.isFinite(parsed) ? clampRatio(parsed) : null;
    } catch {
        return null;
    }
}

function persistRatio(value: number) {
    if (!props.storageKey || typeof window === 'undefined') return;
    try {
        window.localStorage.setItem(props.storageKey, String(value));
    } catch {
        // Ignore storage errors (private mode / quota).
    }
}

function applyRatio(value: number) {
    const next = clampRatio(value);
    ratio.value = next;
    emit('update:modelValue', next);
    persistRatio(next);
}

watch(
    () => props.modelValue,
    (next) => {
        if (!dragging.value) {
            ratio.value = clampRatio(next);
        }
    },
);

onMounted(() => {
    const stored = readStoredRatio();
    if (stored !== null) {
        ratio.value = stored;
        emit('update:modelValue', stored);
    }
});

const isHorizontal = computed(() => props.direction === 'horizontal');

function updateFromPoint(clientX: number, clientY: number) {
    if (!containerRef.value) return;
    const rect = containerRef.value.getBoundingClientRect();
    const total = isHorizontal.value ? rect.width : rect.height;
    if (total <= 0) return;
    const offset = isHorizontal.value ? clientX - rect.left : clientY - rect.top;
    applyRatio((offset / total) * 100);
}

function onMouseMove(event: MouseEvent) {
    if (!dragging.value) return;
    updateFromPoint(event.clientX, event.clientY);
}

function onTouchMove(event: TouchEvent) {
    if (!dragging.value || event.touches.length === 0) return;
    const touch = event.touches[0];
    updateFromPoint(touch.clientX, touch.clientY);
}

function detachListeners() {
    window.removeEventListener('mousemove', onMouseMove);
    window.removeEventListener('mouseup', stopDrag);
    window.removeEventListener('touchmove', onTouchMove);
    window.removeEventListener('touchend', stopDrag);
    window.removeEventListener('touchcancel', stopDrag);
}

function stopDrag() {
    if (!dragging.value) return;
    dragging.value = false;
    detachListeners();
    emit('resize-end', ratio.value);
}

function startMouseDrag(event: MouseEvent) {
    if (props.disabled || event.button !== 0) return;
    event.preventDefault();
    dragging.value = true;
    emit('resize-start', ratio.value);
    window.addEventListener('mousemove', onMouseMove);
    window.addEventListener('mouseup', stopDrag);
}

function startTouchDrag() {
    if (props.disabled) return;
    dragging.value = true;
    emit('resize-start', ratio.value);
    window.addEventListener('touchmove', onTouchMove, { passive: true });
    window.addEventListener('touchend', stopDrag);
    window.addEventListener('touchcancel', stopDrag);
}

function resetRatio() {
    if (props.disabled) return;
    applyRatio(50);
}

function onKeydown(event: KeyboardEvent) {
    if (props.disabled) return;
    const step = event.shiftKey ? 10 : 2;
    const decKey = isHorizontal.value ? 'ArrowLeft' : 'ArrowUp';
    const incKey = isHorizontal.value ? 'ArrowRight' : 'ArrowDown';

    if (event.key === decKey) {
        event.preventDefault();
        applyRatio(ratio.value - step);
    } else if (event.key === incKey) {
        event.preventDefault();
        applyRatio(ratio.value + step);
    } else if (event.key === 'Home') {
        event.preventDefault();
        applyRatio(props.minFirst);
    } else if (event.key === 'End') {
        event.preventDefault();
        applyRatio(props.maxFirst);
    }
}

onBeforeUnmount(detachListeners);
</script>

<template>
    <div
        ref="containerRef"
        class="flex w-full h-full min-h-0 min-w-0 overflow-hidden rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)]"
        :class="[isHorizontal ? 'flex-row' : 'flex-col', dragging ? 'select-none' : '']"
    >
        <div
            class="shrink-0 min-w-0 min-h-0 overflow-auto"
            :style="{ flexBasis: `${ratio}%` }"
        >
            <slot name="first" :ratio="ratio" />
        </div>

        <div
            role="separator"
            :aria-orientation="isHorizontal ? 'vertical' : 'horizontal'"
            :aria-valuenow="ratio"
            :aria-valuemin="minFirst"
            :aria-valuemax="maxFirst"
            :aria-disabled="disabled ? 'true' : undefined"
            :tabindex="disabled ? -1 : 0"
            class="relative shrink-0 flex items-center justify-center bg-[var(--bg-subtle)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--brand-accent)]"
            :class="[
                isHorizontal
                    ? 'w-2.5 border-x border-[var(--border-default)]'
                    : 'h-2.5 border-y border-[var(--border-default)]',
                disabled
                    ? 'cursor-default opacity-60'
                    : isHorizontal
                        ? 'cursor-col-resize hover:bg-[var(--brand-accent-soft)]'
                        : 'cursor-row-resize hover:bg-[var(--brand-accent-soft)]',
                dragging ? 'bg-[var(--brand-accent-soft)]' : '',
            ]"
            @mousedown="startMouseDrag"
            @touchstart.passive="startTouchDrag"
            @dblclick="resetRatio"
            @keydown="onKeydown"
        >
            <GripVertical
                v-if="isHorizontal"
                class="w-3.5 h-3.5 text-[var(--text-muted)]"
                :class="dragging ? 'text-[var(--brand-accent)]' : ''"
                aria-hidden="true"
            />
            <GripHorizontal
                v-else
                class="w-3.5 h-3.5 text-[var(--text-muted)]"
                :class="dragging ? 'text-[var(--brand-accent)]' : ''"
                aria-hidden="true"
            />
        </div>

        <div class="flex-1 min-w-0 min-h-0 overflow-auto">
            <slot name="second" :ratio="ratio" />
        </div>
    </div>
</template>
