<script setup lang="ts">
import SettingsShell from '@/components/settings/SettingsShell.vue';
import {
    AlertDialog,
    Badge,
    Button,
    CopyButton,
    Input,
    Modal,
    PinInput,
    UiAlert,
} from '@/components/ui/kit';
import { useToast } from '@/composables/useToast';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Passkeys, UserCancelledError } from '@laravel/passkeys';
import { KeyRound, Plus, RefreshCw, ShieldCheck, Trash2 } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

interface PasskeyItem {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
}

const props = defineProps<{
    canManageTwoFactor: boolean;
    twoFactorEnabled: boolean;
    requiresConfirmation: boolean;
    canManagePasskeys: boolean;
    passkeys: PasskeyItem[];
    sectionLabels: {
        password: string;
        twoFactor: string | null;
        twoFactorAction: string | null;
        passkeys: string | null;
        passkeysEmpty: string | null;
    };
}>();

const toast = useToast();

function csrfHeaders(): Record<string, string> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };
    const meta = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
    if (meta) {
        headers['X-CSRF-TOKEN'] = meta;
    }
    const xsrfMatch = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    if (xsrfMatch?.[1]) {
        headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrfMatch[1]);
    }
    return headers;
}

// --- Ubah Kata Sandi ---
const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function submitPassword() {
    passwordForm.put('/settings/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
        onError: () => passwordForm.reset('current_password', 'password', 'password_confirmation'),
    });
}

// --- Two-Factor Authentication (Fortify endpoints) ---
const tfaModalOpen = ref(false);
const tfaStep = ref<'qr' | 'confirm'>('qr');
const tfaLoading = ref(false);
const tfaQrSvg = ref('');
const tfaSecretKey = ref('');
const tfaCode = ref('');
const tfaError = ref('');
const disableConfirmOpen = ref(false);
const disablingTfa = ref(false);

async function startEnableTwoFactor() {
    tfaError.value = '';
    tfaCode.value = '';
    tfaQrSvg.value = '';
    tfaSecretKey.value = '';
    tfaStep.value = 'qr';
    tfaModalOpen.value = true;
    tfaLoading.value = true;

    try {
        const enableRes = await fetch('/user/two-factor-authentication', {
            method: 'POST',
            headers: csrfHeaders(),
            credentials: 'same-origin',
        });
        if (!enableRes.ok && enableRes.status !== 200) {
            throw new Error('Gagal memulai pengaturan verifikasi dua langkah.');
        }

        const [qrRes, keyRes] = await Promise.all([
            fetch('/user/two-factor-qr-code', { headers: csrfHeaders(), credentials: 'same-origin' }),
            fetch('/user/two-factor-secret-key', { headers: csrfHeaders(), credentials: 'same-origin' }),
        ]);

        if (qrRes.ok) {
            const qrData = (await qrRes.json()) as { svg?: string };
            tfaQrSvg.value = qrData.svg ?? '';
        }
        if (keyRes.ok) {
            const keyData = (await keyRes.json()) as { secretKey?: string };
            tfaSecretKey.value = keyData.secretKey ?? '';
        }
    } catch (e) {
        tfaError.value = e instanceof Error ? e.message : 'Gagal memuat kode QR.';
    } finally {
        tfaLoading.value = false;
    }
}

async function confirmTwoFactor() {
    tfaError.value = '';
    tfaLoading.value = true;

    try {
        const res = await fetch('/user/confirmed-two-factor-authentication', {
            method: 'POST',
            headers: csrfHeaders(),
            credentials: 'same-origin',
            body: JSON.stringify({ code: tfaCode.value }),
        });

        if (!res.ok) {
            const body = (await res.json().catch(() => ({}))) as { message?: string; errors?: { code?: string[] } };
            tfaError.value = body.errors?.code?.[0] ?? body.message ?? 'Kode verifikasi tidak valid.';
            return;
        }

        tfaModalOpen.value = false;
        toast.success('Berhasil', 'Verifikasi dua langkah telah diaktifkan.');
        router.reload({ only: ['twoFactorEnabled', 'sectionLabels'] });
    } catch {
        tfaError.value = 'Tidak dapat terhubung ke server. Silakan coba lagi.';
    } finally {
        tfaLoading.value = false;
    }
}

