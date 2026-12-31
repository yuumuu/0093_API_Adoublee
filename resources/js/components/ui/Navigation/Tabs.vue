<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

export interface TabItem {
    key: string;
    label: string;
    badge?: string | number;
    disabled?: boolean;
}

const props = withDefaults(
    defineProps<{
        modelValue: string;
        items: TabItem[];
        variant?: 'underline' | 'pills';
    }>(),
    {
        variant: 'underline',
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', key: string): void;
}>();

const listRef = ref<HTMLElement | null>(null);
const tabRefs = ref<Record<string, HTMLButtonElement | null>>({});
const indicatorStyle = ref<Record<string, string>>({ opacity: '0' });

function setTabRef(el: unknown, key: string) {
    tabRefs.value[key] = el instanceof HTMLButtonElement ? el : null;
}

function updateIndicator() {
    const activeEl = tabRefs.value[props.modelValue];
    if (!activeEl) {
        indicatorStyle.value = { opacity: '0' };
        return;
    }

    indicatorStyle.value = {
        opacity: '1',
        width: `${activeEl.offsetWidth}px`,
        transform: `translateX(${activeEl.offsetLeft}px)`,
    };
}

function onKeydown(index: number, event: KeyboardEvent) {
    const enabled = props.items.filter((i) => !i.disabled);
    if (enabled.length === 0) return;

    const currentItem = props.items[index];
    const currentPos = enabled.findIndex((i) => i.key === currentItem?.key);
    let target: TabItem | undefined;

    if (event.key === 'ArrowRight') {
        target = enabled[(currentPos + 1) % enabled.length];
    } else if (event.key === 'ArrowLeft') {
        target = enabled[(currentPos - 1 + enabled.length) % enabled.length];
    } else {
        return;
    }

    event.preventDefault();
    if (target) {
        emit('update:modelValue', target.key);
        nextTick(() => tabRefs.value[target!.key]?.focus());
    }
}

watch(
    [() => props.modelValue, () => props.items, () => props.variant],
    () => nextTick(updateIndicator),
    { deep: true },
);

onMounted(() => {
    nextTick(updateIndicator);
    window.addEventListener('resize', updateIndicator);
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', updateIndicator);
});
</script>

<template>
    <div
        ref="listRef"
        role="tablist"
        class="relative"
        :class="variant === 'pills'
            ? 'inline-flex flex-wrap items-center rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5'
            : 'flex items-center overflow-x-auto border-b border-[var(--border-default)]'"
    >
        <!-- Indikator bergeser mulus -->
        <span
            v-if="variant === 'underline'"
            aria-hidden="true"
            class="pointer-events-none absolute bottom-0 left-0 h-[2px] rounded-full bg-[var(--brand-accent)] transition-[transform,width,opacity] duration-200 ease-out"
            :style="indicatorStyle"
        />
        <span
            v-else
            aria-hidden="true"
            class="pointer-events-none absolute top-0.5 bottom-0.5 left-0 rounded-[var(--radius-xs)] bg-[var(--bg-surface)] shadow-attio-xs transition-[transform,width,opacity] duration-200 ease-out"
            :style="indicatorStyle"
        />

        <button
            v-for="(item, idx) in items"
            :key="item.key"
            :ref="(el) => setTabRef(el, item.key)"
            type="button"
            role="tab"
            :aria-selected="modelValue === item.key"
            :tabindex="modelValue === item.key ? 0 : -1"
            :disabled="item.disabled"
            class="relative z-10 inline-flex items-center gap-1.5 whitespace-nowrap font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)] focus-visible:ring-inset rounded-[var(--radius-xs)] disabled:opacity-45 disabled:cursor-not-allowed"
            :class="[
                variant === 'pills'
                    ? modelValue === item.key
                        ? 'px-2.5 py-1 text-[12px] text-[var(--text-primary)] font-semibold'
                        : 'px-2.5 py-1 text-[12px] text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                    : modelValue === item.key
                        ? 'px-3 py-2.5 text-[12.5px] text-[var(--text-primary)] font-semibold'
                        : 'px-3 py-2.5 text-[12.5px] text-[var(--text-secondary)] hover:text-[var(--text-primary)]',
            ]"
            @click="emit('update:modelValue', item.key)"
            @keydown="onKeydown(idx, $event)"
        >
            <span>{{ item.label }}</span>
            <span
                v-if="item.badge !== undefined"
                class="inline-flex items-center rounded-full bg-[var(--bg-active)] px-1.5 py-0.5 text-[10.5px] font-semibold tabular-nums text-[var(--text-secondary)]"
            >
                {{ item.badge }}
            </span>
        </button>
    </div>
</template>
