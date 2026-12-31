<script setup lang="ts">
import { Button, Input } from '@/components/ui/kit';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    password: '',
});

function submit() {
    form.post('/user/confirm-password', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Konfirmasi Kata Sandi" />

    <AuthLayout
        title="Konfirmasi Kata Sandi"
        description="Pengaturan keamanan dilindungi. Masukkan kata sandi Anda untuk melanjutkan."
        sticker="lock"
    >
        <form class="space-y-4" @submit.prevent="submit">
            <Input
                id="password"
                v-model="form.password"
                type="password"
                label="Kata Sandi"
                placeholder="••••••••"
                :error="form.errors.password"
                password-toggle
                required
            />

            <Button type="submit" variant="primary" block :loading="form.processing">
                Konfirmasi &amp; Lanjutkan
            </Button>
        </form>
    </AuthLayout>
</template>
