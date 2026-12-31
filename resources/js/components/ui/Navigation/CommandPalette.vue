<script setup lang="ts">
import UiKbd from '@/components/ui/Primitives/UiKbd.vue';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFocusTrap } from '@/composables/useFocusTrap';
import { router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, CornerDownLeft, Search } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, toRef, watch, type Component } from 'vue';

export interface CommandItem {
    id: string;
    label: string;
    group: string;
    description?: string;
    icon?: Component;
    shortcut?: string[];
    keywords?: string[];
    href?: string;
    action?: () => void;
}

const props = withDefaults(
    defineProps<{
        open: boolean;
        items: CommandItem[];
        placeholder?: string;
        shortcutEnabled?: boolean;
    }>(),
    {
        placeholder: 'Ketik perintah atau nama halaman...',
        shortcutEnabled: true,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'select', item: CommandItem): void;
}>();

const query = ref('');
const activeIndex = ref(0);
const panelRef = ref<HTMLElement | null>(null);
const inputRef = ref<HTMLInputElement | null>(null);
const isOpen = toRef(props, 'open');

const filteredItems = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return props.items;
    return props.items.filter((item) => {
        const hay = [item.label, item.group, item.description ?? '', ...(item.keywords ?? [])]
            .join(' ')
            .toLowerCase();
        return hay.includes(q);
    });
});

const groupedItems = computed(() => {
    const map = new Map<string, Array<{ item: CommandItem; flatIndex: number }>>();
    filteredItems.value.forEach((item, flatIndex) => {
        if (!map.has(item.group)) map.set(item.group, []);
        map.get(item.group)!.push({ item, flatIndex });
    });
    return Array.from(map.entries()).map(([group, entries]) => ({ group, entries }));
});

function close() {
    emit('update:open', false);
}

function execute(item: CommandItem) {
    emit('select', item);
    close();
    if (item.action) {
        item.action();
    } else if (item.href) {
        router.visit(item.href);
    }
}

function onInputKeydown(event: KeyboardEvent) {
    const total = filteredItems.value.length;
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (total > 0) activeIndex.value = (activeIndex.value + 1) % total;
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (total > 0) activeIndex.value = (activeIndex.value - 1 + total) % total;
    } else if (event.key === 'Enter') {
        event.preventDefault();
        const selected = filteredItems.value[activeIndex.value];
        if (selected) execute(selected);
    }
}

function onGlobalShortcut(event: KeyboardEvent) {
    if (!props.shortcutEnabled) return;
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        emit('update:open', !props.open);
    }
}

watch(
    () => props.open,
    (val) => {
        if (val) {
            query.value = '';
            activeIndex.value = 0;
            nextTick(() => inputRef.value?.focus());
        }
    },
);

watch(query, () => {
    activeIndex.value = 0;
});

useFocusTrap(panelRef, isOpen);
useEscapeKey(close, isOpen);

onMounted(() => window.addEventListener('keydown', onGlobalShortcut));
onBeforeUnmount(() => window.removeEventListener('keydown', onGlobalShortcut));
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-120 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open"
                class="fixed inset-0 z-[75] flex items-start justify-center pt-[12vh] px-4 bg-black/45 backdrop-blur-sm"
                @mousedown.self="close"
            >
                <div
                    ref="panelRef"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Pencarian cepat perintah"
                    class="w-full max-w-xl rounded-[var(--radius-xl)] border border-[var(--border-default)] bg-[var(--bg-surface)] shadow-attio-modal overflow-hidden"
                >
                    <div class="flex items-center gap-2.5 px-4 h-12 border-b border-[var(--border-default)]">
                        <Search class="w-4 h-4 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                        <input
                            ref="inputRef"
                            v-model="query"
                            type="text"
                            :placeholder="placeholder"
                            class="w-full bg-transparent text-[13.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none"
                            @keydown="onInputKeydown"
                        />
                        <UiKbd>Esc</UiKbd>
                    </div>

                    <div class="max-h-[340px] overflow-y-auto p-2 space-y-2">
                        <div v-if="filteredItems.length === 0" class="py-10 text-center text-[13px] text-[var(--text-muted)]">
                            Tidak ada perintah yang cocok untuk "{{ query }}".
                        </div>

                        <div v-for="section in groupedItems" :key="section.group" class="space-y-0.5">
                            <div class="px-2.5 py-1 text-[10.5px] font-semibold uppercase tracking-wide text-[var(--text-muted)]">
                                {{ section.group }}
                            </div>
                            <button
                                v-for="entry in section.entries"
                                :key="entry.item.id"
                                type="button"
                                class="w-full flex items-center justify-between gap-3 rounded-[var(--radius-sm)] px-2.5 py-2 text-left transition"
                                :class="activeIndex === entry.flatIndex ? 'bg-[var(--bg-active)] text-[var(--text-primary)]' : 'text-[var(--text-primary)] hover:bg-[var(--bg-hover)]'"
                                @mouseenter="activeIndex = entry.flatIndex"
                                @click="execute(entry.item)"
                            >
                                <span class="inline-flex items-center gap-2.5 min-w-0">
                                    <component :is="entry.item.icon" v-if="entry.item.icon" class="w-4 h-4 text-[var(--text-secondary)] shrink-0" aria-hidden="true" />
                                    <span class="min-w-0">
                                        <span class="block text-[13px] font-medium truncate">{{ entry.item.label }}</span>
                                        <span v-if="entry.item.description" class="block text-[11.5px] text-[var(--text-muted)] truncate">{{ entry.item.description }}</span>
                                    </span>
                                </span>
                                <span v-if="entry.item.shortcut?.length" class="inline-flex items-center gap-0.5 shrink-0">
                                    <UiKbd v-for="k in entry.item.shortcut" :key="k">{{ k }}</UiKbd>
                                </span>
                            </button>
                        </div>
                    </div>

                    <div class="px-4 py-2 border-t border-[var(--border-subtle)] bg-[var(--bg-sidebar)] flex flex-wrap items-center gap-4 text-[11px] text-[var(--text-muted)]">
                        <span class="inline-flex items-center gap-1">
                            <ArrowUp class="w-3 h-3" aria-hidden="true" />
                            <ArrowDown class="w-3 h-3" aria-hidden="true" />
                            Navigasi
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <CornerDownLeft class="w-3 h-3" aria-hidden="true" />
                            Pilih
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <UiKbd>Esc</UiKbd>
                            Tutup
                        </span>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
