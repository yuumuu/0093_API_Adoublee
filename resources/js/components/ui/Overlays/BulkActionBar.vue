<script setup lang="ts">
import Button from '@/components/ui/Primitives/Button.vue';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { X } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        selectedCount: number;
        itemLabel?: string;
        clearLabel?: string;
        position?: 'bottom-center' | 'bottom-left' | 'bottom-right';
        closeOnEscape?: boolean;
    }>(),
    {
        itemLabel: 'item',
        clearLabel: 'Batal Pilih',
        position: 'bottom-center',
        closeOnEscape: true,
    },
);

const emit = defineEmits<{
    (e: 'clear'): void;
}>();

const isVisible = computed(() => props.selectedCount > 0);
const isEscapeActive = computed(() => props.closeOnEscape && isVisible.value);

const positionClass = computed(
    () =>
        ({
            'bottom-center': 'left-1/2 -translate-x-1/2',
            'bottom-left': 'left-5',
            'bottom-right': 'right-5',
        })[props.position],
);

useEscapeKey(() => emit('clear'), isEscapeActive);
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-4 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="translate-y-4 opacity-0"
        >
            <div
                v-if="isVisible"
                role="region"
                aria-label="Aksi massal"
                class="fixed bottom-5 z-50 max-w-[calc(100vw-2rem)] flex flex-wrap items-center gap-2.5 px-3.5 py-2.5 rounded-[var(--radius-xl)] border border-[var(--border-strong)] bg-[var(--bg-surface)] shadow-attio-modal text-[var(--text-primary)]"
                :class="positionClass"
            >
                <div class="flex items-center gap-2 shrink-0">
                    <span
                        class="inline-flex items-center justify-center min-w-[24px] h-6 px-2 rounded-full bg-[var(--btn-primary-bg)] text-[var(--btn-primary-fg)] text-[12px] font-semibold font-sans tabular-nums"
                    >
                        {{ selectedCount }}
                    </span>
                    <span class="text-[12.5px] font-medium text-[var(--text-primary)] whitespace-nowrap">
                        {{ itemLabel }} dipilih
                    </span>
                </div>

                <span
                    v-if="$slots.default"
                    class="hidden sm:inline-block h-5 w-px bg-[var(--border-default)] shrink-0"
                    aria-hidden="true"
                />

                <div v-if="$slots.default" class="flex flex-wrap items-center gap-1.5">
                    <slot :clear="() => emit('clear')" />
                </div>

                <span class="hidden sm:inline-block h-5 w-px bg-[var(--border-default)] shrink-0" aria-hidden="true" />

                <Button size="sm" variant="ghost" @click="emit('clear')">
                    <template #icon-left>
                        <X class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    {{ clearLabel }}
                </Button>
            </div>
        </Transition>
    </Teleport>
</template>
