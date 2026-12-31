<script setup lang="ts">
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import CopyButton from '@/components/ui/Primitives/CopyButton.vue';
import { Check, ChevronDown, ClipboardList, Package, PackageCheck, Truck } from 'lucide-vue-next';
import { computed, ref } from 'vue';

export interface OrderTrackingStage {
    key: string;
    label: string;
    timestamp?: string;
    description?: string;
}

export interface TrackingLogEntry {
    id: string | number;
    timestamp: string;
    location?: string;
    description: string;
    isLatest?: boolean;
}

const STAGE_ICONS = [ClipboardList, Package, Truck, PackageCheck];

const props = withDefaults(
    defineProps<{
        stages?: OrderTrackingStage[];
        currentStage: number;
        orientation?: 'horizontal' | 'vertical';
        courier?: string;
        trackingNumber?: string;
        estimatedArrival?: string;
        logs?: TrackingLogEntry[];
        collapsibleLogs?: boolean;
    }>(),
    {
        stages: () => [
            { key: 'created', label: 'Pesanan Dibuat' },
            { key: 'packed', label: 'Dikemas' },
            { key: 'shipped', label: 'Dikirim' },
            { key: 'delivered', label: 'Tiba' },
        ],
        orientation: 'horizontal',
        logs: () => [],
        collapsibleLogs: true,
    },
);

const logsOpen = ref(true);

const clampedStage = computed(() => {
    if (props.stages.length === 0) return 0;
    return Math.min(props.stages.length - 1, Math.max(0, props.currentStage));
});

function stageStatus(idx: number): 'completed' | 'current' | 'upcoming' {
    if (idx < clampedStage.value) return 'completed';
    if (idx === clampedStage.value) return 'current';
    return 'upcoming';
}

