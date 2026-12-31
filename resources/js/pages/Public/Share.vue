<script setup lang="ts">
import {
    Badge,
    Button,
    DataTable,
    StatCard,
    Tag,
    UiSelect,
    type DataTableColumn,
    type UiSelectOption,
} from '@/components/ui/kit';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PublicShareGroupsPage, PublicSharePayload } from '@/types';
import { formatNumber } from '@/utils/format';
import { Head, router } from '@inertiajs/vue3';
import { AlertTriangle, ChevronLeft, ChevronRight, FileText, Lock } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    share: PublicSharePayload;
    groups: PublicShareGroupsPage;
    token: string;
}>();

const perPageOptions: UiSelectOption[] = [
    { value: '10', label: '10 per halaman' },
    { value: '20', label: '20 per halaman' },
    { value: '50', label: '50 per halaman' },
];

const isLoading = ref(false);

function navigate(cursor: string | null, perPage = props.groups.per_page) {
    const query: Record<string, string | number> = {
        per_page: perPage,
    };
    if (cursor) {
        query.cursor = cursor;
    }

    router.get(`/shares/${props.token}`, query, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => {
            isLoading.value = true;
        },
        onFinish: () => {
            isLoading.value = false;
        },
    });
}

function onPerPageChange(val: string) {
    const nextPerPage = Math.max(1, Math.min(50, Number(val) || 20));
    navigate(null, nextPerPage);
}

const columns: DataTableColumn[] = [
    { key: 'key_value', label: 'Nilai Kunci Duplikat', minWidth: '180px' },
    { key: 'row_count', label: 'Jumlah', align: 'right', nowrap: true },
    { key: 'row_numbers', label: 'Nomor Baris Terlibat', minWidth: '260px' },
];

const rows = computed(() => props.groups.data as unknown as Record<string, unknown>[]);
const asGroup = (row: Record<string, unknown>) =>
    row as unknown as PublicShareGroupsPage['data'][number];
</script>

