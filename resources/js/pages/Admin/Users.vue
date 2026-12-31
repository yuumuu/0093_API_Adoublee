<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    DataTable,
    Input,
    Modal,
    Tabs,
    UiSelect,
    type DataTableColumn,
    type UiSelectOption,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AdminUserItem, Paginated, SharedData } from '@/types';
import { formatNumber, formatShortDate } from '@/utils/format';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Plus, Search, Trash2, UserPlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    users: Paginated<AdminUserItem>;
    filters: {
        search: string;
        role: string;
    };
}>();

const page = usePage<SharedData>();
const currentUserId = computed(() => page.props.auth?.user?.id ?? null);

const searchQuery = ref(props.filters.search ?? '');
const roleFilter = ref(props.filters.role ?? '');
const isFiltering = ref(false);

const roleTabs = [
    { key: '', label: 'Semua Peran' },
    { key: 'user', label: 'User' },
    { key: 'admin', label: 'Admin' },
];

const roleCreateOptions: UiSelectOption[] = [
    { value: 'user', label: 'User', description: 'Pengguna standar workspace' },
    { value: 'admin', label: 'Admin', description: 'Akses penuh administrasi & audit' },
];

let searchTimer: ReturnType<typeof setTimeout> | null = null;
function applyFilters(nextRole = roleFilter.value, nextSearch = searchQuery.value) {
    roleFilter.value = nextRole;
    searchQuery.value = nextSearch;
    router.get(
        '/admin/users',
        {
            search: nextSearch || undefined,
            role: nextRole || undefined,
        },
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
}

function onSearchInput(val: string) {
    searchQuery.value = val;
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(roleFilter.value, val), 300);
}

// Create User Modal
const createOpen = ref(false);
const form = useForm({
    name: '',
    email: '',
    password: '',
    role: 'user',
});

function openCreate() {
    form.clearErrors();
    form.reset('name', 'email', 'password');
    form.role = 'user';
    createOpen.value = true;
}

function createUser() {
    form.post('/admin/users', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            form.reset('name', 'email', 'password');
            form.role = 'user';
        },
    });
}

function toggleActive(u: AdminUserItem) {
    router.post(`/admin/users/${u.id}/toggle-active`, {}, { preserveScroll: true });
}

const deleteTarget = ref<AdminUserItem | null>(null);
const deleting = ref(false);

