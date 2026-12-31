<script setup lang="ts">
import { Button, Input } from '@/components/ui/kit';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Daftar" />

    <AuthLayout
        title="Buat Akun Baru"
        description="Lengkapi data berikut untuk mulai memeriksa data ganda."
        sticker="plus-circle"
    >
        <form class="space-y-4" @submit.prevent="submit">
            <Input
                id="name"
                v-model="form.name"
                label="Nama Lengkap"
                placeholder="Nama Anda"
                :error="form.errors.name"
                required
            />

            <Input
                id="email"
                v-model="form.email"
                type="email"
                label="Alamat Email"
                placeholder="email@contoh.com"
                :error="form.errors.email"
                required
            />

            <Input
                id="password"
                v-model="form.password"
                type="password"
                label="Kata Sandi"
                placeholder="Minimal 8 karakter"
                hint="Gunakan kombinasi huruf dan angka minimal 8 karakter."
                :error="form.errors.password"
                password-toggle
                required
            />

            <Input
                id="password_confirmation"
                v-model="form.password_confirmation"
                type="password"
                label="Konfirmasi Kata Sandi"
                placeholder="Ulangi kata sandi"
                :error="form.errors.password_confirmation"
                password-toggle
                required
            />

            <Button type="submit" variant="primary" block :loading="form.processing">
                Buat Akun
            </Button>
        </form>

        <p class="text-center text-[12.5px] text-[var(--text-secondary)] pt-1 border-t border-[var(--border-subtle)]">
            Sudah punya akun?
            <Link href="/login" class="font-semibold text-[var(--link-fg)] hover:underline">
                Masuk
            </Link>
        </p>
    </AuthLayout>
</template>