function stageIcon(idx: number) {
    return STAGE_ICONS[idx % STAGE_ICONS.length];
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
        <!-- Header Info Kurir & Resi -->
        <div
            v-if="courier || trackingNumber || estimatedArrival"
            class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]"
        >
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[12.5px]">
                <div v-if="courier" class="flex items-center gap-1.5">
                    <Truck class="w-4 h-4 text-[var(--brand-accent)] shrink-0" aria-hidden="true" />
                    <span class="font-semibold text-[var(--text-primary)]">{{ courier }}</span>
                </div>
                <div v-if="trackingNumber" class="inline-flex items-center gap-1.5">
                    <span class="text-[var(--text-muted)]">Resi:</span>
                    <span class="font-semibold text-[var(--text-primary)] font-sans tabular-nums">
                        {{ trackingNumber }}
                    </span>
                    <CopyButton
                        :text="trackingNumber"
                        size="xs"
                        variant="ghost"
                        tooltip="Salin nomor resi"
                    />
                </div>
            </div>

            <Badge v-if="estimatedArrival" variant="brand" size="sm" class="tabular-nums">
                Estimasi: {{ estimatedArrival }}
            </Badge>
        </div>

        <!-- Stepper Horizontal -->
        <div v-if="orientation === 'horizontal'" class="p-5 overflow-x-auto">
            <ol class="flex items-start min-w-[460px]">
                <li
                    v-for="(stage, idx) in stages"
                    :key="stage.key"
                    class="flex-1 flex flex-col items-center text-center relative"
                    :data-stage-status="stageStatus(idx)"
                >
                    <span
                        v-if="idx > 0"
                        class="absolute top-4 right-1/2 w-full h-0.5 -z-0"
                        :class="idx <= clampedStage ? 'bg-[var(--brand-accent)]' : 'bg-[var(--border-default)]'"
                        aria-hidden="true"
                    />

                    <div
                        class="relative z-10 w-8 h-8 rounded-full grid place-items-center border-2 transition"
                        :class="
                            stageStatus(idx) === 'completed'
                                ? 'bg-[var(--brand-accent)] border-[var(--brand-accent)] text-white'
                                : stageStatus(idx) === 'current'
                                    ? 'bg-[var(--brand-accent-soft)] border-[var(--brand-accent)] text-[var(--link-fg)] ring-4 ring-[var(--brand-accent)]/15'
                                    : 'bg-[var(--bg-surface)] border-[var(--border-strong)] text-[var(--text-muted)]'
                        "
                    >
                        <Check v-if="stageStatus(idx) === 'completed'" class="w-4 h-4 stroke-[2.5]" aria-hidden="true" />
                        <component :is="stageIcon(idx)" v-else class="w-4 h-4" aria-hidden="true" />
                    </div>

                    <div class="mt-2 px-1.5 space-y-0.5">
                        <div
                            class="text-[12.5px] font-semibold"
                            :class="stageStatus(idx) === 'upcoming' ? 'text-[var(--text-muted)]' : 'text-[var(--text-primary)]'"
                        >
                            {{ stage.label }}
                        </div>
                        <div v-if="stage.timestamp" class="text-[11px] text-[var(--text-muted)] font-sans tabular-nums">
                            {{ stage.timestamp }}
                        </div>
                        <p v-if="stage.description" class="text-[11.5px] text-[var(--text-secondary)]">
                            {{ stage.description }}
                        </p>
                    </div>
                </li>
            </ol>
        </div>

        <!-- Stepper Vertical -->
        <div v-else class="p-5">
            <ol class="relative">
                <li
                    v-for="(stage, idx) in stages"
                    :key="stage.key"
                    class="relative flex gap-3.5"
                    :class="idx < stages.length - 1 ? 'pb-5' : ''"
                    :data-stage-status="stageStatus(idx)"
                >
                    <div class="relative flex flex-col items-center shrink-0 w-8">
                        <span
                            v-if="idx < stages.length - 1"
                            class="absolute top-8 bottom-0 left-1/2 -translate-x-1/2 w-0.5"
                            :class="idx < clampedStage ? 'bg-[var(--brand-accent)]' : 'bg-[var(--border-default)]'"
                            aria-hidden="true"
                        />
                        <div
                            class="relative z-10 w-8 h-8 rounded-full grid place-items-center border-2 transition"
                            :class="
                                stageStatus(idx) === 'completed'
                                    ? 'bg-[var(--brand-accent)] border-[var(--brand-accent)] text-white'
                                    : stageStatus(idx) === 'current'
                                        ? 'bg-[var(--brand-accent-soft)] border-[var(--brand-accent)] text-[var(--link-fg)] ring-4 ring-[var(--brand-accent)]/15'
                                        : 'bg-[var(--bg-surface)] border-[var(--border-strong)] text-[var(--text-muted)]'
                            "
                        >
                            <Check v-if="stageStatus(idx) === 'completed'" class="w-4 h-4 stroke-[2.5]" aria-hidden="true" />
                            <component :is="stageIcon(idx)" v-else class="w-4 h-4" aria-hidden="true" />
                        </div>
                    </div>

                    <div class="flex-1 min-w-0 pt-1 space-y-0.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span
                                class="text-[13px] font-semibold"
                                :class="stageStatus(idx) === 'upcoming' ? 'text-[var(--text-muted)]' : 'text-[var(--text-primary)]'"
                            >
                                {{ stage.label }}
                            </span>
                            <span v-if="stage.timestamp" class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums">
                                {{ stage.timestamp }}
                            </span>
                        </div>
                        <p v-if="stage.description" class="text-[12px] text-[var(--text-secondary)]">
                            {{ stage.description }}
                        </p>
                    </div>
                </li>
            </ol>
        </div>

        <!-- Detail Log Kurir -->
        <div v-if="logs.length > 0" class="border-t border-[var(--border-default)]">
            <button
                v-if="collapsibleLogs"
                type="button"
                :aria-expanded="logsOpen"
                class="w-full px-4 py-2.5 flex items-center justify-between text-[12.5px] font-medium text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] transition"
                @click="logsOpen = !logsOpen"
            >
                <span>Riwayat Perjalanan Paket ({{ logs.length }})</span>
                <ChevronDown
                    class="w-4 h-4 transition-transform duration-150"
                    :class="logsOpen ? 'rotate-180' : ''"
                    aria-hidden="true"
                />
            </button>
            <div v-else class="px-4 py-2.5 text-[12.5px] font-medium text-[var(--text-secondary)] bg-[var(--bg-sidebar)]/50">
                Riwayat Perjalanan Paket ({{ logs.length }})
            </div>

            <div v-if="!collapsibleLogs || logsOpen" class="px-4 pb-4 pt-1 space-y-3 border-t border-[var(--border-subtle)]">
                <div
                    v-for="(log, idx) in logs"
                    :key="log.id"
                    class="flex items-start gap-3 text-[12px]"
                >
                    <span
                        class="mt-1.5 w-2 h-2 rounded-full shrink-0"
                        :class="log.isLatest || idx === 0 ? 'bg-[var(--success-fg)] ring-4 ring-[var(--success-bg)]' : 'bg-[var(--border-strong)]'"
                        aria-hidden="true"
                    />
                    <div class="flex-1 min-w-0 space-y-0.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span
                                :class="log.isLatest || idx === 0 ? 'font-semibold text-[var(--text-primary)]' : 'text-[var(--text-secondary)]'"
                            >
                                {{ log.description }}
                            </span>
                            <time class="text-[11px] text-[var(--text-muted)] font-sans tabular-nums shrink-0">
                                {{ log.timestamp }}
                            </time>
                        </div>
                        <div v-if="log.location" class="text-[11.5px] text-[var(--text-muted)]">
                            {{ log.location }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
