<script setup lang="ts">
import type { AppIconName } from '@/components/iconRegistry';
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import StickerIcon from '@/components/ui/Primitives/StickerIcon.vue';
import { CheckCircle2, Clock, XCircle } from 'lucide-vue-next';
import { computed } from 'vue';

export type ApprovalStatus = 'pending' | 'approved' | 'rejected';

const props = withDefaults(
    defineProps<{
        status: ApprovalStatus;
        title?: string;
        reviewer?: string;
        reviewedAt?: string;
        note?: string;
        compact?: boolean;
        sticker?: AppIconName;
    }>(),
    {
        compact: false,
    },
);

const config = computed(
    () =>
        ({
            pending: {
                wrapper: 'border-[var(--warn-border)] bg-[var(--warn-bg)] text-[var(--warn-fg)]',
                icon: Clock,
                badgeVariant: 'warning' as const,
                badgeLabel: 'Pending',
                defaultTitle: 'Menunggu Pemeriksaan & Persetujuan',
            },
            approved: {
                wrapper: 'border-[var(--success-border)] bg-[var(--success-bg)] text-[var(--success-fg)]',
                icon: CheckCircle2,
                badgeVariant: 'success' as const,
                badgeLabel: 'Approved',
                defaultTitle: 'Transaksi Telah Disetujui',
            },
            rejected: {
                wrapper: 'border-[var(--danger-border)] bg-[var(--danger-bg)] text-[var(--danger-fg)]',
                icon: XCircle,
                badgeVariant: 'danger' as const,
                badgeLabel: 'Rejected',
                defaultTitle: 'Transaksi Ditolak',
            },
        })[props.status],
);
</script>

<template>
    <div
        role="status"
        class="rounded-[var(--radius-lg)] border flex flex-col gap-3"
        :class="[config.wrapper, compact ? 'p-3' : 'p-4']"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-start gap-2.5 min-w-0">
                <slot name="sticker">
                    <StickerIcon v-if="sticker" :name="sticker" size="sm" class="-mt-0.5" />
                    <component :is="config.icon" v-else class="w-5 h-5 mt-0.5 shrink-0" aria-hidden="true" />
                </slot>
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-[13.5px] font-semibold leading-snug">
                            {{ title ?? config.defaultTitle }}
                        </h3>
                        <Badge :variant="config.badgeVariant" size="sm">
                            {{ config.badgeLabel }}
                        </Badge>
                    </div>
                    <p
                        v-if="reviewer || reviewedAt"
                        class="text-[12px] opacity-85 font-sans tabular-nums"
                    >
                        <span v-if="reviewer">Oleh <strong>{{ reviewer }}</strong></span>
                        <span v-if="reviewer && reviewedAt"> · </span>
                        <span v-if="reviewedAt">{{ reviewedAt }}</span>
                    </p>
                </div>
            </div>

            <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2 shrink-0">
                <slot name="actions" />
            </div>
        </div>

        <div
            v-if="note"
            class="rounded-[var(--radius-sm)] border border-current/20 bg-[var(--bg-surface)]/80 px-3 py-2 text-[12.5px] text-[var(--text-primary)] leading-relaxed"
        >
            <span class="font-medium text-[var(--text-secondary)]">Catatan pemeriksa: </span>
            {{ note }}
        </div>
    </div>
</template>
