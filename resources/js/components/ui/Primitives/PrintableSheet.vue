<script setup lang="ts">
import DocumentStamp, { type DocumentStampStatus } from '@/components/ui/DataDisplay/DocumentStamp.vue';
import Button from '@/components/ui/Primitives/Button.vue';
import { Printer } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        title?: string;
        subtitle?: string;
        documentNumber?: string;
        date?: string;
        paperSize?: 'a4' | 'a5' | 'receipt';
        stamp?: DocumentStampStatus | null;
        stampLabel?: string;
        stampSubtitle?: string;
        showPrintButton?: boolean;
    }>(),
    {
        paperSize: 'a4',
        stamp: null,
        showPrintButton: true,
    },
);

const maxWidthClass = computed(
    () =>
        ({
            a4: 'max-w-[794px]',
            a5: 'max-w-[559px]',
            receipt: 'max-w-[420px]',
        })[props.paperSize],
);

function handlePrint() {
    if (typeof window !== 'undefined') {
        window.print();
    }
}
</script>

<template>
    <div class="space-y-3">
        <div
            v-if="showPrintButton || $slots.actions"
            class="no-print flex flex-wrap items-center justify-between gap-2"
        >
            <div class="text-[12px] text-[var(--text-muted)]">
                Format cetak: <span class="uppercase font-medium text-[var(--text-secondary)]">{{ paperSize }}</span>
            </div>
            <div class="flex items-center gap-2">
                <slot name="actions" />
                <Button v-if="showPrintButton" size="sm" variant="outline" @click="handlePrint">
                    <template #icon-left>
                        <Printer class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Cetak Dokumen
                </Button>
            </div>
        </div>

        <article
            class="printable-sheet relative mx-auto w-full rounded-[var(--radius-md)] border border-[#d0d5dd] bg-white text-[#1b1d21] shadow-attio-sm overflow-hidden"
            :class="[maxWidthClass, paperSize === 'receipt' ? 'p-5' : 'p-6 sm:p-8']"
        >
            <DocumentStamp
                v-if="stamp"
                :status="stamp"
                :label="stampLabel"
                :subtitle="stampSubtitle"
                position="top-right"
                size="md"
            />

            <header
                v-if="$slots.header || title || subtitle || documentNumber || date"
                class="pb-4 mb-5 border-b border-[#d0d5dd] pr-28"
            >
                <slot name="header">
                    <h3 v-if="title" class="text-[18px] font-bold tracking-tight text-[#1b1d21]">
                        {{ title }}
                    </h3>
                    <p v-if="subtitle" class="text-[12.5px] text-[#475467] mt-0.5">
                        {{ subtitle }}
                    </p>
                    <div
                        v-if="documentNumber || date"
                        class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-[12px] text-[#475467] font-sans tabular-nums"
                    >
                        <span v-if="documentNumber">
                            No. Dokumen: <strong class="text-[#1b1d21]">{{ documentNumber }}</strong>
                        </span>
                        <span v-if="date">
                            Tanggal: <strong class="text-[#1b1d21]">{{ date }}</strong>
                        </span>
                    </div>
                </slot>
            </header>

            <div class="text-[13px] text-[#1b1d21]">
                <slot />
            </div>

            <footer
                v-if="$slots.footer"
                class="mt-6 pt-4 border-t border-[#e4e7ec] break-inside-avoid text-[12px] text-[#475467]"
            >
                <slot name="footer" />
            </footer>
        </article>
    </div>
</template>