function proceedFromQr() {
    if (props.requiresConfirmation) {
        tfaError.value = '';
        tfaStep.value = 'confirm';
    } else {
        tfaModalOpen.value = false;
        toast.success('Berhasil', 'Verifikasi dua langkah telah diaktifkan.');
        router.reload({ only: ['twoFactorEnabled', 'sectionLabels'] });
    }
}

async function disableTwoFactor() {
    disablingTfa.value = true;
    try {
        const res = await fetch('/user/two-factor-authentication', {
            method: 'DELETE',
            headers: csrfHeaders(),
            credentials: 'same-origin',
        });
        if (!res.ok) {
            toast.error('Gagal', 'Tidak dapat menonaktifkan verifikasi dua langkah.');
            return;
        }
        disableConfirmOpen.value = false;
        recoveryCodes.value = [];
        showRecoveryCodes.value = false;
        toast.success('Berhasil', 'Verifikasi dua langkah telah dinonaktifkan.');
        router.reload({ only: ['twoFactorEnabled', 'sectionLabels'] });
    } finally {
        disablingTfa.value = false;
    }
}

// Recovery Codes
const showRecoveryCodes = ref(false);
const recoveryCodes = ref<string[]>([]);
const loadingCodes = ref(false);

async function toggleRecoveryCodes() {
    if (showRecoveryCodes.value) {
        showRecoveryCodes.value = false;
        return;
    }
    loadingCodes.value = true;
    try {
        const res = await fetch('/user/two-factor-recovery-codes', {
            headers: csrfHeaders(),
            credentials: 'same-origin',
        });
        if (res.ok) {
            recoveryCodes.value = (await res.json()) as string[];
            showRecoveryCodes.value = true;
        }
    } finally {
        loadingCodes.value = false;
    }
}

async function regenerateRecoveryCodes() {
    loadingCodes.value = true;
    try {
        const res = await fetch('/user/two-factor-recovery-codes', {
            method: 'POST',
            headers: csrfHeaders(),
            credentials: 'same-origin',
        });
        if (res.ok) {
            const listRes = await fetch('/user/two-factor-recovery-codes', {
                headers: csrfHeaders(),
                credentials: 'same-origin',
            });
            if (listRes.ok) {
                recoveryCodes.value = (await listRes.json()) as string[];
                toast.success('Berhasil', 'Kode pemulihan baru telah dibuat.');
            }
        }
    } finally {
        loadingCodes.value = false;
    }
}

// --- Passkeys (@laravel/passkeys) ---
const passkeysSupported = ref(false);
const showPasskeyForm = ref(false);
const passkeyName = ref('');
const registeringPasskey = ref(false);
const passkeyError = ref('');
const deletingPasskey = ref<PasskeyItem | null>(null);
const removingPasskey = ref(false);

