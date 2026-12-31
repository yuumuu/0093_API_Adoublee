<script setup lang="ts">
import { Sun, SunMedium, Sunset } from 'lucide-vue-next';
import { computed, type Component } from 'vue';

export type TimeSlotStatus = 'available' | 'full' | 'past';
export type TimeSlotSession = 'pagi' | 'siang' | 'sore';

export interface TimeSlotItem {
    id: string;
    time: string;
    endTime?: string;
    status: TimeSlotStatus;
    session?: TimeSlotSession;
    remaining?: number;
    priceLabel?: string;
}

interface SessionGroup {
    key: TimeSlotSession;
    label: string;
    icon: Component;
    items: TimeSlotItem[];
}

const props = withDefaults(
    defineProps<{
        slots: TimeSlotItem[];
        modelValue: string | string[] | null;
        multiple?: boolean;
        intervalLabel?: string;
        showLegend?: boolean;
        disabled?: boolean;
    }>(),
    {
        multiple: false,
        showLegend: true,
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string | string[] | null): void;
    (e: 'select', slot: TimeSlotItem): void;
}>();

function inferSession(slot: TimeSlotItem): TimeSlotSession {
    if (slot.session) return slot.session;
    const hour = Number.parseInt(slot.time.split(':')[0] ?? '9', 10);
    if (Number.isFinite(hour)) {
        if (hour < 12) return 'pagi';
        if (hour < 15) return 'siang';
    }
    return 'sore';
}

const groups = computed<SessionGroup[]>(() => {
    const buckets: Record<TimeSlotSession, TimeSlotItem[]> = {
        pagi: [],
        siang: [],
        sore: [],
    };
    for (const slot of props.slots) {
        buckets[inferSession(slot)].push(slot);
    }

    const meta: Array<{ key: TimeSlotSession; label: string; icon: Component }> = [
        { key: 'pagi', label: 'Pagi', icon: Sun },
        { key: 'siang', label: 'Siang', icon: SunMedium },
        { key: 'sore', label: 'Sore', icon: Sunset },
    ];

    return meta
        .filter((m) => buckets[m.key].length > 0)
        .map((m) => ({ ...m, items: buckets[m.key] }));
});

function isSelected(id: string): boolean {
    if (Array.isArray(props.modelValue)) {
        return props.modelValue.includes(id);
    }
    return props.modelValue === id;
}

function isDisabled(slot: TimeSlotItem): boolean {
    return props.disabled || slot.status === 'full' || slot.status === 'past';
}

function handleSelect(slot: TimeSlotItem) {
    if (isDisabled(slot)) return;

    if (props.multiple) {
        const current = Array.isArray(props.modelValue) ? props.modelValue : [];
        const exists = current.includes(slot.id);
        const next = exists ? current.filter((v) => v !== slot.id) : [...current, slot.id];
        emit('update:modelValue', next);
    } else {
        const next = props.modelValue === slot.id ? null : slot.id;
        emit('update:modelValue', next);
    }
    emit('select', slot);
}

function subLabel(slot: TimeSlotItem): string {
    if (slot.status === 'full') return 'Penuh';
    if (slot.status === 'past') return 'Terlewat';
    if (slot.priceLabel) return slot.priceLabel;
    if (slot.remaining !== undefined) return `Sisa ${slot.remaining}`;
    return 'Tersedia';
}
</script>

<template>
    <div class="space-y-4">
        <div
            v-if="showLegend || intervalLabel"
            class="flex flex-wrap items-center justify-between gap-2 text-[11.5px] text-[var(--text-secondary)]"
        >
            <span v-if="intervalLabel" class="font-medium text-[var(--text-primary)]">
                {{ intervalLabel }}
            </span>
            <div v-if="showLegend" class="flex flex-wrap items-center gap-3 ml-auto">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-[3px] border border-[var(--border-strong)] bg-[var(--bg-surface)]" aria-hidden="true" />
                    Tersedia
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-[3px] bg-[var(--btn-primary-bg)]" aria-hidden="true" />
                    Dipilih
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-[3px] border border-[var(--border-default)] bg-[var(--bg-subtle)] opacity-70" aria-hidden="true" />
                    Penuh / Terlewat
                </span>
            </div>
        </div>

        <div v-for="group in groups" :key="group.key" class="space-y-2" :data-slot-session="group.key">
            <div class="flex items-center gap-1.5 text-[12px] font-semibold text-[var(--text-secondary)]">
                <component :is="group.icon" class="w-3.5 h-3.5 text-[var(--text-muted)]" aria-hidden="true" />
                <span>{{ group.label }}</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2">
                <button
                    v-for="slot in group.items"
                    :key="slot.id"
                    type="button"
                    :disabled="isDisabled(slot)"
                    :aria-pressed="isSelected(slot.id)"
                    :data-slot-id="slot.id"
                    :data-slot-status="slot.status"
                    class="rounded-[var(--radius-sm)] border px-2.5 py-2 text-center transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]/40"
                    :class="[
                        isSelected(slot.id)
                            ? 'bg-[var(--btn-primary-bg)] border-[var(--brand-accent)] text-[var(--btn-primary-fg)] shadow-attio-xs'
                            : isDisabled(slot)
                                ? 'bg-[var(--bg-subtle)] border-[var(--border-default)] text-[var(--text-muted)] opacity-65 cursor-not-allowed'
                                : 'bg-[var(--bg-surface)] border-[var(--border-strong)] text-[var(--text-primary)] hover:border-[var(--brand-accent)] hover:bg-[var(--brand-accent-soft)] cursor-pointer',
                    ]"
                    @click="handleSelect(slot)"
                >
                    <div
                        class="text-[12.5px] font-semibold font-sans tabular-nums"
                        :class="slot.status === 'full' || slot.status === 'past' ? 'line-through' : ''"
                    >
                        {{ slot.endTime ? `${slot.time} – ${slot.endTime}` : slot.time }}
                    </div>
                    <div
                        class="mt-0.5 text-[10.5px] font-medium font-sans tabular-nums"
                        :class="
                            isSelected(slot.id)
                                ? 'text-white/90'
                                : slot.status === 'full'
                                    ? 'text-[var(--danger-fg)]'
                                    : slot.status === 'past'
                                        ? 'text-[var(--text-muted)]'
                                        : 'text-[var(--success-fg)]'
                        "
                    >
                        {{ subLabel(slot) }}
                    </div>
                </button>
            </div>
        </div>
    </div>
</template>