<template>
    <Head :title="share.title" />

    <PublicLayout>
        <div class="max-w-[1080px] mx-auto px-4 md:px-6 py-8 space-y-6">
            <!-- Header Card -->
            <header class="border border-[var(--border-default)] rounded-[var(--radius-xl)] bg-[var(--bg-surface)] p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <Badge variant="brand" size="sm">
                        <template #default>
                            <span class="inline-flex items-center gap-1">
                                <Lock class="w-3 h-3" aria-hidden="true" />
                                Laporan Publik &middot; Hanya Baca
                            </span>
                        </template>
                    </Badge>
                    <Badge v-if="share.ai_generated" variant="warning" size="sm">
                        <template #default>
                            <span class="inline-flex items-center gap-1">
                                <FileText class="w-3 h-3" aria-hidden="true" />
                                Disertai Ringkasan AI
                            </span>
                        </template>
                    </Badge>
                </div>

                <div>
                    <h1 class="text-[22px] font-semibold text-[var(--text-primary)] tracking-tight">
                        {{ share.title }}
                    </h1>
                    <p class="text-[13px] text-[var(--text-secondary)] mt-1">
                        Hasil deteksi duplikasi yang dibagikan secara aman melalui tautan sementara Adoublee.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-1">
                    <StatCard
                        title="Grup Duplikat"
                        :value="formatNumber(share.duplicate_group_count)"
                        :numeric-value="share.duplicate_group_count"
                        subtitle="Kelompok nilai kunci identik"
                        tone="warning"
                        sticker="warning"
                    />
                    <StatCard
                        title="Baris Terdampak"
                        :value="formatNumber(share.affected_row_count)"
                        :numeric-value="share.affected_row_count"
                        subtitle="Total baris terdeteksi ganda"
                        tone="danger"
                        sticker="report"
                    />
                </div>
            </header>

            <!-- Ringkasan AI + Disclaimer Wajib -->
            <section
                v-if="share.ai_generated && share.summary"
                class="border border-[var(--amber-border)] rounded-[var(--radius-lg)] overflow-hidden bg-[var(--bg-surface)]"
            >
                <div class="flex items-center gap-2 px-4 py-3 border-b border-[var(--amber-border)] bg-[var(--amber-soft)]">
                    <FileText class="w-4 h-4 text-[var(--amber-accent)] shrink-0" aria-hidden="true" />
                    <h2 class="text-[13.5px] font-semibold text-[var(--amber-fg)]">Ringkasan AI</h2>
                </div>
                <div class="p-4 text-[13.5px] leading-relaxed text-[var(--text-primary)] whitespace-pre-line">
                    {{ share.summary }}
                </div>
                <div class="px-4 py-2.5 border-t border-[var(--amber-border)] bg-[var(--amber-soft)]/50 flex items-start gap-2 text-[11.5px] text-[var(--amber-fg)]">
                    <AlertTriangle class="w-3.5 h-3.5 shrink-0 mt-0.5 text-[var(--amber-accent)]" aria-hidden="true" />
                    <span>
                        <strong>Perhatian:</strong> Ringkasan dibuat oleh AI dan dapat mengandung kesalahan. Harap verifikasi kembali pada tabel kelompok duplikasi di bawah.
                    </span>
                </div>
            </section>

            <!-- Catatan -->
            <section
                v-if="share.notes"
                class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 space-y-1.5"
            >
                <h2 class="text-[13px] font-semibold text-[var(--text-primary)]">Catatan</h2>
                <p class="text-[13px] text-[var(--text-secondary)] whitespace-pre-line leading-relaxed">
                    {{ share.notes }}
                </p>
            </section>

            <!-- Kelompok Duplikasi + Cursor Pagination -->
            <section
                class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden bg-[var(--bg-canvas)] transition-opacity duration-150"
                :class="isLoading ? 'opacity-65 pointer-events-none' : ''"
            >
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                    <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">
                        Daftar Kelompok Duplikasi
                    </h2>
                    <div class="w-40">
                        <UiSelect
                            :model-value="String(groups.per_page)"
                            :options="perPageOptions"
                            size="sm"
                            aria-label="Jumlah baris per halaman"
                            @update:model-value="onPerPageChange"
                        />
                    </div>
                </div>

                <DataTable
                    :columns="columns"
                    :rows="rows"
                    row-key="id"
                    :searchable="false"
                    empty-title="Tidak ada kelompok duplikat"
                    empty-description="Laporan ini tidak menemukan data ganda."
                    empty-sticker="checklist"
                    class="!border-0 !rounded-none"
                >
                    <template #cell-key_value="{ row }">
                        <span class="font-medium text-[var(--text-primary)] break-all">{{ asGroup(row).key_value || '(kosong)' }}</span>
                    </template>

                    <template #cell-row_count="{ row }">
                        <Badge variant="warning" size="sm" class="tabular-nums">
                            {{ formatNumber(asGroup(row).row_count) }} baris
                        </Badge>
                    </template>

                    <template #cell-row_numbers="{ row }">
                        <div class="flex flex-wrap gap-1 max-w-[480px]">
                            <Tag
                                v-for="num in asGroup(row).row_numbers.slice(0, 15)"
                                :key="num"
                                variant="neutral"
                                size="sm"
                                class="tabular-nums"
                            >
                                #{{ num }}
                            </Tag>
                            <Tag v-if="asGroup(row).row_numbers.length > 15" variant="brand" size="sm" class="tabular-nums">
                                +{{ asGroup(row).row_numbers.length - 15 }} baris lagi
                            </Tag>
                        </div>
                    </template>
                </DataTable>

                <!-- Cursor Pagination Bar -->
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                    <span class="text-[12px] text-[var(--text-muted)] tabular-nums">
                        Menampilkan {{ groups.data.length }} kelompok (maks. {{ groups.per_page }}/halaman)
                    </span>
                    <div class="inline-flex items-center gap-2">
                        <Button
                            size="sm"
                            variant="secondary"
                            :disabled="!groups.prev_cursor || isLoading"
                            @click="navigate(groups.prev_cursor)"
                        >
                            <template #icon-left><ChevronLeft class="w-3.5 h-3.5" aria-hidden="true" /></template>
                            Sebelumnya
                        </Button>
                        <Button
                            size="sm"
                            variant="secondary"
                            :disabled="!groups.next_cursor || isLoading"
                            @click="navigate(groups.next_cursor)"
                        >
                            Berikutnya
                            <template #icon-right><ChevronRight class="w-3.5 h-3.5" aria-hidden="true" /></template>
                        </Button>
                    </div>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>
