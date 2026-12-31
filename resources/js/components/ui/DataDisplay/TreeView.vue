<script setup lang="ts">
import { computed, ref } from 'vue';
import TreeViewNode from './TreeViewNode.vue';
import { collectAllIds, toggleNodeCheck, type TreeNode } from './treeUtils';

const props = withDefaults(
    defineProps<{
        nodes: TreeNode[];
        modelValue?: Array<string | number>;
        expandedIds?: Array<string | number>;
        defaultExpandAll?: boolean;
        checkable?: boolean;
        selectable?: boolean;
        selectedId?: string | number | null;
        showLines?: boolean;
    }>(),
    {
        modelValue: () => [],
        defaultExpandAll: false,
        checkable: true,
        selectable: true,
        selectedId: null,
        showLines: true,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', ids: Array<string | number>): void;
    (e: 'update:expandedIds', ids: Array<string | number>): void;
    (e: 'update:selectedId', id: string | number | null): void;
    (e: 'select', node: TreeNode): void;
    (e: 'check', payload: { node: TreeNode; checkedIds: Array<string | number> }): void;
}>();

const internalExpanded = ref<Set<string | number>>(
    new Set(props.defaultExpandAll ? collectAllIds(props.nodes) : []),
);

const expandedSet = computed(() =>
    props.expandedIds !== undefined ? new Set(props.expandedIds) : internalExpanded.value,
);

const checkedSet = computed(() => new Set(props.modelValue));

function handleToggleExpand(node: TreeNode) {
    const next = new Set(expandedSet.value);
    if (next.has(node.id)) {
        next.delete(node.id);
    } else {
        next.add(node.id);
    }
    if (props.expandedIds === undefined) {
        internalExpanded.value = next;
    }
    emit('update:expandedIds', Array.from(next));
}

function handleToggleCheck(node: TreeNode) {
    const next = toggleNodeCheck(props.nodes, node, props.modelValue);
    emit('update:modelValue', next);
    emit('check', { node, checkedIds: next });
}

function handleSelect(node: TreeNode) {
    emit('update:selectedId', node.id);
    emit('select', node);
}
</script>

<template>
    <ul role="tree" class="space-y-0.5 text-[var(--text-primary)]">
        <TreeViewNode
            v-for="node in nodes"
            :key="node.id"
            :node="node"
            :depth="0"
            :expanded-set="expandedSet"
            :checked-set="checkedSet"
            :checkable="checkable"
            :selectable="selectable"
            :selected-id="selectedId"
            :show-lines="showLines"
            @toggle-expand="handleToggleExpand"
            @toggle-check="handleToggleCheck"
            @select="handleSelect"
        />
    </ul>
</template>
