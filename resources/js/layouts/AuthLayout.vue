<script setup lang="ts">
import type { AppIconName } from '@/components/iconRegistry';
import { StickerIcon, Toast, Tooltip } from '@/components/ui/kit';
import { useTheme } from '@/composables/useTheme';
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Check, Moon, Sun } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        title?: string;
        description?: string;
        sticker?: AppIconName;
    }>(),
    {
        title: 'Adoublee',
        description: '',
        sticker: undefined,
    },
);

const { theme, toggleTheme } = useTheme();
</script>

<template>
    <div class="min-h-screen grid lg:grid-cols-12 bg-[var(--bg-canvas)] text-[var(--text-primary)]">
        <!-- Kolom Kiri: Form Autentikasi -->
        <div class="lg:col-span-7 flex flex-col justify-between min-h-screen">
            <header class="w-full flex items-center justify-between px-5 sm:px-8 py-4 border-b border-[var(--border-subtle)] lg:border-b-0">
                <Link
                    href="/"
                    class="inline-flex items-center gap-2 text-[13px] font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition min-h-[36px]"
                >
                    <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                    <img src="/favicon.svg" alt="Adoublee" width="20" height="20" class="w-5 h-5 rounded object-contain" />
                    <span>Beranda</span>
                </Link>

                <Tooltip :text="theme === 'dark' ? 'Mode Terang' : 'Mode Gelap'" placement="bottom">
                    <button
                        type="button"
                        aria-label="Ganti tema"
                        class="w-9 h-9 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] grid place-items-center text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-hover)] transition"
                        @click="toggleTheme"
                    >
                        <Sun v-if="theme === 'dark'" class="w-4 h-4" aria-hidden="true" />
                        <Moon v-else class="w-4 h-4" aria-hidden="true" />
                    </button>
                </Tooltip>
            </header>

            <main class="flex-1 flex items-center justify-center px-4 sm:px-8 py-8">
                <div class="w-full max-w-[440px] space-y-5">
                    <div class="flex items-start gap-3">
                        <StickerIcon v-if="sticker" :name="sticker" size="md" class="shrink-0 mt-0.5" />
                        <div class="space-y-1 min-w-0">
                            <h1 class="text-[22px] font-semibold tracking-tight text-[var(--text-primary)] leading-tight">
                                {{ title }}
                            </h1>
                            <p v-if="description" class="text-[13px] leading-relaxed text-[var(--text-secondary)]">
                                {{ description }}
                            </p>
                        </div>
                    </div>

                    <div class="rounded-[var(--radius-xl)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-6 shadow-attio-sm space-y-5">
                        <slot />
                    </div>
                </div>
            </main>

            <footer class="px-6 py-4 text-center lg:text-left text-[11.5px] text-[var(--text-muted)]">
                Adoublee &middot; Pencari Data Ganda
            </footer>
        </div>

        <!-- Kolom Kanan: Panel Ringkas Deep Forest (bersih tanpa grid/glow/angka buatan) -->
        <aside class="hidden lg:flex lg:col-span-5 bg-[#14532d] dark:bg-[#0d2919] text-white p-10 flex-col justify-between">
            <div class="flex items-center gap-2.5">
                <img src="/favicon.svg" alt="Adoublee" width="32" height="32" class="w-8 h-8 rounded-[var(--radius-sm)] object-contain bg-white/10 p-1" />
                <span class="text-[15.5px] font-semibold tracking-tight">Adoublee</span>
            </div>

            <div class="space-y-6 my-auto py-8 max-w-sm">
                <h2 class="text-[26px] font-semibold tracking-tight leading-[1.25]">
                    Rapikan data ganda dari file CSV, Excel, atau Google Sheets.
                </h2>

                <ul class="space-y-3 text-[13.5px] leading-relaxed text-emerald-100">
                    <li class="flex items-start gap-2.5">
                        <Check class="w-4 h-4 text-emerald-300 shrink-0 mt-1" aria-hidden="true" />
                        <span>Pilih kolom pembanding dan abaikan huruf besar/kecil atau spasi berlebih.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <Check class="w-4 h-4 text-emerald-300 shrink-0 mt-1" aria-hidden="true" />
                        <span>Ringkasan AI hanya dibuat dari maksimal 20 baris contoh atas izin Anda.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <Check class="w-4 h-4 text-emerald-300 shrink-0 mt-1" aria-hidden="true" />
                        <span>Bagikan laporan lewat tautan sementara yang bisa dicabut kapan saja.</span>
                    </li>
                </ul>
            </div>

            <div class="grid grid-cols-3 gap-3 pt-4 border-t border-white/20 text-[11.5px]">
                <div>
                    <div class="font-semibold text-white tabular-nums">5 MB</div>
                    <div class="text-emerald-100">Maks. 5.000 baris</div>
                </div>
                <div>
                    <div class="font-semibold text-white tabular-nums">30 kolom</div>
                    <div class="text-emerald-100">Excel 100 MB dibuka</div>
                </div>
                <div>
                    <div class="font-semibold text-white tabular-nums">10 AI / hari</div>
                    <div class="text-emerald-100">Reset harian WIB</div>
                </div>
            </div>
        </aside>

        <Toast />
    </div>
</template>
