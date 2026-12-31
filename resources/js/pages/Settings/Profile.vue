<script setup lang="ts">
import SettingsShell from '@/components/settings/SettingsShell.vue';
import { Avatar, Button, Input, Modal, UiAlert } from '@/components/ui/kit';
import type { SharedData } from '@/types';
import { formatShortDate } from '@/utils/format';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    mustVerifyEmail: boolean;
    hasUnverifiedEmail: boolean;
    canDeleteAccount: boolean;
    hasActiveAnalyses: boolean;
    joinedAt: string | null;
    status?: string | null;
}>();

const page = usePage<SharedData>();
const user = computed(() => page.props.auth?.user ?? null);

const profileForm = useForm({
    name: user.value?.name ?? '',
    email: user.value?.email ?? '',
});

function submitProfile() {
    profileForm.patch('/settings/profile', {
        preserveScroll: true,
    });
}

const resending = ref(false);
function resendVerification() {
    resending.value = true;
    router.post(
        '/email/verification-notification',
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                resending.value = false;
            },
        },
    );
}

const deleteOpen = ref(false);
const deleteForm = useForm({ password: '' });

function openDeleteModal() {
    deleteForm.clearErrors();
    deleteForm.reset('password');
    deleteOpen.value = true;
}

function submitDelete() {
    deleteForm.delete('/settings/profile', {
        preserveScroll: true,
        onError: () => {
            deleteForm.reset('password');
        },
        onSuccess: () => {
            deleteOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Profil Akun" />

    <SettingsShell
        active-tab="profile"
        heading="Profil Akun"
        subheading="Kelola nama tampilan, alamat email, dan status akun ruang kerja Adoublee Anda."
    >
        <!-- Ringkasan Pengguna -->
        <section
            v-if="user"
            class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-5 flex flex-wrap items-center justify-between gap-4"
        >
            <div class="flex items-center gap-3.5 min-w-0">
                <Avatar :name="user.name" size="lg" status="online" />
                <div class="min-w-0">
                    <div class="text-[15px] font-semibold text-[var(--text-primary)] truncate">
                        {{ user.name }}
                    </div>
                    <div class="text-[12.5px] text-[var(--text-secondary)] truncate">
                        {{ user.email }}
                    </div>
                </div>
            </div>
            <div class="text-[11.5px] text-[var(--text-muted)] tabular-nums">
                Bergabung {{ formatShortDate(joinedAt) }}
            </div>
        </section>

        <!-- Form Informasi Pribadi -->
        <section class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
            <div class="px-5 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Informasi Pribadi</h2>
                <p class="text-[11.5px] text-[var(--text-muted)]">Perubahan alamat email akan meminta verifikasi ulang.</p>
            </div>

            <form class="p-5 space-y-4" @submit.prevent="submitProfile">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <Input
                        id="profile-name"
                        v-model="profileForm.name"
                        label="Nama Lengkap"
                        :error="profileForm.errors.name"
                        required
                    />
                    <Input
                        id="profile-email"
                        v-model="profileForm.email"
                        type="email"
                        label="Alamat Email"
                        :error="profileForm.errors.email"
                        required
                    />
                </div>

                <UiAlert v-if="mustVerifyEmail && hasUnverifiedEmail" variant="warning" title="Email Belum Terverifikasi">
                    <div class="space-y-1.5">
                        <p>
                            Periksa kotak masuk Anda atau
                            <button
                                type="button"
                                class="font-semibold underline hover:opacity-80"
                                :disabled="resending"
                                @click="resendVerification"
                            >
                                {{ resending ? 'mengirim ulang...' : 'kirim ulang tautan verifikasi' }}
                            </button>.
                        </p>
                        <p v-if="status === 'verification-link-sent'" class="font-semibold text-emerald-700 dark:text-emerald-400">
                            Tautan verifikasi baru telah dikirim ke alamat email Anda.
                        </p>
                    </div>
                </UiAlert>

                <div class="flex items-center justify-end pt-3 border-t border-[var(--border-subtle)]">
                    <Button type="submit" variant="primary" :loading="profileForm.processing">
                        Simpan Perubahan
                    </Button>
                </div>
            </form>
        </section>

        <!-- Zona Berbahaya -->
        <section
            v-if="canDeleteAccount"
            class="rounded-[var(--radius-lg)] border border-rose-500/35 bg-rose-500/[0.03] overflow-hidden"
        >
            <div class="px-5 py-3 border-b border-rose-500/20">
                <h2 class="text-[13.5px] font-semibold text-rose-700 dark:text-rose-400">Zona Berbahaya &middot; Hapus Akun</h2>
                <p class="text-[11.5px] text-[var(--text-secondary)]">
                    Tindakan ini menghapus seluruh sumber data, aturan, laporan, dan tautan berbagi Anda secara permanen.
                </p>
            </div>

            <div class="p-5 flex flex-wrap items-center justify-between gap-4">
                <p class="text-[12px] text-[var(--text-secondary)] max-w-xl">
                    Demi keamanan data, penghapusan akun akan <strong>diblokir otomatis</strong> apabila masih ada pemeriksaan data yang sedang menunggu atau diproses.
                </p>

                <Button variant="danger" @click="openDeleteModal">
                    Hapus Akun
                </Button>
            </div>
        </section>

        <!-- Modal Konfirmasi Hapus Akun -->
        <Modal
            :open="deleteOpen"
            title="Yakin ingin menghapus akun ini?"
            description="Setelah akun dihapus, seluruh sumber data, hasil pemeriksaan, laporan, dan tautan berbagi akan dihapus permanen. Masukkan kata sandi Anda untuk konfirmasi."
            size="md"
            @close="deleteOpen = false"
        >
            <form id="delete-account-form" class="space-y-4" @submit.prevent="submitDelete">
                <UiAlert v-if="hasActiveAnalyses" variant="warning" title="Ada Pemeriksaan Aktif">
                    Akun saat ini belum dapat dihapus karena masih ada pemeriksaan data yang sedang menunggu atau diproses.
                </UiAlert>
                <Input
                    id="delete-password"
                    v-model="deleteForm.password"
                    type="password"
                    label="Kata Sandi"
                    placeholder="Masukkan kata sandi saat ini"
                    :error="deleteForm.errors.password"
                    password-toggle
                    required
                />
            </form>

            <template #footer>
                <div class="flex items-center justify-end gap-2">
                    <Button variant="secondary" @click="deleteOpen = false">Batal</Button>
                    <Button
                        type="submit"
                        form="delete-account-form"
                        variant="danger"
                        :loading="deleteForm.processing"
                    >
                        Hapus Akun Permanen
                    </Button>
                </div>
            </template>
        </Modal>
    </SettingsShell>
</template>
