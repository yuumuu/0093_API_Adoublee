<script setup lang="ts">
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition } from '@/composables/useFloatingPosition';
import { Link } from '@inertiajs/vue3';
import { ChevronRight, MoreHorizontal } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

export interface BreadcrumbEntry {
    label: string;
    href?: string;
}

const props = withDefaults(
    defineProps<{
        items: BreadcrumbEntry[];
        maxItems?: number;
        mobileMaxItems?: number;
    }>(),
    {
        maxItems: 5,
        mobileMaxItems: 2,
    },
);

const isMobile = ref(false);
const menuOpen = ref(false);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open: menuOpen,
    placement: 'bottom',
    align: 'start',
    offset: 4,
});

function syncViewport() {
    if (typeof window !== 'undefined') {
        isMobile.value = window.innerWidth <= 640;
    }
}

const effectiveMax = computed(() => (isMobile.value ? props.mobileMaxItems : props.maxItems));

const isCollapsed = computed(() => props.items.length > effectiveMax.value && props.items.length >= 3);

const hiddenItems = computed(() => {
    if (!isCollapsed.value) return [];
    const tailCount = Math.max(1, effectiveMax.value - 1);
    return props.items.slice(1, props.items.length - tailCount);
});

const tailItems = computed(() => {
    if (!isCollapsed.value) return props.items.slice(1);
    const tailCount = Math.max(1, effectiveMax.value - 1);
    return props.items.slice(props.items.length - tailCount);
});

function closeMenu() {
    menuOpen.value = false;
}

useClickOutside([triggerRef, floatingRef], closeMenu, menuOpen);
useEscapeKey(closeMenu, menuOpen);

onMounted(() => {
    syncViewport();
    window.addEventListener('resize', syncViewport);
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', syncViewport);
});
</script>

<template>
    <nav aria-label="Breadcrumb" class="flex items-center flex-wrap gap-1 text-[12.5px]">
        <template v-if="items.length > 0">
            <!-- Item pertama -->
            <Link
                v-if="items[0].href && items.length > 1"
                :href="items[0].href"
                class="text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition"
            >
                {{ items[0].label }}
            </Link>
            <span v-else :aria-current="items.length === 1 ? 'page' : undefined" :class="items.length === 1 ? 'font-semibold text-[var(--text-primary)]' : 'text-[var(--text-secondary)]'">
                {{ items[0].label }}
            </span>

            <!-- Item tengah yang diringkas menjadi "..." -->
            <template v-if="isCollapsed">
                <ChevronRight class="w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                <span ref="triggerRef" class="inline-flex">
                    <button
                        type="button"
                        aria-label="Tampilkan jalur tersembunyi"
                        :aria-expanded="menuOpen"
                        class="h-6 px-1.5 rounded-[var(--radius-xs)] inline-flex items-center justify-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                        @click="menuOpen = !menuOpen"
                    >
                        <MoreHorizontal class="w-3.5 h-3.5" aria-hidden="true" />
                    </button>
                    <Teleport to="body">
                        <div
                            v-if="menuOpen"
                            ref="floatingRef"
                            :style="style"
                            class="z-50 min-w-[180px] rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-1 shadow-attio-popover"
                        >
                            <template v-for="(hidden, idx) in hiddenItems" :key="`${hidden.label}-${idx}`">
                                <Link
                                    v-if="hidden.href"
                                    :href="hidden.href"
                                    class="block px-2.5 py-1.5 rounded-[var(--radius-xs)] text-[12.5px] text-[var(--text-primary)] hover:bg-[var(--bg-hover)]"
                                    @click="closeMenu"
                                >
                                    {{ hidden.label }}
                                </Link>
                                <span v-else class="block px-2.5 py-1.5 text-[12.5px] text-[var(--text-secondary)]">
                                    {{ hidden.label }}
                                </span>
                            </template>
                        </div>
                    </Teleport>
                </span>
            </template>

            <!-- Item akhir -->
            <template v-for="(item, idx) in tailItems" :key="`${item.label}-${idx}`">
                <ChevronRight class="w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                <Link
                    v-if="item.href && idx < tailItems.length - 1"
                    :href="item.href"
                    class="text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition"
                >
                    {{ item.label }}
                </Link>
                <span
                    v-else
                    :aria-current="idx === tailItems.length - 1 ? 'page' : undefined"
                    :class="idx === tailItems.length - 1 ? 'font-semibold text-[var(--text-primary)]' : 'text-[var(--text-secondary)]'"
                >
                    {{ item.label }}
                </span>
            </template>
        </template>
    </nav>
</template>
