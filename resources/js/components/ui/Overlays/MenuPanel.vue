<script setup lang="ts">
import UiKbd from '@/components/ui/Primitives/UiKbd.vue';
import { ChevronRight } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';
import type { MenuItem } from './menuTypes';

defineOptions({ name: 'MenuPanel' });

const props = withDefaults(
    defineProps<{
        items: MenuItem[];
        nested?: boolean;
    }>(),
    {
        nested: false,
    },
);

const emit = defineEmits<{
    (e: 'select', item: MenuItem): void;
    (e: 'close-sub'): void;
    (e: 'close-all'): void;
}>();

const activeIndex = ref<number>(-1);
const openSubKey = ref<string | null>(null);
const itemRefs = ref<Array<HTMLButtonElement | null>>([]);
const panelRef = ref<HTMLElement | null>(null);

const selectableIndices = computed(() =>
    props.items
        .map((item, idx) => ({ item, idx }))
        .filter(({ item }) => (item.type ?? 'item') === 'item' && !item.disabled)
        .map(({ idx }) => idx),
);

function setItemRef(el: unknown, idx: number) {
    itemRefs.value[idx] = el instanceof HTMLButtonElement ? el : null;
}

function focusItem(idx: number) {
    activeIndex.value = idx;
    nextTick(() => itemRefs.value[idx]?.focus());
}

function moveFocus(delta: number) {
    const indices = selectableIndices.value;
    if (indices.length === 0) return;
    const pos = indices.indexOf(activeIndex.value);
    const nextPos = pos === -1
        ? (delta > 0 ? 0 : indices.length - 1)
        : (pos + delta + indices.length) % indices.length;
    focusItem(indices[nextPos]);
}

function activate(item: MenuItem) {
    if ((item.type ?? 'item') !== 'item' || item.disabled) return;
    if (item.children && item.children.length > 0) {
        openSubKey.value = item.key;
        return;
    }
    emit('select', item);
}

function onKeydown(event: KeyboardEvent) {
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        event.stopPropagation();
        moveFocus(1);
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        event.stopPropagation();
        moveFocus(-1);
    } else if (event.key === 'ArrowRight') {
        const current = props.items[activeIndex.value];
        if (current?.children?.length) {
            event.preventDefault();
            event.stopPropagation();
            openSubKey.value = current.key;
        }
    } else if (event.key === 'ArrowLeft' && props.nested) {
        event.preventDefault();
        event.stopPropagation();
        emit('close-sub');
    } else if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        if (openSubKey.value !== null) {
            openSubKey.value = null;
        } else if (props.nested) {
            emit('close-sub');
        } else {
            emit('close-all');
        }
    }
}

function focusFirst() {
    if (selectableIndices.value.length > 0) {
        focusItem(selectableIndices.value[0]);
    }
}

watch(
    () => props.items,
    () => {
        activeIndex.value = -1;
        openSubKey.value = null;
    },
);

defineExpose({ focusFirst, panelRef });
</script>

<template>
    <div
        ref="panelRef"
        role="menu"
        class="min-w-[216px] rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-1 shadow-attio-popover outline-none"
        @keydown="onKeydown"
    >
        <template v-for="(item, idx) in items" :key="item.key">
            <div v-if="item.type === 'separator'" role="separator" class="my-1 h-px bg-[var(--border-subtle)]" />

            <div v-else-if="item.type === 'label'" class="px-2.5 py-1.5 text-[11px] font-semibold uppercase tracking-wide text-[var(--text-muted)]">
                {{ item.label }}
            </div>

            <div
                v-else
                class="relative"
                @mouseenter="openSubKey = item.children?.length ? item.key : null"
            >
                <button
                    :ref="(el) => setItemRef(el, idx)"
                    type="button"
                    role="menuitem"
                    :disabled="item.disabled"
                    :aria-haspopup="item.children?.length ? 'menu' : undefined"
                    :aria-expanded="item.children?.length ? openSubKey === item.key : undefined"
                    class="w-full flex items-center justify-between gap-3 rounded-[var(--radius-xs)] px-2.5 py-1.5 text-[12.5px] font-medium text-left transition focus:outline-none disabled:opacity-45 disabled:cursor-not-allowed"
                    :class="[
                        item.danger
                            ? 'text-[var(--danger-fg)] hover:bg-[var(--danger-bg)] focus:bg-[var(--danger-bg)]'
                            : 'text-[var(--text-primary)] hover:bg-[var(--bg-hover)] focus:bg-[var(--bg-active)]',
                        activeIndex === idx ? (item.danger ? 'bg-[var(--danger-bg)]' : 'bg-[var(--bg-active)]') : '',
                    ]"
                    @click="activate(item)"
                    @mouseenter="activeIndex = idx"
                >
                    <span class="inline-flex items-center gap-2 min-w-0">
                        <component :is="item.icon" v-if="item.icon" class="w-3.5 h-3.5 shrink-0 opacity-80" aria-hidden="true" />
                        <span class="truncate">{{ item.label }}</span>
                    </span>

                    <span class="inline-flex items-center gap-1 shrink-0">
                        <template v-if="item.shortcut?.length">
                            <UiKbd v-for="k in item.shortcut" :key="k">{{ k }}</UiKbd>
                        </template>
                        <ChevronRight v-if="item.children?.length" class="w-3.5 h-3.5 text-[var(--text-muted)]" aria-hidden="true" />
                    </span>
                </button>

                <!-- Sub-menu bersarang -->
                <div
                    v-if="item.children?.length && openSubKey === item.key"
                    class="absolute left-full top-0 pl-1 z-50"
                >
                    <MenuPanel
                        :items="item.children"
                        nested
                        @select="(sub) => emit('select', sub)"
                        @close-sub="openSubKey = null; focusItem(idx)"
                        @close-all="emit('close-all')"
                    />
                </div>
            </div>
        </template>
    </div>
</template>
