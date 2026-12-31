import type { Component } from 'vue';

export interface TreeNode {
    id: string | number;
    label: string;
    children?: TreeNode[];
    disabled?: boolean;
    icon?: Component;
    badge?: string | number;
    meta?: string;
}

export type TreeCheckState = 'checked' | 'unchecked' | 'indeterminate';

export function collectAllIds(nodes: TreeNode[]): Array<string | number> {
    const ids: Array<string | number> = [];
    const walk = (list: TreeNode[]) => {
        for (const node of list) {
            ids.push(node.id);
            if (node.children?.length) {
                walk(node.children);
            }
        }
    };
    walk(nodes);
    return ids;
}

export function collectEnabledDescendantIds(node: TreeNode): Array<string | number> {
    const ids: Array<string | number> = [];
    const walk = (children?: TreeNode[]) => {
        if (!children?.length) return;
        for (const child of children) {
            if (!child.disabled) {
                ids.push(child.id);
            }
            walk(child.children);
        }
    };
    walk(node.children);
    return ids;
}

export function getNodeCheckState(node: TreeNode, checkedSet: Set<string | number>): TreeCheckState {
    const enabledChildren = (node.children ?? []).filter((child) => !child.disabled);
    if (enabledChildren.length === 0) {
        return checkedSet.has(node.id) ? 'checked' : 'unchecked';
    }

    let checkedCount = 0;
    let indeterminateCount = 0;
    for (const child of enabledChildren) {
        const childState = getNodeCheckState(child, checkedSet);
        if (childState === 'checked') {
            checkedCount += 1;
        } else if (childState === 'indeterminate') {
            indeterminateCount += 1;
        }
    }

    if (checkedCount === enabledChildren.length) {
        return 'checked';
    }
    if (checkedCount === 0 && indeterminateCount === 0) {
        return 'unchecked';
    }
    return 'indeterminate';
}

function findAncestorChain(nodes: TreeNode[], targetId: string | number, chain: TreeNode[] = []): TreeNode[] | null {
    for (const node of nodes) {
        if (node.id === targetId) {
            return chain;
        }
        if (node.children?.length) {
            const found = findAncestorChain(node.children, targetId, [...chain, node]);
            if (found) {
                return found;
            }
        }
    }
    return null;
}

export function toggleNodeCheck(
    nodes: TreeNode[],
    target: TreeNode,
    checkedIds: Array<string | number>,
): Array<string | number> {
    if (target.disabled) {
        return [...checkedIds];
    }

    const next = new Set<string | number>(checkedIds);
    const currentState = getNodeCheckState(target, next);
    const shouldCheck = currentState !== 'checked';
    const descendants = collectEnabledDescendantIds(target);

    if (shouldCheck) {
        next.add(target.id);
        for (const id of descendants) {
            next.add(id);
        }
    } else {
        next.delete(target.id);
        for (const id of descendants) {
            next.delete(id);
        }
    }

    const ancestors = findAncestorChain(nodes, target.id);
    if (ancestors) {
        for (let i = ancestors.length - 1; i >= 0; i -= 1) {
            const ancestor = ancestors[i];
            if (ancestor.disabled) continue;
            const enabledChildren = (ancestor.children ?? []).filter((child) => !child.disabled);
            const allChildrenChecked =
                enabledChildren.length > 0 &&
                enabledChildren.every((child) => getNodeCheckState(child, next) === 'checked');
            if (allChildrenChecked) {
                next.add(ancestor.id);
            } else {
                next.delete(ancestor.id);
            }
        }
    }

    return Array.from(next);
}
