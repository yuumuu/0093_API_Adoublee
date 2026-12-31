<script setup lang="ts">
import UiProgress from '@/components/ui/Feedback/UiProgress.vue';
import Checkbox from '@/components/ui/Forms/Checkbox.vue';
import Button from '@/components/ui/Primitives/Button.vue';
import { Eye, EyeOff, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

export interface ChecklistItem {
    id: string | number;
    title: string;
    completed: boolean;
    assignee?: string;
}

const props = withDefaults(
    defineProps<{
        modelValue: ChecklistItem[];
        title?: string;
        placeholder?: string;
        allowAdd?: boolean;
        allowRemove?: boolean;
        disabled?: boolean;
    }>(),
    {
        title: 'Sub-tugas',
        placeholder: 'Tambah sub-tugas, lalu tekan Enter...',
        allowAdd: true,
        allowRemove: true,
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', items: ChecklistItem[]): void;
    (e: 'add', item: ChecklistItem): void;
    (e: 'toggle', item: ChecklistItem): void;
    (e: 'remove', id: string | number): void;
}>();

const hideCompleted = ref(false);
const newTitle = ref('');

const totalCount = computed(() => props.modelValue.length);
const completedCount = computed(() => props.modelValue.filter((i) => i.completed).length);
const percent = computed(() =>
    totalCount.value > 0 ? Math.round((completedCount.value / totalCount.value) * 100) : 0,
);

const visibleItems = computed(() =>
    hideCompleted.value ? props.modelValue.filter((i) => !i.completed) : props.modelValue,
);

function toggleItem(id: string | number, nextVal: boolean) {
    if (props.disabled) return;
    let toggled: ChecklistItem | null = null;
    const next = props.modelValue.map((item) => {
        if (item.id === id) {
            toggled = { ...item, completed: nextVal };
            return toggled;
        }
        return item;
    });
    emit('update:modelValue', next);
    if (toggled) {
        emit('toggle', toggled);
    }
}

let seq = Date.now();

function addItem() {
    if (props.disabled || !props.allowAdd) return;
    const title = newTitle.value.trim();
    if (!title) return;
    seq += 1;
    const item: ChecklistItem = {
        id: `chk-${seq}`,
        title,
        completed: false,
    };
    emit('update:modelValue', [...props.modelValue, item]);
    emit('add', item);
    newTitle.value = '';
}

function removeItem(id: string | number) {
    if (props.disabled || !props.allowRemove) return;
    emit(
        'update:modelValue',
        props.modelValue.filter((item) => item.id !== id),
    );
    emit('remove', id);
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 space-y-3">
        <!-- Header & Toggle -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <h3 class="text-[13.5px] font-semibold text-[var(--text-primary)]">{{ title }}</h3>
                <span class="text-[12px] font-medium text-[var(--text-secondary)] font-sans tabular-nums">
                    {{ completedCount }}/{{ totalCount }} Selesai – {{ percent }}%
                </span>
            </div>

            <button
                v-if="completedCount > 0"
                type="button"
                class="inline-flex items-center gap-1.5 rounded-[var(--radius-xs)] px-2 py-1 text-[11.5px] font-medium text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                @click="hideCompleted = !hideCompleted"
            >
                <Eye v-if="hideCompleted" class="w-3.5 h-3.5" aria-hidden="true" />
                <EyeOff v-else class="w-3.5 h-3.5" aria-hidden="true" />
                <span>{{ hideCompleted ? 'Tampilkan semua' : 'Sembunyikan selesai' }}</span>
            </button>
        </div>

        <UiProgress
            :value="percent"
            :variant="percent === 100 && totalCount > 0 ? 'success' : 'brand'"
            :show-value="false"
        />

        <!-- Items -->
        <ul v-if="visibleItems.length > 0" class="divide-y divide-[var(--border-subtle)]">
            <li
                v-for="item in visibleItems"
                :key="item.id"
                class="group py-2 flex items-center gap-2.5"
            >
                <Checkbox
                    :model-value="item.completed"
                    :disabled="disabled"
                    class="flex-1 min-w-0"
                    @update:model-value="(val) => toggleItem(item.id, val)"
                />
                <span
                    class="flex-1 min-w-0 -ml-2 text-[13px] cursor-pointer select-none truncate"
                    :class="item.completed ? 'line-through text-[var(--text-muted)]' : 'text-[var(--text-primary)]'"
                    @click="toggleItem(item.id, !item.completed)"
                >
                    {{ item.title }}
                </span>
                <span v-if="item.assignee" class="text-[11px] text-[var(--text-muted)] shrink-0">
                    {{ item.assignee }}
                </span>
                <button
                    v-if="allowRemove && !disabled"
                    type="button"
                    aria-label="Hapus sub-tugas"
                    class="w-6 h-6 shrink-0 rounded-[var(--radius-xs)] grid place-items-center text-[var(--text-muted)] opacity-70 hover:opacity-100 hover:bg-[var(--danger-bg)] hover:text-[var(--danger-fg)] transition"
                    @click="removeItem(item.id)"
                >
                    <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                </button>
            </li>
        </ul>

        <p v-else class="py-2 text-[12px] text-[var(--text-muted)]">
            {{ hideCompleted && completedCount > 0 ? 'Semua sub-tugas yang tampil sudah selesai.' : 'Belum ada sub-tugas.' }}
        </p>

        <!-- Inline Add -->
        <div v-if="allowAdd && !disabled" class="flex items-center gap-2 pt-2 border-t border-[var(--border-subtle)]">
            <input
                v-model="newTitle"
                type="text"
                :placeholder="placeholder"
                class="flex-1 min-w-0 h-8 px-2.5 rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-canvas)] text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:border-[var(--brand-accent)] focus:ring-2 focus:ring-[var(--brand-accent)]/20"
                @keydown.enter.prevent="addItem"
            />
            <Button size="xs" variant="secondary" :disabled="!newTitle.trim()" @click="addItem">
                <template #icon-left>
                    <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                </template>
                Tambah
            </Button>
        </div>
    </div>
</template>
