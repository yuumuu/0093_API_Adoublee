<script setup lang="ts">
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import Checkbox from '@/components/ui/Forms/Checkbox.vue';
import { ChevronRight, FileText, Folder, FolderOpen } from 'lucide-vue-next';
import { computed } from 'vue';
import { getNodeCheckState, type TreeNode } from './treeUtils';

defineOptions({ name: 'TreeViewNode' });

const props = withDefaults(
    defineProps<{
        node: TreeNode;
        depth: number;
        expandedSet: Set<string | number>;
        checkedSet: Set<string | number>;
        checkable: boolean;
        selectable: boolean;
        selectedId?: string | number | null;
        showLines: boolean;
    }>(),
    {
        selectedId: null,
    },
);

const emit = defineEmits<{
    (e: 'toggle-expand', node: TreeNode): void;
    (e: 'toggle-check', node: TreeNode): void;
    (e: 'select', node: TreeNode): void;
}>();

const hasChildren = computed(() => Boolean(props.node.children && props.node.children.length > 0));
const isExpanded = computed(() => hasChildren.value && props.expandedSet.has(props.node.id));
const isSelected = computed(() => props.selectable && props.selectedId === props.node.id);
const checkState = computed(() => getNodeCheckState(props.node, props.checkedSet));

const resolvedIcon = computed(() => {
    if (props.node.icon) return props.node.icon;
    if (hasChildren.value) return isExpanded.value ? FolderOpen : Folder;
    return FileText;
});

function onRowClick() {
    if (props.node.disabled) return;
    if (props.selectable) {
        emit('select', props.node);
    } else if (hasChildren.value) {
        emit('toggle-expand', props.node);
    }
}

function onRowKeydown(event: KeyboardEvent) {
    if (props.node.disabled) return;
    if (event.key === 'ArrowRight' && hasChildren.value && !isExpanded.value) {
        event.preventDefault();
        emit('toggle-expand', props.node);
    } else if (event.key === 'ArrowLeft' && hasChildren.value && isExpanded.value) {
        event.preventDefault();
        emit('toggle-expand', props.node);
    } else if (event.key === 'Enter') {
        event.preventDefault();
        if (props.selectable) {
            emit('select', props.node);
        } else if (hasChildren.value) {
            emit('toggle-expand', props.node);
        }
    }
}
</script>

<template>
    <li
        role="treeitem"
        :aria-expanded="hasChildren ? isExpanded : undefined"
        :aria-selected="selectable ? isSelected : undefined"
        :aria-disabled="node.disabled ? 'true' : undefined"
        class="relative select-none"
    >
        <div
            tabindex="0"
            class="group flex items-center gap-1.5 min-h-[32px] pr-2 py-1 rounded-[var(--radius-sm)] text-[13px] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]/40"
            :class="[
                node.disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer',
                isSelected
                    ? 'bg-[var(--brand-accent-soft)] text-[var(--link-fg)] font-medium'
                    : 'text-[var(--text-primary)] hover:bg-[var(--bg-hover)]',
            ]"
            :style="{ paddingLeft: `${depth * 18 + 6}px` }"
            @click="onRowClick"
            @keydown="onRowKeydown"
        >
            <button
                v-if="hasChildren"
                type="button"
                :aria-label="isExpanded ? `Tutup ${node.label}` : `Buka ${node.label}`"
                class="w-5 h-5 shrink-0 grid place-items-center rounded-[var(--radius-xs)] text-[var(--text-muted)] hover:bg-[var(--bg-active)] hover:text-[var(--text-primary)] transition"
                @click.stop="emit('toggle-expand', node)"
            >
                <ChevronRight
                    class="w-3.5 h-3.5 transition-transform duration-150"
                    :class="isExpanded ? 'rotate-90 text-[var(--text-primary)]' : ''"
                    aria-hidden="true"
                />
            </button>
            <span v-else class="w-5 h-5 shrink-0" aria-hidden="true" />

            <div v-if="checkable" class="shrink-0 flex items-center" @click.stop>
                <Checkbox
                    :model-value="checkState === 'checked'"
                    :indeterminate="checkState === 'indeterminate'"
                    :disabled="node.disabled"
                    :aria-label="`Pilih ${node.label}`"
                    @update:model-value="emit('toggle-check', node)"
                />
            </div>

            <component
                :is="resolvedIcon"
                class="w-4 h-4 shrink-0"
                :class="
                    isSelected
                        ? 'text-[var(--brand-accent)]'
                        : hasChildren
                            ? 'text-[var(--warn-fg)]'
                            : 'text-[var(--text-muted)]'
                "
                aria-hidden="true"
            />

            <span class="truncate flex-1 min-w-0">{{ node.label }}</span>

            <span v-if="node.meta" class="text-[11.5px] text-[var(--text-muted)] tabular-nums shrink-0">
                {{ node.meta }}
            </span>
            <Badge v-if="node.badge !== undefined" variant="neutral" size="sm" class="shrink-0 tabular-nums">
                {{ node.badge }}
            </Badge>
        </div>

        <ul
            v-if="hasChildren && isExpanded"
            role="group"
            class="relative mt-0.5 space-y-0.5"
        >
            <span
                v-if="showLines"
                class="pointer-events-none absolute top-0 bottom-2 w-px bg-[var(--border-subtle)]"
                :style="{ left: `${depth * 18 + 16}px` }"
                aria-hidden="true"
            />
            <TreeViewNode
                v-for="child in node.children"
                :key="child.id"
                :node="child"
                :depth="depth + 1"
                :expanded-set="expandedSet"
                :checked-set="checkedSet"
                :checkable="checkable"
                :selectable="selectable"
                :selected-id="selectedId"
                :show-lines="showLines"
                @toggle-expand="emit('toggle-expand', $event)"
                @toggle-check="emit('toggle-check', $event)"
                @select="emit('select', $event)"
            />
        </ul>
    </li>
</template>
