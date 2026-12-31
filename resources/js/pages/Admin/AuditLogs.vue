<script setup lang="ts">
import { Badge, DataTable, type DataTableColumn } from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AuditLogItem, Paginated } from '@/types';
import { formatDateTimeWib, formatNumber } from '@/utils/format';
import { Head, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    logs: Paginated<AuditLogItem>;
    filters: {
        action: string;
    };
}>();

const actionFilter = ref(props.filters.action ?? '');
const isFiltering = ref(false);
let searchTimer: ReturnType<typeof setTimeout> | null = null;

function onSearchInput(val: string) {
    actionFilter.value = val;
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(
            '/admin/audit-logs',
            { action: val || undefined },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => {
                    isFiltering.value = true;
                },
                onFinish: () => {
                    isFiltering.value = false;
                },
            },
        );
    }, 300);
}

const columns: DataTableColumn[] = [
    { key: 'created_at', label: 'Waktu (WIB)', nowrap: true },
    { key: 'actor_email', label: 'Aktor', nowrap: true },
    { key: 'action', label: 'Aksi', nowrap: true },
    { key: 'target', label: 'Target', nowrap: true },
    { key: 'ip', label: 'Alamat IP', nowrap: true },
];

const rows = computed(() => props.logs.data as unknown as Record<string, unknown>[]);
const asLog = (row: Record<string, unknown>) => row as unknown as AuditLogItem;
</script>

<template>
    <Head title="Audit Logs" />

    <AppLayout
        title="Audit Logs"
        icon="lock"
        :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: 'Admin' }, { label: 'Audit Logs' }]"
    >
        <!-- Top Filter Strip -->
        <div class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] px-4 md:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <div class="relative w-full sm:w-80">
                <Search class="w-3.5 h-3.5 text-[var(--text-muted)] absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                <input
                    :value="actionFilter"
                    type="search"
                    placeholder="Filter action (mis. login.failed)..."
                    aria-label="Filter action"
                    class="w-full h-[var(--control-sm)] pl-8 pr-3 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:ring-2 focus:ring-[var(--brand-accent)]"
                    @input="onSearchInput(($event.target as HTMLInputElement).value)"
                />
            </div>

            <Badge variant="neutral" size="sm" class="tabular-nums">
                {{ formatNumber(logs.total) }} entri
            </Badge>
        </div>

        <div class="max-w-[1440px] mx-auto px-4 md:px-6 py-5 space-y-5">
            <div>
                <h1 class="text-[16px] font-semibold text-[var(--text-primary)]">Audit Logs</h1>
                <p class="text-[12px] text-[var(--text-secondary)]">
                    Catatan aktivitas pengguna, manipulasi resource, dan percobaan autentikasi.
                </p>
            </div>

            <section
                class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden bg-[var(--bg-canvas)] transition-opacity duration-150"
                :class="isFiltering ? 'opacity-65 pointer-events-none' : ''"
            >
                <DataTable
                    :columns="columns"
                    :rows="rows"
                    row-key="id"
                    :searchable="false"
                    :pagination="logs"
                    empty-title="Belum ada catatan audit"
                    empty-description="Aktivitas API dan login akan tercatat secara otomatis di sini."
                    empty-sticker="lock"
                    class="!border-0 !rounded-none"
                >
                    <template #cell-created_at="{ row }">
                        <span class="tabular-nums text-[var(--text-secondary)] whitespace-nowrap">
                            {{ formatDateTimeWib(asLog(row).created_at) }}
                        </span>
                    </template>

                    <template #cell-actor_email="{ row }">
                        <span class="font-medium text-[var(--text-primary)]">
                            {{ asLog(row).actor_email ?? 'Guest / System' }}
                        </span>
                    </template>

                    <template #cell-action="{ row }">
                        <Badge
                            :variant="asLog(row).action.includes('failed') || asLog(row).action.includes('deleted') ? 'danger' : 'neutral'"
                            size="sm"
                        >
                            {{ asLog(row).action }}
                        </Badge>
                    </template>

                    <template #cell-target="{ row }">
                        <span class="tabular-nums text-[var(--text-secondary)]">
                            {{ asLog(row).target_type }} #{{ asLog(row).target_id }}
                        </span>
                    </template>

                    <template #cell-ip="{ row }">
                        <span class="tabular-nums text-[var(--text-muted)]">{{ asLog(row).ip ?? '-' }}</span>
                    </template>
                </DataTable>
            </section>
        </div>
    </AppLayout>
</template>
