<script setup lang="ts">
import AvatarGroup from '@/components/ui/DataDisplay/AvatarGroup.vue';
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import Button from '@/components/ui/Primitives/Button.vue';
import { Calendar, CheckSquare, Plus, X } from 'lucide-vue-next';
import { nextTick, ref } from 'vue';
import type { TeamMember } from './AssigneeSelector.vue';
import PriorityBadge, { type TaskPriority } from './PriorityBadge.vue';

export interface KanbanCard {
    id: string | number;
    title: string;
    description?: string;
    priority?: TaskPriority;
    assignees?: Array<string | number>;
    dueDate?: string;
    tags?: string[];
    checklistDone?: number;
    checklistTotal?: number;
}

export interface KanbanColumn {
    id: string | number;
    title: string;
    tone?: 'neutral' | 'brand' | 'info' | 'warning' | 'success' | 'danger';
    cards: KanbanCard[];
}

const props = withDefaults(
    defineProps<{
        modelValue: KanbanColumn[];
        members?: TeamMember[];
        allowQuickAdd?: boolean;
        allowPriorityChange?: boolean;
        disabled?: boolean;
    }>(),
    {
        members: () => [],
        allowQuickAdd: true,
        allowPriorityChange: true,
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', columns: KanbanColumn[]): void;
    (
        e: 'card-move',
        payload: {
            cardId: string | number;
            fromColumnId: string | number;
            toColumnId: string | number;
            toIndex: number;
        },
    ): void;
    (e: 'card-add', payload: { columnId: string | number; card: KanbanCard }): void;
    (e: 'card-click', payload: { columnId: string | number; card: KanbanCard }): void;
}>();

// Drag state
const dragging = ref<{ cardId: string | number; fromColumnId: string | number } | null>(null);
const overTarget = ref<{ columnId: string | number; index: number } | null>(null);

// Quick add state
const addingColumnId = ref<string | number | null>(null);
const quickAddTitle = ref('');
const quickAddInputRef = ref<HTMLInputElement | null>(null);

function setQuickAddInput(el: unknown) {
    quickAddInputRef.value = el instanceof HTMLInputElement ? el : null;
}

function dotColor(tone?: KanbanColumn['tone']): string {
    return {
        neutral: 'bg-[var(--text-muted)]',
        brand: 'bg-[var(--brand-accent)]',
        info: 'bg-blue-500',
        warning: 'bg-amber-500',
        success: 'bg-emerald-500',
        danger: 'bg-rose-500',
    }[tone ?? 'neutral'];
}

function resolveAssignees(ids?: Array<string | number>) {
    if (!ids?.length || props.members.length === 0) return [];
    return props.members
        .filter((m) => ids.includes(m.id))
        .map((m) => ({ name: m.name, src: m.avatar, status: m.status }));
}

function resetDrag() {
    dragging.value = null;
    overTarget.value = null;
}

function onCardDragStart(columnId: string | number, card: KanbanCard, event: DragEvent) {
    if (props.disabled) {
        event.preventDefault();
        return;
    }
    dragging.value = { cardId: card.id, fromColumnId: columnId };
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        try {
            event.dataTransfer.setData('text/plain', JSON.stringify({ cardId: card.id, fromColumnId: columnId }));
        } catch {
            // Synthetic drag events may reject setData.
        }
    }
}

function onCardDragOver(columnId: string | number, index: number, event: DragEvent) {
    if (props.disabled || !dragging.value) return;
    if (event.dataTransfer) {
        event.dataTransfer.dropEffect = 'move';
    }
    const el = event.currentTarget as HTMLElement | null;
    let targetIndex = index;
    if (el) {
        const rect = el.getBoundingClientRect();
        if (rect.height > 0 && event.clientY > rect.top + rect.height / 2) {
            targetIndex = index + 1;
        }
    }
    overTarget.value = { columnId, index: targetIndex };
}

function onColumnDragOver(columnId: string | number, count: number, event: DragEvent) {
    if (props.disabled || !dragging.value) return;
    if (event.dataTransfer) {
        event.dataTransfer.dropEffect = 'move';
    }
    if (!overTarget.value || overTarget.value.columnId !== columnId) {
        overTarget.value = { columnId, index: count };
    }
}

