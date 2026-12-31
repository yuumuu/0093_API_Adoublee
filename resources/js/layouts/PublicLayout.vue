<script setup lang="ts">
import { Button, Toast, Tooltip } from '@/components/ui/kit';
import { useTheme } from '@/composables/useTheme';
import { Link } from '@inertiajs/vue3';
import { Moon, Sun } from 'lucide-vue-next';

const { theme, toggleTheme } = useTheme();
</script>

<template>
    <div class="min-h-screen flex flex-col bg-[var(--bg-canvas)] text-[var(--text-primary)]">
        <header class="sticky top-0 z-20 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] no-print">
            <div class="mx-auto flex h-14 max-w-5xl items-center justify-between gap-3 px-4 sm:px-6">
                <Link href="/" class="flex items-center gap-2.5 font-semibold tracking-tight text-[var(--text-primary)] min-w-0">
                    <img src="/favicon.svg" alt="Adoublee" width="28" height="28" class="w-7 h-7 rounded-md object-contain shrink-0" />
                    <span class="truncate">Adoublee</span>
                    <span class="hidden sm:inline-flex items-center rounded-[var(--radius-sm)] border border-[var(--amber-border)] bg-[var(--amber-soft)] px-2 py-0.5 text-[11px] font-medium text-[var(--amber-fg)] shrink-0">
                        Laporan Publik
                    </span>
                </Link>

                <div class="flex items-center gap-2 shrink-0">
                    <Link href="/login">
                        <Button size="sm" variant="ghost">Masuk ke Adoublee</Button>
                    </Link>
                    <Tooltip :text="theme === 'dark' ? 'Mode Terang' : 'Mode Gelap'" placement="bottom">
                        <Button
                            size="icon"
                            variant="ghost"
                            class="!h-9 !w-9"
                            aria-label="Ganti tema"
                            @click="toggleTheme"
                        >
                            <Sun v-if="theme === 'dark'" class="w-4 h-4" aria-hidden="true" />
                            <Moon v-else class="w-4 h-4" aria-hidden="true" />
                        </Button>
                    </Tooltip>
                </div>
            </div>
        </header>

        <main class="flex-1 mx-auto w-full max-w-5xl px-4 py-6 sm:px-6">
            <slot />
        </main>

        <footer class="border-t border-[var(--border-default)] py-5 text-center text-[11.5px] text-[var(--text-muted)] no-print">
            Dibagikan melalui Adoublee &middot; Tautan hanya baca dengan masa berlaku terbatas
        </footer>

        <Toast />
    </div>
</template>
