<script setup lang="ts">
import { Button, Checkbox, Input, UiAlert } from '@/components/ui/kit';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{
    canResetPassword?: boolean;
    canRegister?: boolean;
    status?: string | null;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Masuk" />

    <AuthLayout
        title="Masuk ke Adoublee"
        description="Masukkan email dan kata sandi Anda untuk membuka ruang kerja."
        sticker="login"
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

            <div class="space-y-1.5">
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
                <div v-if="canResetPassword" class="text-right">
                    <Link href="/forgot-password" class="text-[12px] font-medium text-[var(--link-fg)] hover:underline">
                        Lupa kata sandi?
                    </Link>
                </div>
            </div>

            <Checkbox id="remember" v-model="form.remember" label="Ingat saya di perangkat ini" />

            <Button type="submit" variant="primary" block :loading="form.processing">
                Masuk
            </Button>
        </form>

        <p v-if="canRegister" class="text-center text-[12.5px] text-[var(--text-secondary)] pt-1 border-t border-[var(--border-subtle)]">
            Belum punya akun?
            <Link href="/register" class="font-semibold text-[var(--link-fg)] hover:underline">
                Daftar sekarang
            </Link>
        </p>
    </AuthLayout>
</template>
