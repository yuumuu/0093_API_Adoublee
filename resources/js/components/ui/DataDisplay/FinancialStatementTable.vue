<script setup lang="ts">
import { computed } from 'vue';
import AccountingNumber from './AccountingNumber.vue';

export type FinancialRowType = 'group' | 'item' | 'subtotal' | 'total';

export interface FinancialStatementRow {
    id: string | number;
    code?: string;
    label: string;
    type: FinancialRowType;
    level?: number;
    amount?: number | null;
    previousAmount?: number | null;
    note?: string;
    colorMode?: 'none' | 'auto' | 'income' | 'expense';
    children?: FinancialStatementRow[];
}

interface FlattenedFinancialRow extends FinancialStatementRow {
    computedLevel: number;
}

const props = withDefaults(
    defineProps<{
        rows: FinancialStatementRow[];
        title?: string;
        subtitle?: string;
        periodLabel?: string;
        previousPeriodLabel?: string;
        showComparison?: boolean;
        currency?: string;
        showCurrency?: boolean;
        negativeFormat?: 'parentheses' | 'minus';
    }>(),
    {
        periodLabel: 'Periode Berjalan',
        previousPeriodLabel: 'Periode Sebelumnya',
        showComparison: false,
        currency: 'Rp',
        showCurrency: true,
        negativeFormat: 'parentheses',
    },
);

const flattenedRows = computed<FlattenedFinancialRow[]>(() => {
    const out: FlattenedFinancialRow[] = [];
    const walk = (items: FinancialStatementRow[], depth: number) => {
        for (const item of items) {
            const level = item.level ?? depth;
            out.push({ ...item, computedLevel: level });
            if (item.children?.length) {
                walk(item.children, level + 1);
            }
        }
    };
    walk(props.rows, 0);
    return out;
});

function rowClass(row: FlattenedFinancialRow): string {
    switch (row.type) {
        case 'group':
            return 'bg-[var(--bg-subtle)]/75 font-semibold text-[var(--text-primary)] border-t border-[var(--border-default)]';
        case 'subtotal':
            return 'bg-[var(--bg-subtle)]/40 font-semibold text-[var(--text-primary)] border-t border-[var(--border-strong)]';
        case 'total':
            return 'bg-[var(--bg-subtle)] font-bold text-[var(--text-primary)] border-t border-[var(--border-strong)] border-b-[3px] border-double border-b-[var(--text-primary)]';
        default:
            return 'hover:bg-[var(--bg-hover)] text-[var(--text-primary)] border-t border-[var(--border-subtle)]';
    }
}

function labelPaddingStyle(row: FlattenedFinancialRow): Record<string, string> {
    if (row.type === 'group' && row.computedLevel === 0) {
        return { paddingLeft: '16px' };
    }
    return { paddingLeft: `${16 + row.computedLevel * 20}px` };
}

function shouldShowAmount(row: FlattenedFinancialRow): boolean {
    if (row.type === 'group') {
        return row.amount !== undefined && row.amount !== null;
    }
    return true;
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
        <div
            v-if="title || subtitle || $slots.actions"
            class="flex flex-wrap items-start justify-between gap-3 px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-canvas)]"
        >
            <div>
                <h3 v-if="title" class="text-[14px] font-semibold text-[var(--text-primary)]">{{ title }}</h3>
                <p v-if="subtitle" class="text-[12px] text-[var(--text-secondary)] mt-0.5">{{ subtitle }}</p>
            </div>
            <div v-if="$slots.actions" class="flex items-center gap-2 shrink-0">
                <slot name="actions" />
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-[13px]">
                <thead>
                    <tr class="border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] text-[11.5px] font-semibold uppercase tracking-wide text-[var(--text-secondary)]">
                        <th class="px-4 py-2.5 text-left">Uraian Akun / Pos</th>
                        <th v-if="showComparison" class="px-4 py-2.5 text-right w-44 whitespace-nowrap">
                            {{ previousPeriodLabel }}
                        </th>
                        <th class="px-4 py-2.5 text-right w-44 whitespace-nowrap">
                            {{ periodLabel }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in flattenedRows"
                        :key="row.id"
                        :data-row-type="row.type"
                        :class="rowClass(row)"
                    >
                        <td class="py-2.5 pr-4" :style="labelPaddingStyle(row)">
                            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                                <span
                                    v-if="row.code"
                                    class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums"
                                >
                                    {{ row.code }}
                                </span>
                                <span>{{ row.label }}</span>
                                <span
                                    v-if="row.note"
                                    class="text-[11.5px] font-normal text-[var(--text-muted)]"
                                >
                                    {{ row.note }}
                                </span>
                            </div>
                        </td>

                        <td v-if="showComparison" class="px-4 py-2.5 text-right">
                            <AccountingNumber
                                v-if="shouldShowAmount(row)"
                                :value="row.previousAmount"
                                :currency="currency"
                                :show-currency="showCurrency"
                                :negative-format="negativeFormat"
                                :color-mode="row.colorMode ?? 'none'"
                                :bold="row.type === 'subtotal' || row.type === 'total'"
                                class="w-full"
                            />
                        </td>

                        <td class="px-4 py-2.5 text-right">
                            <AccountingNumber
                                v-if="shouldShowAmount(row)"
                                :value="row.amount"
                                :currency="currency"
                                :show-currency="showCurrency"
                                :negative-format="negativeFormat"
                                :color-mode="row.colorMode ?? 'none'"
                                :bold="row.type === 'subtotal' || row.type === 'total'"
                                class="w-full"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
