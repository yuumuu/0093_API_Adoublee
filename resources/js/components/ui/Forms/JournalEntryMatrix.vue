<script setup lang="ts">
import AccountingNumber from '@/components/ui/DataDisplay/AccountingNumber.vue';
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import CurrencyInput from '@/components/ui/Forms/CurrencyInput.vue';
import Input from '@/components/ui/Forms/Input.vue';
import UiSelect from '@/components/ui/Forms/UiSelect.vue';
import Button from '@/components/ui/Primitives/Button.vue';
import { AlertCircle, CheckCircle2, Plus, Trash2 } from 'lucide-vue-next';
import { computed, watch } from 'vue';

export interface JournalAccountOption {
    value: string | number;
    label: string;
    code?: string;
}

export interface JournalEntryLine {
    id: string | number;
    accountId: string | number | null;
    description: string;
    debit: number;
    credit: number;
}

const props = withDefaults(
    defineProps<{
        modelValue: JournalEntryLine[];
        accounts: JournalAccountOption[];
        currency?: string;
        minRows?: number;
        disabled?: boolean;
        label?: string;
        error?: string;
    }>(),
    {
        currency: 'Rp',
        minRows: 2,
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', lines: JournalEntryLine[]): void;
    (
        e: 'balance-change',
        payload: {
            totalDebit: number;
            totalCredit: number;
            difference: number;
            isBalanced: boolean;
        },
    ): void;
}>();

const selectOptions = computed(() =>
    props.accounts.map((acc) => ({
        value: acc.value,
        label: acc.code ? `${acc.code} — ${acc.label}` : acc.label,
    })),
);

const totalDebit = computed(() =>
    props.modelValue.reduce((sum, line) => sum + (Number.isFinite(line.debit) ? line.debit : 0), 0),
);

const totalCredit = computed(() =>
    props.modelValue.reduce((sum, line) => sum + (Number.isFinite(line.credit) ? line.credit : 0), 0),
);

const difference = computed(() => Math.abs(totalDebit.value - totalCredit.value));
const hasAmount = computed(() => totalDebit.value > 0 || totalCredit.value > 0);
const isBalanced = computed(() => totalDebit.value > 0 && totalDebit.value === totalCredit.value);

const formattedDifference = computed(() => {
    const num = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(difference.value);
    return `${props.currency} ${num}`;
});

watch(
    [totalDebit, totalCredit, difference, isBalanced],
    () => {
        emit('balance-change', {
            totalDebit: totalDebit.value,
            totalCredit: totalCredit.value,
            difference: difference.value,
            isBalanced: isBalanced.value,
        });
    },
    { immediate: true },
);

let nextId = Date.now();

function updateLine(index: number, patch: Partial<JournalEntryLine>) {
    const next = props.modelValue.map((line, i) => (i === index ? { ...line, ...patch } : line));
    emit('update:modelValue', next);
}

function onDebitChange(index: number, value: number) {
    const clean = Number.isFinite(value) && value >= 0 ? value : 0;
    updateLine(index, clean > 0 ? { debit: clean, credit: 0 } : { debit: 0 });
}

function onCreditChange(index: number, value: number) {
    const clean = Number.isFinite(value) && value >= 0 ? value : 0;
    updateLine(index, clean > 0 ? { credit: clean, debit: 0 } : { credit: 0 });
}

function addRow() {
    if (props.disabled) return;
    nextId += 1;
    const newRow: JournalEntryLine = {
        id: `line-${nextId}`,
        accountId: props.accounts[0]?.value ?? null,
        description: '',
        debit: 0,
        credit: 0,
    };
    emit('update:modelValue', [...props.modelValue, newRow]);
}

function removeRow(index: number) {
    if (props.disabled || props.modelValue.length <= props.minRows) return;
    emit(
        'update:modelValue',
        props.modelValue.filter((_, i) => i !== index),
    );
}
</script>

<template>
    <div class="space-y-2.5">
        <div v-if="label || true" class="flex flex-wrap items-center justify-between gap-2">
            <span v-if="label" class="text-[12.5px] font-semibold text-[var(--text-primary)]">{{ label }}</span>
            <div class="flex items-center gap-2 ml-auto">
                <Badge v-if="!hasAmount" variant="neutral" size="sm">
                    Belum Ada Nominal
                </Badge>
                <Badge v-else-if="isBalanced" variant="success" size="sm">
                    <CheckCircle2 class="w-3 h-3 shrink-0" aria-hidden="true" />
                    <span>Seimbang / Balanced</span>
                </Badge>
                <Badge v-else variant="danger" size="sm" class="tabular-nums">
                    <AlertCircle class="w-3 h-3 shrink-0" aria-hidden="true" />
                    <span>Selisih: {{ formattedDifference }}</span>
                </Badge>
            </div>
        </div>

        <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] border-collapse text-[13px]">
                    <thead>
                        <tr class="border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] text-[11.5px] font-semibold uppercase tracking-wide text-[var(--text-secondary)]">
                            <th class="px-3 py-2.5 text-left w-56">Akun</th>
                            <th class="px-3 py-2.5 text-left">Keterangan Baris</th>
                            <th class="px-3 py-2.5 text-right w-40">Debit</th>
                            <th class="px-3 py-2.5 text-right w-40">Kredit</th>
                            <th class="px-2 py-2.5 text-center w-12">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(line, index) in modelValue"
                            :key="line.id"
                            class="border-b border-[var(--border-subtle)] last:border-b-0"
                        >
                            <td class="px-3 py-2 align-middle">
                                <UiSelect
                                    :model-value="line.accountId ?? ''"
                                    :options="selectOptions"
                                    placeholder="Pilih akun..."
                                    :disabled="disabled"
                                    @update:model-value="(val) => updateLine(index, { accountId: val === '' ? null : val })"
                                />
                            </td>
                            <td class="px-3 py-2 align-middle">
                                <Input
                                    :model-value="line.description"
                                    placeholder="Uraian singkat baris jurnal"
                                    :disabled="disabled"
                                    @update:model-value="(val) => updateLine(index, { description: val })"
                                />
                            </td>
                            <td class="px-3 py-2 align-middle">
                                <CurrencyInput
                                    :model-value="line.debit"
                                    :currency="currency"
                                    :show-stepper="false"
                                    :disabled="disabled"
                                    @update:model-value="(val) => onDebitChange(index, val)"
                                />
                            </td>
                            <td class="px-3 py-2 align-middle">
                                <CurrencyInput
                                    :model-value="line.credit"
                                    :currency="currency"
                                    :show-stepper="false"
                                    :disabled="disabled"
                                    @update:model-value="(val) => onCreditChange(index, val)"
                                />
                            </td>
                            <td class="px-2 py-2 align-middle text-center">
                                <Button
                                    size="icon"
                                    variant="ghost"
                                    :disabled="disabled || modelValue.length <= minRows"
                                    aria-label="Hapus baris jurnal"
                                    @click="removeRow(index)"
                                >
                                    <Trash2 class="w-4 h-4 text-[var(--text-muted)] hover:text-[var(--danger-fg)]" aria-hidden="true" />
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-[var(--border-strong)] bg-[var(--bg-subtle)]/70">
                            <td colspan="2" class="px-3 py-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <Button size="xs" variant="outline" :disabled="disabled" @click="addRow">
                                        <template #icon-left>
                                            <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                                        </template>
                                        Tambah Baris
                                    </Button>
                                    <span class="text-[12px] font-semibold uppercase tracking-wide text-[var(--text-secondary)]">
                                        Total
                                    </span>
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                <AccountingNumber
                                    :value="totalDebit"
                                    :currency="currency"
                                    color-mode="debit"
                                    bold
                                    class="w-full"
                                />
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                <AccountingNumber
                                    :value="totalCredit"
                                    :currency="currency"
                                    color-mode="credit"
                                    bold
                                    class="w-full"
                                />
                            </td>
                            <td />
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">
            {{ error }}
        </p>
    </div>
</template>