function performMove(
    cardId: string | number,
    fromColumnId: string | number,
    toColumnId: string | number,
    rawIndex: number,
) {
    const nextCols: KanbanColumn[] = props.modelValue.map((col) => ({
        ...col,
        cards: [...col.cards],
    }));

    const fromCol = nextCols.find((c) => c.id === fromColumnId);
    const toCol = nextCols.find((c) => c.id === toColumnId);
    if (!fromCol || !toCol) return;

    const fromIndex = fromCol.cards.findIndex((c) => c.id === cardId);
    if (fromIndex === -1) return;

    const [moved] = fromCol.cards.splice(fromIndex, 1);
    let insertIndex = rawIndex;
    if (fromColumnId === toColumnId && fromIndex < insertIndex) {
        insertIndex -= 1;
    }
    insertIndex = Math.max(0, Math.min(toCol.cards.length, insertIndex));
    toCol.cards.splice(insertIndex, 0, moved);

    emit('update:modelValue', nextCols);
    emit('card-move', {
        cardId,
        fromColumnId,
        toColumnId,
        toIndex: insertIndex,
    });
}

function onDropOnColumn(columnId: string | number, fallbackIndex: number, event: DragEvent) {
    if (props.disabled) {
        resetDrag();
        return;
    }

    let source = dragging.value;
    if (!source && event.dataTransfer) {
        try {
            const parsed = JSON.parse(event.dataTransfer.getData('text/plain'));
            if (parsed && parsed.cardId !== undefined && parsed.fromColumnId !== undefined) {
                source = parsed;
            }
        } catch {
            source = null;
        }
    }

    const targetIndex =
        overTarget.value && overTarget.value.columnId === columnId
            ? overTarget.value.index
            : fallbackIndex;

    resetDrag();
    if (!source) return;
    performMove(source.cardId, source.fromColumnId, columnId, targetIndex);
}

function updateCardPriority(columnId: string | number, cardId: string | number, priority: TaskPriority) {
    const nextCols = props.modelValue.map((col) =>
        col.id === columnId
            ? {
                  ...col,
                  cards: col.cards.map((c) => (c.id === cardId ? { ...c, priority } : c)),
              }
            : col,
    );
    emit('update:modelValue', nextCols);
}

async function openQuickAdd(columnId: string | number) {
    if (props.disabled || !props.allowQuickAdd) return;
    addingColumnId.value = columnId;
    quickAddTitle.value = '';
    await nextTick();
    quickAddInputRef.value?.focus();
}

function closeQuickAdd() {
    addingColumnId.value = null;
    quickAddTitle.value = '';
}

let seq = Date.now();

function submitQuickAdd(columnId: string | number) {
    const title = quickAddTitle.value.trim();
    if (!title) return;
    seq += 1;
    const newCard: KanbanCard = {
        id: `card-${seq}`,
        title,
        priority: 'medium',
        assignees: [],
    };
    const nextCols = props.modelValue.map((col) =>
        col.id === columnId ? { ...col, cards: [...col.cards, newCard] } : col,
    );
    emit('update:modelValue', nextCols);
    emit('card-add', { columnId, card: newCard });
    closeQuickAdd();
}

function showDropBefore(columnId: string | number, index: number): boolean {
    return Boolean(
        dragging.value &&
            overTarget.value &&
            overTarget.value.columnId === columnId &&
            overTarget.value.index === index,
    );
}
</script>

