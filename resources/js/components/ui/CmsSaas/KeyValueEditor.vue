<script setup lang="ts">
import Button from '@/components/ui/Primitives/Button.vue';
import { AlertTriangle, Eye, EyeOff, Plus, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

export interface KeyValuePair {
    id: string | number;
    key: string;
    value: string;
    secret?: boolean;
}

const props = withDefaults(
    defineProps<{
        modelValue: KeyValuePair[];
        title?: string;
        keyPlaceholder?: string;
        valuePlaceholder?: string;
        allowSecretToggle?: boolean;
        addLabel?: string;
        disabled?: boolean;
    }>(),
    {
        keyPlaceholder: 'NAMA_KEY',
        valuePlaceholder: 'Nilai...',
        allowSecretToggle: true,
        addLabel: 'Tambah Baris',
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', pairs: KeyValuePair[]): void;
}>();

const duplicateKeys = computed(() => {
    const counts = new Map<string, number>();
    for (const pair of props.modelValue) {
        const k = pair.key.trim().toLowerCase();
        if (!k) continue;
        counts.set(k, (counts.get(k) ?? 0) + 1);
    }
    const dups = new Set<string>();
    for (const [k, c] of counts) {
        if (c > 1) dups.add(k);
    }
    return dups;
});

function isDuplicate(key: string): boolean {
    const clean = key.trim().toLowerCase();
    return Boolean(clean && duplicateKeys.value.has(clean));
}

function updatePair(index: number, patch: Partial<KeyValuePair>) {
    if (props.disabled) return;
    emit(
        'update:modelValue',
        props.modelValue.map((pair, i) => (i === index ? { ...pair, ...patch } : pair)),
    );
}

let seq = Date.now();

function addPair() {
    if (props.disabled) return;
    seq += 1;
    emit('update:modelValue', [
        ...props.modelValue,
        { id: `kv-${seq}`, key: '', value: '', secret: false },
    ]);
}

function removePair(index: number) {
    if (props.disabled) return;
    emit(
        'update:modelValue',
        props.modelValue.filter((_, i) => i !== index),
    );
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
        <div
            v-if="title || true"
            class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]"
        >
            <span v-if="title" class="text-[13px] font-semibold text-[var(--text-primary)]">{{ title }}</span>
            <span class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums ml-auto">
                {{ modelValue.length }} pasangan
            </span>
        </div>

        <div class="p-3.5 space-y-2.5">
            <div v-if="modelValue.length === 0" class="py-3 text-center text-[12.5px] text-[var(--text-muted)]">
                Belum ada pasangan key-value.
            </div>

            <div
                v-for="(pair, index) in modelValue"
                :key="pair.id"
                class="flex flex-col sm:flex-row sm:items-center gap-2"
            >
                <div class="sm:w-52 shrink-0">
                    <input
                        type="text"
                        :value="pair.key"
                        :placeholder="keyPlaceholder"
                        :disabled="disabled"
                        aria-label="Key"
                        class="w-full h-9 px-2.5 rounded-[var(--radius-sm)] border bg-[var(--bg-canvas)] text-[12.5px] font-medium text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:ring-2 focus:ring-[var(--brand-accent)]/20 disabled:opacity-60"
                        :class="
                            isDuplicate(pair.key)
                                ? 'border-[var(--warn-border)] focus:border-[var(--warn-border)]'
                                : 'border-[var(--border-strong)] focus:border-[var(--brand-accent)]'
                        "
                        @input="updatePair(index, { key: ($event.target as HTMLInputElement).value })"
                    />
                </div>

                <div class="relative flex-1 min-w-0 flex items-center">
                    <input
                        :type="pair.secret ? 'password' : 'text'"
                        :value="pair.value"
                        :placeholder="valuePlaceholder"
                        :disabled="disabled"
                        aria-label="Value"
                        :data-kv-value="pair.id"
                        class="w-full h-9 px-2.5 rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-canvas)] text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:border-[var(--brand-accent)] focus:ring-2 focus:ring-[var(--brand-accent)]/20 disabled:opacity-60"
                        :class="allowSecretToggle ? 'pr-9' : ''"
                        @input="updatePair(index, { value: ($event.target as HTMLInputElement).value })"
                    />
                    <button
                        v-if="allowSecretToggle"
                        type="button"
                        :disabled="disabled"
                        :aria-label="pair.secret ? 'Tampilkan nilai' : 'Sembunyikan nilai'"
                        class="w-7 h-7 rounded grid place-items-center text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] absolute right-1"
                        @click="updatePair(index, { secret: !pair.secret })"
                    >
                        <Eye v-if="pair.secret" class="w-3.5 h-3.5" aria-hidden="true" />
                        <EyeOff v-else class="w-3.5 h-3.5" aria-hidden="true" />
                    </button>
                </div>

                <button
                    type="button"
                    :disabled="disabled"
                    aria-label="Hapus baris"
                    class="w-9 h-9 shrink-0 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] grid place-items-center text-[var(--text-muted)] hover:border-[var(--danger-border)] hover:bg-[var(--danger-bg)] hover:text-[var(--danger-fg)] disabled:opacity-50 transition"
                    @click="removePair(index)"
                >
                    <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                </button>
            </div>

            <div
                v-if="duplicateKeys.size > 0"
                class="flex items-center gap-1.5 text-[11.5px] text-[var(--warn-fg)] pt-0.5"
                role="alert"
            >
                <AlertTriangle class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                <span>Terdapat nama key duplikat: {{ Array.from(duplicateKeys).join(', ') }}</span>
            </div>

            <div class="pt-1">
                <Button size="xs" variant="outline" :disabled="disabled" @click="addPair">
                    <template #icon-left>
                        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    {{ addLabel }}
                </Button>
            </div>
        </div>
    </div>
</template>
