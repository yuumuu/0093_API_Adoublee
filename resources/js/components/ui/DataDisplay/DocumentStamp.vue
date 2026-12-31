<script setup lang="ts">
import { computed } from 'vue';

export type DocumentStampStatus = 'paid' | 'draft' | 'void' | 'approved' | 'rejected' | 'custom';

const DEFAULT_LABELS: Record<DocumentStampStatus, string> = {
    paid: 'LUNAS',
    draft: 'DRAFT',
    void: 'BATAL',
    approved: 'DISETUJUI',
    rejected: 'DITOLAK',
    custom: 'STEMPEL',
};

const props = withDefaults(
    defineProps<{
        status?: DocumentStampStatus;
        label?: string;
        subtitle?: string;
        rotation?: number;
        size?: 'sm' | 'md' | 'lg';
        position?: 'inline' | 'top-right' | 'top-left' | 'center';
    }>(),
    {
        status: 'paid',
        rotation: -14,
        size: 'md',
        position: 'inline',
    },
);

const resolvedLabel = computed(() => props.label ?? DEFAULT_LABELS[props.status]);

const colorClass = computed(
    () =>
        ({
            paid: 'border-emerald-600/80 text-emerald-700 bg-emerald-50/75',
            approved: 'border-blue-600/80 text-blue-700 bg-blue-50/75',
            draft: 'border-slate-500/75 text-slate-600 bg-slate-100/75',
            void: 'border-rose-600/80 text-rose-700 bg-rose-50/75',
            rejected: 'border-rose-600/80 text-rose-700 bg-rose-50/75',
            custom: 'border-amber-600/80 text-amber-700 bg-amber-50/75',
        })[props.status],
);

const sizeClass = computed(
    () =>
        ({
            sm: 'px-2 py-0.5 text-[11px] tracking-[0.16em]',
            md: 'px-3.5 py-1 text-[14px] tracking-[0.2em]',
            lg: 'px-5 py-1.5 text-[18px] tracking-[0.24em]',
        })[props.size],
);

const positionClass = computed(
    () =>
        ({
            inline: 'inline-block',
            'top-right': 'absolute top-6 right-6 z-10',
            'top-left': 'absolute top-6 left-6 z-10',
            center: 'absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-10 opacity-30',
        })[props.position],
);
</script>

<template>
    <div
        role="status"
        :aria-label="`Status dokumen: ${resolvedLabel}`"
        class="pointer-events-none select-none rounded-[var(--radius-sm)] border-2 p-0.5 shadow-none"
        :class="[colorClass, positionClass]"
        :style="{ transform: `rotate(${rotation}deg)` }"
    >
        <div
            class="rounded-[2px] border border-current text-center leading-none"
            :class="sizeClass"
        >
            <div class="font-bold uppercase whitespace-nowrap">{{ resolvedLabel }}</div>
            <div
                v-if="subtitle"
                class="mt-1 text-[9.5px] font-semibold tracking-[0.12em] font-sans tabular-nums opacity-85"
            >
                {{ subtitle }}
            </div>
        </div>
    </div>
</template>