function defaultPasskeyName(): string {
    if (typeof navigator === 'undefined') return '';
    const ua = navigator.userAgent;
    const browser = [
        { pattern: /Edg|Edge/, name: 'Edge' },
        { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
        { pattern: /Firefox|FxiOS/, name: 'Firefox' },
        { pattern: /Chrome|CriOS/, name: 'Chrome' },
        { pattern: /Safari/, name: 'Safari' },
    ].find(({ pattern }) => pattern.test(ua))?.name;
    const os = [
        { pattern: /iPhone/, name: 'iPhone' },
        { pattern: /iPad|Macintosh(?=.*Mobile)/, name: 'iPad' },
        { pattern: /Android/, name: 'Android' },
        { pattern: /Mac/, name: 'Mac' },
        { pattern: /Windows/, name: 'Windows' },
    ].find(({ pattern }) => pattern.test(ua))?.name;
    return [browser, os].filter(Boolean).join(' di ') || 'Perangkat Saya';
}

onMounted(() => {
    try {
        passkeysSupported.value = Boolean(Passkeys.isSupported());
    } catch {
        passkeysSupported.value = false;
    }
    passkeyName.value = defaultPasskeyName();
});

async function registerPasskey() {
    if (!passkeyName.value.trim()) return;
    registeringPasskey.value = true;
    passkeyError.value = '';

    try {
        await Passkeys.register({ name: passkeyName.value.trim() });
        showPasskeyForm.value = false;
        passkeyName.value = defaultPasskeyName();
        toast.success('Berhasil', 'Passkey baru berhasil didaftarkan.');
        router.reload({ only: ['passkeys', 'sectionLabels'] });
    } catch (e) {
        if (!(e instanceof UserCancelledError)) {
            passkeyError.value = e instanceof Error ? e.message : 'Gagal mendaftarkan passkey.';
        }
    } finally {
        registeringPasskey.value = false;
    }
}

function confirmDeletePasskey() {
    if (!deletingPasskey.value) return;
    removingPasskey.value = true;
    router.delete(`/settings/passkeys/${deletingPasskey.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            removingPasskey.value = false;
            deletingPasskey.value = null;
        },
    });
}
</script>

<template>
    <Head title="Keamanan Akun" />

    <SettingsShell
        active-tab="security"
        heading="Keamanan Akun"
        subheading="Perbarui kata sandi, kelola verifikasi dua langkah, dan passkey perangkat Anda."
    >
        <!-- Card 1: Ubah Kata Sandi -->
        <section class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
            <div class="px-5 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">{{ sectionLabels.password }}</h2>
                <p class="text-[11.5px] text-[var(--text-muted)]">Gunakan kata sandi panjang dan unik agar akun tetap terlindungi.</p>
            </div>

            <form class="p-5 space-y-4" @submit.prevent="submitPassword">
                <Input
                    id="current-password"
                    v-model="passwordForm.current_password"
                    type="password"
                    label="Kata Sandi Saat Ini"
                    :error="passwordForm.errors.current_password"
                    password-toggle
                    required
                />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <Input
                        id="new-password"
                        v-model="passwordForm.password"
                        type="password"
                        label="Kata Sandi Baru"
                        :error="passwordForm.errors.password"
                        password-toggle
                        required
                    />
                    <Input
                        id="confirm-password"
                        v-model="passwordForm.password_confirmation"
                        type="password"
                        label="Konfirmasi Kata Sandi Baru"
                        :error="passwordForm.errors.password_confirmation"
                        password-toggle
                        required
                    />
                </div>

                <div class="flex items-center justify-end pt-3 border-t border-[var(--border-subtle)]">
                    <Button type="submit" variant="primary" :loading="passwordForm.processing">
                        Simpan Kata Sandi
                    </Button>
                </div>
            </form>
        </section>

        <!-- Card 2: Two-Factor Authentication -->
        <section
            v-if="canManageTwoFactor"
            class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden"
        >
            <div class="px-5 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">{{ sectionLabels.twoFactor }}</h2>
                    <p class="text-[11.5px] text-[var(--text-muted)]">
                        Lapisan keamanan tambahan menggunakan kode 6 digit dari aplikasi autentikator di ponsel Anda.
                    </p>
                </div>
                <Badge :variant="twoFactorEnabled ? 'success' : 'neutral'" size="sm" dot>
                    {{ twoFactorEnabled ? 'Aktif' : 'Nonaktif' }}
                </Badge>
            </div>

            <div class="p-5 space-y-4">
                <template v-if="twoFactorEnabled">
                    <p class="text-[12.5px] leading-relaxed text-[var(--text-secondary)]">
                        Saat masuk, Anda akan diminta memasukkan kode 6 digit dari aplikasi autentikator di ponsel Anda.
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        <Button variant="secondary" :loading="loadingCodes" @click="toggleRecoveryCodes">
                            {{ showRecoveryCodes ? 'Sembunyikan Kode Pemulihan' : 'Lihat Kode Pemulihan' }}
                        </Button>
                        <Button variant="danger" @click="disableConfirmOpen = true">
                            {{ sectionLabels.twoFactorAction }}
                        </Button>
                    </div>

                    <div
                        v-if="showRecoveryCodes"
                        class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-canvas)] p-4 space-y-3"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[12.5px] font-semibold text-[var(--text-primary)]">Kode Pemulihan Darurat</span>
                            <div class="inline-flex items-center gap-1.5">
                                <CopyButton
                                    v-if="recoveryCodes.length > 0"
                                    :text="recoveryCodes.join('\n')"
                                    label="Salin Semua"
                                    size="xs"
                                    variant="secondary"
                                />
                                <Button size="xs" variant="ghost" :loading="loadingCodes" @click="regenerateRecoveryCodes">
                                    <template #icon-left><RefreshCw class="w-3 h-3" aria-hidden="true" /></template>
                                    Buat Ulang
                                </Button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 font-mono text-[12.5px] bg-[var(--bg-subtle)] rounded-[var(--radius-sm)] p-3">
                            <div v-for="code in recoveryCodes" :key="code" class="select-text text-[var(--text-primary)]">
                                {{ code }}
                            </div>
                        </div>
                        <p class="text-[11px] text-[var(--text-muted)]">
                            Simpan kode ini di tempat aman. Setiap kode hanya bisa dipakai satu kali bila Anda kehilangan akses ke ponsel.
                        </p>
                    </div>
                </template>

                <template v-else>
                    <p class="text-[12.5px] leading-relaxed text-[var(--text-secondary)]">
                        Aktifkan verifikasi dua langkah agar akun tetap aman meski kata sandi Anda diketahui orang lain.
                    </p>
                    <Button variant="primary" @click="startEnableTwoFactor">
                        <template #icon-left><ShieldCheck class="w-4 h-4" aria-hidden="true" /></template>
                        {{ sectionLabels.twoFactorAction }}
                    </Button>
                </template>
            </div>
        </section>

        <!-- Card 3: Passkeys -->
        <section
            v-if="canManagePasskeys"
            class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden"
        >
            <div class="px-5 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">{{ sectionLabels.passkeys }}</h2>
                    <p class="text-[11.5px] text-[var(--text-muted)]">Masuk lebih cepat menggunakan sidik jari, pengenalan wajah, atau kunci perangkat.</p>
                </div>
                <Badge variant="neutral" size="sm" class="tabular-nums">{{ passkeys.length }} perangkat</Badge>
            </div>

            <div class="p-5 space-y-4">
                <div class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-canvas)] overflow-hidden">
                    <div v-if="passkeys.length === 0" class="p-8 text-center space-y-1.5">
                        <div class="mx-auto w-11 h-11 rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] grid place-items-center mb-2">
                            <KeyRound class="w-5 h-5 text-[var(--text-muted)]" aria-hidden="true" />
                        </div>
                        <p class="text-[13.5px] font-semibold text-[var(--text-primary)]">{{ sectionLabels.passkeysEmpty }}</p>
                        <p class="text-[12px] text-[var(--text-secondary)]">Tambahkan passkey agar Anda bisa masuk tanpa mengetik kata sandi.</p>
                    </div>

                    <div v-else class="divide-y divide-[var(--border-default)]">
                        <div
                            v-for="item in passkeys"
                            :key="item.id"
                            class="flex items-center justify-between gap-3 p-4"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] grid place-items-center shrink-0">
                                    <KeyRound class="w-4 h-4 text-[var(--brand-accent)]" aria-hidden="true" />
                                </div>
                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-medium text-[13px] text-[var(--text-primary)] truncate">{{ item.name }}</span>
                                        <Badge v-if="item.authenticator" variant="neutral" size="sm">{{ item.authenticator }}</Badge>
                                    </div>
                                    <div class="text-[11.5px] text-[var(--text-muted)]">
                                        Ditambahkan {{ item.created_at_diff }}
                                        <span v-if="item.last_used_at_diff"> &middot; Terakhir dipakai {{ item.last_used_at_diff }}</span>
                                    </div>
                                </div>
                            </div>

                            <Button
                                size="xs"
                                variant="ghost"
                                class="text-rose-600 hover:bg-rose-500/10 shrink-0"
                                aria-label="Hapus passkey"
                                @click="deletingPasskey = item"
                            >
                                <template #icon-left><Trash2 class="w-3.5 h-3.5" aria-hidden="true" /></template>
                            </Button>
                        </div>
                    </div>
                </div>

                <div v-if="!passkeysSupported" class="text-[12px] text-[var(--text-muted)]">
                    Browser ini belum mendukung pendaftaran passkey.
                </div>

                <div v-else-if="!showPasskeyForm">
                    <Button variant="primary" @click="showPasskeyForm = true">
                        <template #icon-left><Plus class="w-4 h-4" aria-hidden="true" /></template>
                        Tambah Passkey
                    </Button>
                </div>

                <form
                    v-else
                    class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-sidebar)] p-4 space-y-3"
                    @submit.prevent="registerPasskey"
                >
                    <Input
                        id="passkey-name"
                        v-model="passkeyName"
                        label="Nama Perangkat"
                        placeholder="Misalnya: Laptop Kerja, Ponsel Pribadi"
                        :error="passkeyError"
                        required
                    />
                    <div class="flex items-center gap-2">
                        <Button type="submit" variant="primary" :loading="registeringPasskey">
                            Daftarkan Passkey
                        </Button>
                        <Button variant="ghost" @click="showPasskeyForm = false; passkeyError = ''">
                            Batal
                        </Button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Modal Setup 2FA -->
        <Modal
            :open="tfaModalOpen"
            :title="tfaStep === 'qr' ? 'Aktifkan Verifikasi Dua Langkah' : 'Masukkan Kode Verifikasi'"
            :description="tfaStep === 'qr'
                ? 'Pindai kode QR di bawah memakai aplikasi autentikator ponsel Anda, atau salin kode manual.'
                : 'Masukkan 6 digit kode dari aplikasi autentikator untuk menyelesaikan aktivasi.'"
            size="md"
            @close="tfaModalOpen = false"
        >
            <div class="space-y-4">
                <UiAlert v-if="tfaError" variant="danger">{{ tfaError }}</UiAlert>

                <template v-if="tfaStep === 'qr'">
                    <div class="flex justify-center">
                        <div class="w-56 h-56 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-white p-3 flex items-center justify-center">
                            <span v-if="tfaLoading" class="text-[12px] text-neutral-500">Memuat kode QR...</span>
                            <!-- eslint-disable-next-line vue/no-v-html -->
                            <div v-else-if="tfaQrSvg" class="w-full h-full [&>svg]:w-full [&>svg]:h-full" v-html="tfaQrSvg" />
                        </div>
                    </div>

                    <div v-if="tfaSecretKey" class="space-y-1.5">
                        <div class="text-[11.5px] font-medium text-[var(--text-secondary)]">Kode manual</div>
                        <div class="flex items-center gap-2">
                            <code class="flex-1 px-3 py-2 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] text-[12.5px] font-mono break-all">
                                {{ tfaSecretKey }}
                            </code>
                            <CopyButton :text="tfaSecretKey" label="Salin" size="sm" variant="secondary" />
                        </div>
                    </div>
                </template>

                <div v-else class="flex flex-col items-center py-2">
                    <PinInput id="tfa-confirm-code" v-model="tfaCode" :length="6" label="Kode 6 Digit" />
                </div>
            </div>

            <template #footer>
                <div class="flex items-center justify-end gap-2">
                    <Button v-if="tfaStep === 'confirm'" variant="secondary" @click="tfaStep = 'qr'">
                        Kembali
                    </Button>
                    <Button variant="ghost" @click="tfaModalOpen = false">Batal</Button>
                    <Button v-if="tfaStep === 'qr'" variant="primary" :disabled="tfaLoading || !tfaQrSvg" @click="proceedFromQr">
                        Lanjutkan
                    </Button>
                    <Button v-else variant="primary" :loading="tfaLoading" :disabled="tfaCode.length < 6" @click="confirmTwoFactor">
                        Konfirmasi &amp; Aktifkan
                    </Button>
                </div>
            </template>
        </Modal>

        <!-- Dialog Nonaktifkan 2FA -->
        <AlertDialog
            :open="disableConfirmOpen"
            title="Nonaktifkan Verifikasi Dua Langkah?"
            description="Setelah dinonaktifkan, masuk ke akun Anda tidak lagi meminta kode 6 digit dari aplikasi autentikator."
            confirm-label="Ya, Nonaktifkan"
            variant="danger"
            :loading="disablingTfa"
            @confirm="disableTwoFactor"
            @cancel="disableConfirmOpen = false"
        />

        <!-- Dialog Hapus Passkey -->
        <AlertDialog
            :open="deletingPasskey !== null"
            title="Hapus Passkey?"
            :description="`Passkey &quot;${deletingPasskey?.name ?? ''}&quot; tidak dapat digunakan lagi untuk masuk.`"
            confirm-label="Ya, Hapus"
            variant="danger"
            :loading="removingPasskey"
            @confirm="confirmDeletePasskey"
            @cancel="deletingPasskey = null"
        />
    </SettingsShell>
</template>