function confirmDelete() {
    if (!deleteTarget.value) return;
    deleting.value = true;
    router.delete(`/admin/users/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
}

const columns: DataTableColumn[] = [
    { key: 'name', label: 'Pengguna', minWidth: '200px' },
    { key: 'role', label: 'Peran', nowrap: true },
    { key: 'is_active', label: 'Status', nowrap: true },
    { key: 'created_at', label: 'Terdaftar', nowrap: true },
    { key: 'actions', label: 'Aksi', align: 'right', nowrap: true },
];

const rows = computed(() => props.users.data as unknown as Record<string, unknown>[]);
const asUser = (row: Record<string, unknown>) => row as unknown as AdminUserItem;
</script>

<template>
    <Head title="Kelola Pengguna" />

    <AppLayout
        title="Admin Users"
        icon="audit"
        :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: 'Admin' }, { label: 'Pengguna' }]"
    >
        <!-- Top Filter Strip -->
        <div class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] px-4 md:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <Tabs
                    :model-value="roleFilter"
                    :items="roleTabs"
                    variant="pills"
                    @update:model-value="(val) => applyFilters(val, searchQuery)"
                />
                <div class="relative w-full sm:w-64">
                    <Search class="w-3.5 h-3.5 text-[var(--text-muted)] absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                    <input
                        :value="searchQuery"
                        type="search"
                        placeholder="Cari nama atau email..."
                        aria-label="Cari nama atau email"
                        class="w-full h-[var(--control-sm)] pl-8 pr-3 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:ring-2 focus:ring-[var(--brand-accent)]"
                        @input="onSearchInput(($event.target as HTMLInputElement).value)"
                    />
                </div>
            </div>

            <div class="flex items-center gap-2">
                <Badge variant="neutral" size="sm" class="tabular-nums">
                    {{ formatNumber(users.total) }} pengguna
                </Badge>
                <Button variant="primary" size="sm" @click="openCreate">
                    <template #icon-left><Plus class="w-3.5 h-3.5" aria-hidden="true" /></template>
                    Tambah Pengguna
                </Button>
            </div>
        </div>

        <div class="max-w-[1440px] mx-auto px-4 md:px-6 py-5 space-y-5">
            <div>
                <h1 class="text-[16px] font-semibold text-[var(--text-primary)]">Kelola Pengguna (Admin)</h1>
                <p class="text-[12px] text-[var(--text-secondary)]">
                    Buat akun pengguna baru, aktifkan/nonaktifkan akses, atau hapus akun pengguna dari sistem.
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
                    :pagination="users"
                    empty-title="Tidak ada pengguna ditemukan"
                    empty-description="Coba ubah kata kunci pencarian atau filter peran."
                    empty-sticker="audit"
                    class="!border-0 !rounded-none"
                >
                    <template #cell-name="{ row }">
                        <div>
                            <div class="font-medium text-[var(--text-primary)]">{{ asUser(row).name }}</div>
                            <div class="text-[11px] text-[var(--text-muted)]">{{ asUser(row).email }}</div>
                        </div>
                    </template>

                    <template #cell-role="{ row }">
                        <Badge :variant="asUser(row).role === 'admin' ? 'brand' : 'neutral'" size="sm">
                            {{ asUser(row).role }}
                        </Badge>
                    </template>

                    <template #cell-is_active="{ row }">
                        <Badge :variant="asUser(row).is_active ? 'success' : 'danger'" size="sm" dot>
                            {{ asUser(row).is_active ? 'Aktif' : 'Nonaktif' }}
                        </Badge>
                    </template>

                    <template #cell-created_at="{ row }">
                        <span class="text-[var(--text-secondary)] whitespace-nowrap tabular-nums">
                            {{ formatShortDate(asUser(row).created_at) }}
                        </span>
                    </template>

                    <template #cell-actions="{ row }">
                        <div v-if="asUser(row).id !== currentUserId" class="inline-flex items-center justify-end gap-1.5 flex-nowrap whitespace-nowrap">
                            <Button size="xs" variant="secondary" @click="toggleActive(asUser(row))">
                                {{ asUser(row).is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </Button>
                            <Button
                                size="xs"
                                variant="ghost"
                                class="text-rose-600 hover:bg-rose-500/10"
                                aria-label="Hapus pengguna"
                                @click="deleteTarget = asUser(row)"
                            >
                                <template #icon-left><Trash2 class="w-3.5 h-3.5" aria-hidden="true" /></template>
                            </Button>
                        </div>
                        <span v-else class="text-[11px] text-[var(--text-muted)] pr-2">Akun Anda</span>
                    </template>
                </DataTable>
            </section>
        </div>

        <!-- Modal Tambah Pengguna -->
        <Modal
            :open="createOpen"
            title="Tambah Pengguna Baru"
            description="Akun akan langsung dapat digunakan untuk login sesuai peran yang dipilih."
            size="md"
            @close="createOpen = false"
        >
            <form id="create-user-form" class="space-y-4" @submit.prevent="createUser">
                <Input id="u-name" v-model="form.name" label="Nama Lengkap" :error="form.errors.name" required />
                <Input id="u-email" v-model="form.email" type="email" label="Alamat Email" :error="form.errors.email" required />
                <Input id="u-password" v-model="form.password" type="password" label="Kata Sandi" :error="form.errors.password" password-toggle required />
                <UiSelect id="u-role" v-model="form.role" :options="roleCreateOptions" label="Peran" :error="form.errors.role" />
            </form>
            <template #footer>
                <div class="flex items-center justify-end gap-2">
                    <Button variant="secondary" @click="createOpen = false">Batal</Button>
                    <Button type="submit" form="create-user-form" variant="primary" :loading="form.processing">
                        <template #icon-left><UserPlus class="w-3.5 h-3.5" aria-hidden="true" /></template>
                        Buat Pengguna
                    </Button>
                </div>
            </template>
        </Modal>

        <AlertDialog
            :open="deleteTarget !== null"
            title="Hapus Pengguna?"
            :description="`Akun &quot;${deleteTarget?.email ?? ''}&quot; beserta seluruh datanya akan dihapus permanen.`"
            confirm-label="Ya, Hapus"
            variant="danger"
            :loading="deleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AppLayout>
</template>
