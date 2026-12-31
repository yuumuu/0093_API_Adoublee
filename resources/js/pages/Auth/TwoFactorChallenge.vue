<script setup lang="ts">
import { Button, Input, PinInput } from '@/components/ui/kit';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const useRecovery = ref(false);

const form = useForm({
    code: '',
    recovery_code: '',
});

function submit() {
    form.post('/two-factor-challenge', {
        onFinish: () => form.reset(),
    });
}
</script>

<template>
    <Head title="Autentikasi Dua Faktor" />

    <AuthLayout
        title="Verifikasi Dua Langkah"
        :description="useRecovery ? 'Masukkan salah satu kode pemulihan darurat Anda.' : 'Masukkan 6 digit kode dari aplikasi autentikator di ponsel Anda.'"
        sticker="audit"
    >
        <form class="space-y-4" @submit.prevent="submit">
            <PinInput
                v-if="!useRecovery"
                id="code"
                v-model="form.code"
                :length="6"
                label="Kode Autentikator"
                :error="form.errors.code"
            />

            <Input
                v-else
                id="recovery_code"
                v-model="form.recovery_code"
                label="Kode Pemulihan"
                placeholder="xxxxx-xxxxx"
                :error="form.errors.recovery_code"
            />

            <Button type="submit" variant="primary" block :loading="form.processing">
                Verifikasi
            </Button>
        </form>

        <div class="text-center pt-1 border-t border-[var(--border-subtle)]">
            <button
                type="button"
                class="text-[12.5px] font-medium text-[var(--link-fg)] hover:underline cursor-pointer"
                @click="useRecovery = !useRecovery; form.clearErrors()"
            >
                {{ useRecovery ? 'Gunakan kode autentikator' : 'Gunakan kode pemulihan' }}
            </button>
        </div>
    </AuthLayout>
</template>
