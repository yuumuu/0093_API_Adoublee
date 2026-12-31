<script setup lang="ts">
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import { GripVertical } from 'lucide-vue-next';
import { ref } from 'vue';

export interface SortableListItem {
    id: string | number;
    label?: string;
    description?: string;
    badge?: string;
    disabled?: boolean;
    [key: string]: unknown;
}

const props = withDefaults(
    defineProps<{
        modelValue: SortableListItem[];
        disabled?: boolean;
        showHandle?: boolean;
    }>(),
    {
        disabled: false,
        showHandle: true,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', items: SortableListItem[]): void;
    (e: 'reorder', payload: { items: SortableListItem[]; fromIndex: number; toIndex: number }): void;
}>();

const draggingIndex = ref<number | null>(null);
const dropTargetIndex = ref<number | null>(null);
const dropPosition = ref<'before' | 'after' | null>(null);

function resetDragState() {
    draggingIndex.value = null;
    dropTargetIndex.value = null;
    dropPosition.value = null;
}

function canDrag(item: SortableListItem): boolean {
    return !props.disabled && !item.disabled;
}

function onDragStart(index: number, item: SortableListItem, event: DragEvent) {
    if (!canDrag(item)) {
        event.preventDefault();
        return;
    }
    draggingIndex.value = index;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        try {
            event.dataTransfer.setData('text/plain', String(index));
        } catch {
            // Some synthetic environments reject setData.
        }
    }
}

function computeDropPosition(event: DragEvent): 'before' | 'after' {
    const el = event.currentTarget as HTMLElement | null;
    if (!el) return 'before';
    const rect = el.getBoundingClientRect();
    if (rect.height <= 0) return 'before';
    return event.clientY > rect.top + rect.height / 2 ? 'after' : 'before';
}

function onDragOver(index: number, event: DragEvent) {
    if (props.disabled || draggingIndex.value === null) return;
    if (event.dataTransfer) {
        event.dataTransfer.dropEffect = 'move';
    }
    dropTargetIndex.value = index;
    dropPosition.value = computeDropPosition(event);
}

function onDragLeave(index: number) {
    if (dropTargetIndex.value === index) {
        dropTargetIndex.value = null;
        dropPosition.value = null;
    }
}

function moveItem(fromIndex: number, targetIndex: number) {
    if (
        fromIndex < 0 ||
        fromIndex >= props.modelValue.length ||
        targetIndex < 0 ||
        targetIndex >= props.modelValue.length ||
        fromIndex === targetIndex
    ) {
        return;
    }

    const next = [...props.modelValue];
    const [moved] = next.splice(fromIndex, 1);
    next.splice(targetIndex, 0, moved);

    emit('update:modelValue', next);
    emit('reorder', { items: next, fromIndex, toIndex: targetIndex });
}

function onDrop(index: number, event: DragEvent) {
    if (props.disabled) {
        resetDragState();
        return;
    }

    let fromIndex = draggingIndex.value;
    if (fromIndex === null && event.dataTransfer) {
        const raw = event.dataTransfer.getData('text/plain');
        const parsed = Number.parseInt(raw, 10);
        if (Number.isInteger(parsed)) {
            fromIndex = parsed;
        }
    }

    const position = dropPosition.value ?? computeDropPosition(event);
    resetDragState();

    if (fromIndex === null || fromIndex === index) {
        return;
    }

    let toIndex = position === 'after' ? index + 1 : index;
    if (fromIndex < toIndex) {
        toIndex -= 1;
    }
    toIndex = Math.max(0, Math.min(props.modelValue.length - 1, toIndex));

    moveItem(fromIndex, toIndex);
}

function onKeydown(index: number, item: SortableListItem, event: KeyboardEvent) {
    if (!canDrag(item) || !event.altKey) return;
    if (event.key === 'ArrowUp' && index > 0) {
        event.preventDefault();
        moveItem(index, index - 1);
    } else if (event.key === 'ArrowDown' && index < props.modelValue.length - 1) {
        event.preventDefault();
        moveItem(index, index + 1);
    }
}
</script>

<template>
    <ul role="list" class="space-y-1.5">
        <li
            v-for="(item, index) in modelValue"
            :key="item.id"
            :draggable="canDrag(item)"
            :tabindex="canDrag(item) ? 0 : -1"
            class="relative rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]/35"
            :class="[
                canDrag(item) ? 'cursor-grab active:cursor-grabbing hover:border-[var(--border-strong)]' : 'opacity-60 cursor-not-allowed',
                draggingIndex === index ? 'opacity-45 border-[var(--brand-accent)] bg-[var(--bg-subtle)]' : '',
            ]"
            @dragstart="onDragStart(index, item, $event)"
            @dragover.prevent="onDragOver(index, $event)"
            @dragleave="onDragLeave(index)"
            @drop.prevent="onDrop(index, $event)"
            @dragend="resetDragState"
            @keydown="onKeydown(index, item, $event)"
        >
            <!-- Drop indicator: before -->
            <span
                v-if="dropTargetIndex === index && dropPosition === 'before' && draggingIndex !== index"
                class="pointer-events-none absolute -top-1 left-2 right-2 h-0.5 rounded-full bg-[var(--brand-accent)] z-10"
                aria-hidden="true"
            >
                <span class="absolute -left-1 -top-[3px] w-2 h-2 rounded-full bg-[var(--brand-accent)]" />
                <span class="absolute -right-1 -top-[3px] w-2 h-2 rounded-full bg-[var(--brand-accent)]" />
            </span>

            <slot name="item" :item="item" :index="index" :is-dragging="draggingIndex === index">
                <div class="flex items-center gap-2.5 px-3 py-2.5">
                    <GripVertical
                        v-if="showHandle"
                        class="w-4 h-4 shrink-0 text-[var(--text-muted)]"
                        aria-hidden="true"
                    />
                    <span class="w-5 text-[11.5px] font-medium text-[var(--text-muted)] font-sans tabular-nums shrink-0">
                        {{ index + 1 }}.
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="text-[13px] font-medium text-[var(--text-primary)] truncate">
                            {{ item.label ?? String(item.id) }}
                        </div>
                        <p v-if="item.description" class="text-[11.5px] text-[var(--text-muted)] truncate">
                            {{ item.description }}
                        </p>
                    </div>
                    <Badge v-if="item.badge" variant="neutral" size="sm" class="shrink-0">
                        {{ item.badge }}
                    </Badge>
                </div>
            </slot>

            <!-- Drop indicator: after -->
            <span
                v-if="dropTargetIndex === index && dropPosition === 'after' && draggingIndex !== index"
                class="pointer-events-none absolute -bottom-1 left-2 right-2 h-0.5 rounded-full bg-[var(--brand-accent)] z-10"
                aria-hidden="true"
            >
                <span class="absolute -left-1 -top-[3px] w-2 h-2 rounded-full bg-[var(--brand-accent)]" />
                <span class="absolute -right-1 -top-[3px] w-2 h-2 rounded-full bg-[var(--brand-accent)]" />
            </span>
        </li>
    </ul>
</template>
