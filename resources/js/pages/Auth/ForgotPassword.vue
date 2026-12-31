<script setup lang="ts">
import { Button, Input, UiAlert } from '@/components/ui/kit';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{
    status?: string | null;
}>();

const form = useForm({
    email: '',
});

function submit() {
    form.post('/forgot-password');
}
</script>

<template>
    <Head title="Lupa Kata Sandi" />

    <AuthLayout
        title="Lupa Kata Sandi"
        description="Masukkan email terdaftar Anda untuk menerima tautan pengaturan ulang kata sandi."
        sticker="mail"
    >
        <UiAlert v-if="status" variant="success">{{ status }}</UiAlert>

        <form class="space-y-4" @submit.prevent="submit">
            <Input
                id="email"
                v-model="form.email"
                type="email"
                label="Alamat Email"
                placeholder="email@contoh.com"
                :error="form.errors.email"
                required
            />

            <Button type="submit" variant="primary" block :loading="form.processing">
                Kirim Tautan Reset
            </Button>
        </form>

        <p class="text-center text-[12.5px] text-[var(--text-secondary)] pt-1 border-t border-[var(--border-subtle)]">
            <Link href="/login" class="font-medium text-[var(--link-fg)] hover:underline">
                Kembali ke halaman masuk
            </Link>
        </p>
    </AuthLayout>
</template>
