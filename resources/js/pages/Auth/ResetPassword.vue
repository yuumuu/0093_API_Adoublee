<script setup lang="ts">
import { Button, Input } from '@/components/ui/kit';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    email: string;
    token: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Reset Kata Sandi" />

    <AuthLayout
        title="Atur Kata Sandi Baru"
        description="Masukkan kata sandi baru untuk mengamankan akun Anda."
        sticker="key"
    >
        <form class="space-y-4" @submit.prevent="submit">
            <Input
                id="email"
                v-model="form.email"
                type="email"
                label="Alamat Email"
                :error="form.errors.email"
                required
            />

            <Input
                id="password"
                v-model="form.password"
                type="password"
                label="Kata Sandi Baru"
                placeholder="Minimal 8 karakter"
                :error="form.errors.password"
                password-toggle
                required
            />

            <Input
                id="password_confirmation"
                v-model="form.password_confirmation"
                type="password"
                label="Konfirmasi Kata Sandi"
                placeholder="Ulangi kata sandi baru"
                :error="form.errors.password_confirmation"
                password-toggle
                required
            />

            <Button type="submit" variant="primary" block :loading="form.processing">
                Simpan Kata Sandi Baru
            </Button>
        </form>
    </AuthLayout>
</template>
