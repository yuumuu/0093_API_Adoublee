<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    DataTable,
    Tabs,
    type DataTableColumn,
    type TabItem,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Paginated } from '@/types';
import { formatDateTimeWib, formatNumber } from '@/utils/format';
import { Head, router } from '@inertiajs/vue3';
import { Ban, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface AdminResourceItem {
    id: number;
    owner: string;
    title: string;
    meta: string;
    status: string;
    can_revoke: boolean;
    created_at: string | null;
}

const props = defineProps<{
    tab: 'sources' | 'analyses' | 'reports' | 'shares';
    items: Paginated<AdminResourceItem>;
}>();

const activeTab = ref(props.tab);
const isLoading = ref(false);

const tabs: TabItem[] = [
    { key: 'sources', label: 'Sources' },
    { key: 'analyses', label: 'Analyses' },
    { key: 'reports', label: 'Reports' },
    { key: 'shares', label: 'Shares' },
];

function switchTab(next: string) {
    if (next === props.tab) return;
    activeTab.value = next as typeof props.tab;
    router.get(
        '/admin/resources',
        { tab: next },
        {
            preserveState: true,
            onStart: () => {
                isLoading.value = true;
            },
            onFinish: () => {
                isLoading.value = false;
            },
        },
    );
}

watch(
    () => props.tab,
    (val) => {
        activeTab.value = val;
    },
);

function revokeShare(id: number) {
    router.post(`/admin/resources/shares/${id}/revoke`, {}, { preserveScroll: true });
}

const deleteTarget = ref<AdminResourceItem | null>(null);
const deleting = ref(false);

function confirmDelete() {
    if (!deleteTarget.value) return;
    deleting.value = true;
    router.delete(`/admin/resources/${props.tab}/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
}

function statusVariant(status: string): 'success' | 'danger' | 'warning' | 'neutral' {
    if (['done', 'ready', 'active'].includes(status)) return 'success';
    if (['failed', 'revoked'].includes(status)) return 'danger';
    if (['processing', 'expired'].includes(status)) return 'warning';
    return 'neutral';
}

const columns: DataTableColumn[] = [
    { key: 'title', label: 'Judul / Nama', minWidth: '200px' },
    { key: 'owner', label: 'Pemilik', nowrap: true },
    { key: 'meta', label: 'Info', nowrap: true },
    { key: 'status', label: 'Status', nowrap: true },
    { key: 'created_at', label: 'Dibuat (WIB)', nowrap: true },
    { key: 'actions', label: 'Aksi', align: 'right', nowrap: true },
];

const rows = computed(() => props.items.data as unknown as Record<string, unknown>[]);
const asItem = (row: Record<string, unknown>) => row as unknown as AdminResourceItem;
</script>

<template>
    <Head title="Admin Resources" />

    <AppLayout
        title="Admin Resources"
        icon="kanban"
        :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: 'Admin' }, { label: 'Resource Global' }]"
    >
        <!-- Top Filter Strip -->
        <div class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] px-4 md:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <Tabs :model-value="activeTab" :items="tabs" variant="pills" @update:model-value="switchTab" />
            <Badge variant="neutral" size="sm" class="tabular-nums">
                {{ formatNumber(items.total) }} item
            </Badge>
        </div>

        <div class="max-w-[1440px] mx-auto px-4 md:px-6 py-5 space-y-5">
            <div>
                <h1 class="text-[16px] font-semibold text-[var(--text-primary)]">Resource Global (Admin)</h1>
                <p class="text-[12px] text-[var(--text-secondary)]">
                    Pantau dan kelola seluruh Sources, Analyses, Reports, dan Shares milik pengguna.
                </p>
            </div>

            <section
                class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden bg-[var(--bg-canvas)] transition-opacity duration-150"
                :class="isLoading ? 'opacity-65 pointer-events-none' : ''"
            >
                <DataTable
                    :columns="columns"
                    :rows="rows"
                    row-key="id"
                    :searchable="false"
                    :pagination="items"
                    empty-title="Belum ada data"
                    empty-description="Tidak ada resource pada kategori ini."
                    empty-sticker="kanban"
                    class="!border-0 !rounded-none"
                >
                    <template #cell-title="{ row }">
                        <span class="font-medium text-[var(--text-primary)]">{{ asItem(row).title }}</span>
                    </template>

                    <template #cell-owner="{ row }">
                        <span class="text-[var(--text-secondary)]">{{ asItem(row).owner }}</span>
                    </template>

                    <template #cell-meta="{ row }">
                        <span class="text-[var(--text-secondary)] tabular-nums">{{ asItem(row).meta }}</span>
                    </template>

                    <template #cell-status="{ row }">
                        <Badge :variant="statusVariant(asItem(row).status)" size="sm" dot>
                            {{ asItem(row).status }}
                        </Badge>
                    </template>

                    <template #cell-created_at="{ row }">
                        <span class="tabular-nums text-[var(--text-secondary)] whitespace-nowrap">
                            {{ formatDateTimeWib(asItem(row).created_at) }}
                        </span>
                    </template>

                    <template #cell-actions="{ row }">
                        <div class="inline-flex items-center justify-end gap-1.5 flex-nowrap whitespace-nowrap">
                            <Button
                                v-if="asItem(row).can_revoke"
                                size="xs"
                                variant="secondary"
                                @click="revokeShare(asItem(row).id)"
                            >
                                <template #icon-left><Ban class="w-3 h-3" aria-hidden="true" /></template>
                                Cabut
                            </Button>
                            <Button
                                size="xs"
                                variant="ghost"
                                class="text-rose-600 hover:bg-rose-500/10"
                                aria-label="Hapus resource"
                                @click="deleteTarget = asItem(row)"
                            >
                                <template #icon-left><Trash2 class="w-3.5 h-3.5" aria-hidden="true" /></template>
                            </Button>
                        </div>
                    </template>
                </DataTable>
            </section>
        </div>

        <AlertDialog
            :open="deleteTarget !== null"
            title="Hapus Resource?"
            :description="`Item &quot;${deleteTarget?.title ?? ''}&quot; akan dihapus permanen.`"
            confirm-label="Ya, Hapus"
            variant="danger"
            :loading="deleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AppLayout>
</template>
