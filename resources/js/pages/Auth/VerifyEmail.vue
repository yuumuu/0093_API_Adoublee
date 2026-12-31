<script setup lang="ts">
import { Button, UiAlert } from '@/components/ui/kit';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';

defineProps<{
    status?: string | null;
}>();

const form = useForm({});

function resend() {
    form.post('/email/verification-notification');
}

function logout() {
    router.post('/logout');
}
</script>

<template>
    <Head title="Verifikasi Email" />

    <AuthLayout
        title="Verifikasi Email"
        description="Periksa kotak masuk Anda dan klik tautan verifikasi untuk mulai menggunakan ruang kerja."
        sticker="mail"
    >
        <UiAlert v-if="status === 'verification-link-sent'" variant="success">
            Tautan verifikasi baru telah dikirim ke alamat email Anda.
        </UiAlert>

        <div class="space-y-2.5">
            <Button variant="primary" block :loading="form.processing" @click="resend">
                Kirim Ulang Tautan Verifikasi
            </Button>
            <Button variant="ghost" block @click="logout">
                Keluar
            </Button>
        </div>
    </AuthLayout>
</template>