<template>
    <div class="flex gap-3.5 overflow-x-auto pb-2 items-start">
        <section
            v-for="col in modelValue"
            :key="col.id"
            :data-kanban-column="col.id"
            class="w-72 shrink-0 rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-sidebar)] flex flex-col max-h-[540px]"
            @dragover.prevent="onColumnDragOver(col.id, col.cards.length, $event)"
            @drop.prevent="onDropOnColumn(col.id, col.cards.length, $event)"
        >
            <!-- Column Header -->
            <header class="px-3 py-2.5 flex items-center justify-between gap-2 border-b border-[var(--border-subtle)]">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2 h-2 rounded-full shrink-0" :class="dotColor(col.tone)" aria-hidden="true" />
                    <h3 class="text-[13px] font-semibold text-[var(--text-primary)] truncate">
                        {{ col.title }}
                    </h3>
                    <span class="text-[11.5px] font-medium text-[var(--text-muted)] font-sans tabular-nums">
                        {{ col.cards.length }}
                    </span>
                </div>
                <button
                    v-if="allowQuickAdd && !disabled"
                    type="button"
                    :aria-label="`Tambah kartu di ${col.title}`"
                    class="w-6 h-6 rounded-[var(--radius-xs)] grid place-items-center text-[var(--text-muted)] hover:bg-[var(--bg-active)] hover:text-[var(--text-primary)] transition"
                    @click="openQuickAdd(col.id)"
                >
                    <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                </button>
            </header>

            <!-- Cards -->
            <div class="flex-1 overflow-y-auto p-2.5 space-y-2 min-h-[72px]">
                <template v-for="(card, idx) in col.cards" :key="card.id">
                    <div
                        v-if="showDropBefore(col.id, idx)"
                        class="h-0.5 rounded-full bg-[var(--brand-accent)] mx-1"
                        aria-hidden="true"
                    />

                    <article
                        :draggable="!disabled"
                        :data-kanban-card="card.id"
                        class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-3 space-y-2 shadow-attio-xs transition"
                        :class="[
                            !disabled ? 'cursor-grab active:cursor-grabbing hover:border-[var(--border-strong)]' : '',
                            dragging?.cardId === card.id ? 'opacity-45 border-[var(--brand-accent)]' : '',
                        ]"
                        @dragstart="onCardDragStart(col.id, card, $event)"
                        @dragover.prevent.stop="onCardDragOver(col.id, idx, $event)"
                        @drop.prevent.stop="onDropOnColumn(col.id, idx, $event)"
                        @dragend="resetDrag"
                        @click="emit('card-click', { columnId: col.id, card })"
                    >
                        <div class="flex flex-wrap items-center gap-1.5">
                            <PriorityBadge
                                v-if="card.priority"
                                :model-value="card.priority"
                                :editable="allowPriorityChange && !disabled"
                                size="sm"
                                @update:model-value="(p) => updateCardPriority(col.id, card.id, p)"
                            />
                            <Badge
                                v-for="tag in card.tags ?? []"
                                :key="tag"
                                variant="neutral"
                                size="sm"
                            >
                                {{ tag }}
                            </Badge>
                        </div>

                        <div class="text-[13px] font-semibold text-[var(--text-primary)] leading-snug">
                            {{ card.title }}
                        </div>

                        <p v-if="card.description" class="text-[11.5px] text-[var(--text-secondary)] line-clamp-2 leading-relaxed">
                            {{ card.description }}
                        </p>

                        <div class="flex items-center justify-between gap-2 pt-1">
                            <div class="flex items-center gap-2.5 text-[11px] text-[var(--text-muted)] font-sans tabular-nums">
                                <span
                                    v-if="card.checklistTotal"
                                    class="inline-flex items-center gap-1"
                                >
                                    <CheckSquare class="w-3 h-3" aria-hidden="true" />
                                    {{ card.checklistDone ?? 0 }}/{{ card.checklistTotal }}
                                </span>
                                <span v-if="card.dueDate" class="inline-flex items-center gap-1">
                                    <Calendar class="w-3 h-3" aria-hidden="true" />
                                    {{ card.dueDate }}
                                </span>
                            </div>

                            <AvatarGroup
                                v-if="resolveAssignees(card.assignees).length > 0"
                                :items="resolveAssignees(card.assignees)"
                                :max="2"
                                size="xs"
                            />
                        </div>
                    </article>
                </template>

                <div
                    v-if="showDropBefore(col.id, col.cards.length)"
                    class="h-0.5 rounded-full bg-[var(--brand-accent)] mx-1"
                    aria-hidden="true"
                />

                <div
                    v-if="col.cards.length === 0 && addingColumnId !== col.id"
                    class="rounded-[var(--radius-md)] border border-dashed border-[var(--border-default)] py-5 text-center text-[12px] text-[var(--text-muted)]"
                >
                    Seret kartu ke sini
                </div>

                <!-- Inline Quick-Add Form -->
                <div
                    v-if="addingColumnId === col.id"
                    class="rounded-[var(--radius-md)] border border-[var(--brand-accent)] bg-[var(--bg-surface)] p-2 space-y-2 shadow-attio-xs"
                >
                    <input
                        :ref="setQuickAddInput"
                        v-model="quickAddTitle"
                        type="text"
                        placeholder="Judul tugas baru..."
                        class="w-full bg-transparent px-1 py-0.5 text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none"
                        @keydown.enter.prevent="submitQuickAdd(col.id)"
                        @keydown.escape.prevent="closeQuickAdd"
                    />
                    <div class="flex items-center justify-end gap-1.5">
                        <Button size="xs" variant="ghost" @click="closeQuickAdd">
                            <X class="w-3.5 h-3.5" aria-hidden="true" />
                        </Button>
                        <Button size="xs" variant="primary" :disabled="!quickAddTitle.trim()" @click="submitQuickAdd(col.id)">
                            Tambah
                        </Button>
                    </div>
                </div>
            </div>

            <!-- Footer Quick-Add Button -->
            <div v-if="allowQuickAdd && !disabled && addingColumnId !== col.id" class="p-2 pt-0">
                <button
                    type="button"
                    class="w-full h-8 px-2.5 rounded-[var(--radius-sm)] flex items-center gap-1.5 text-[12px] font-medium text-[var(--text-secondary)] hover:bg-[var(--bg-active)] hover:text-[var(--text-primary)] transition"
                    @click="openQuickAdd(col.id)"
                >
                    <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Tambah Kartu</span>
                </button>
            </div>
        </section>
    </div>
</template>
