<script setup lang="ts">
import { Button, Tooltip } from '@/components/ui/kit';
import { useTheme } from '@/composables/useTheme';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Check, Moon, Sun } from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    canRegister?: boolean;
}>();

const page = usePage<SharedData>();
const user = computed(() => page.props.auth?.user ?? null);
const { theme, toggleTheme } = useTheme();

const steps = [
    {
        num: '1',
        title: 'Unggah file atau tempel tautan',
        desc: 'Gunakan file CSV atau Excel dari perangkat Anda, atau tautan Google Sheets yang dapat diakses siapa saja yang memiliki tautan.',
    },
    {
        num: '2',
        title: 'Tentukan kolom pembanding',
        desc: 'Pilih satu atau beberapa kolom patokan (misalnya email atau nomor telepon). Anda bisa mengabaikan perbedaan huruf besar/kecil dan spasi di tepi teks.',
    },
    {
        num: '3',
        title: 'Tinjau hasil dan ringkasan AI',
        desc: 'Sistem mencocokkan baris ganda terlebih dahulu, lalu menyusun ringkasan otomatis dari contoh data jika Anda menyetujuinya. Bila kuota AI sedang habis, tabel hasil tetap siap dibuka.',
    },
    {
        num: '4',
        title: 'Unduh CSV atau bagikan tautan sementara',
        desc: 'Simpan hasil pengelompokan ke CSV untuk dibersihkan di Excel, atau kirim tautan baca-saja yang dapat Anda perpanjang atau cabut kapan saja.',
    },
];

const specs = [
    {
        label: 'Ukuran file unggahan',
        value: 'Maksimal 5 MB (CSV atau Excel .xlsx)',
    },
    {
        label: 'Isi file Excel setelah dibuka',
        value: 'Maksimal 100 MB untuk menjaga kecepatan proses',
    },
    {
        label: 'Batas baris dan kolom',
        value: 'Maksimal 5.000 baris dan 30 kolom per file',
    },
    {
        label: 'Keamanan tautan luar',
        value: 'Tautan Google Sheets dan HTTPS diperiksa otomatis sebelum dibaca',
    },
    {
        label: 'Privasi & kuota ringkasan AI',
        value: 'Maksimal 20 baris contoh dikirim hanya setelah izin Anda. Kuota 10 ringkasan per hari (reset pukul 00.00 WIB). Hasil AI selalu diberi catatan bahwa isinya dapat keliru.',
    },
    {
        label: 'Tautan berbagi laporan',
        value: 'Tautan asli hanya tampil sekali saat dibuat. Pilihan masa aktif 1, 7, atau 30 hari, dapat diperpanjang atau dicabut kapan saja, menampilkan hingga 50 kelompok per halaman.',
    },
];
</script>

<template>
    <Head title="Adoublee: Pencari Data Ganda" />

    <div class="min-h-screen flex flex-col bg-[var(--bg-canvas)] text-[var(--text-primary)]">
        <!-- Navigasi Atas -->
        <header class="sticky top-0 z-30 border-b border-[var(--border-default)] bg-[var(--bg-canvas)]">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <Link href="/" class="flex items-center gap-2.5 font-semibold tracking-tight text-[var(--text-primary)]">
                    <img src="/favicon.svg" alt="Adoublee" width="32" height="32" class="w-8 h-8 rounded-[var(--radius-sm)] object-contain" />
                    <span class="text-[15.5px]">Adoublee</span>
                </Link>

                <nav aria-label="Navigasi utama" class="hidden md:flex items-center gap-6 text-[13px] font-medium text-[var(--text-secondary)]">
                    <a href="#cara-kerja" class="hover:text-[var(--text-primary)] transition">Cara Kerja</a>
                    <a href="#batas-ketentuan" class="hover:text-[var(--text-primary)] transition">Batas &amp; Privasi</a>
                </nav>

                <div class="flex items-center gap-2">
                    <Tooltip :text="theme === 'dark' ? 'Mode Terang' : 'Mode Gelap'" placement="bottom">
                        <Button size="icon" variant="ghost" class="!h-9 !w-9" aria-label="Ganti tema" @click="toggleTheme">
                            <Sun v-if="theme === 'dark'" class="w-4 h-4" aria-hidden="true" />
                            <Moon v-else class="w-4 h-4" aria-hidden="true" />
                        </Button>
                    </Tooltip>

                    <Link v-if="user" href="/dashboard">
                        <Button variant="primary" size="sm">Buka Beranda</Button>
                    </Link>
                    <template v-else>
                        <Link href="/login">
                            <Button variant="ghost" size="sm">Masuk</Button>
                        </Link>
                        <Link v-if="canRegister" href="/register">
                            <Button variant="primary" size="sm">Buat Akun</Button>
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <!-- Hero -->
            <section class="mx-auto max-w-6xl px-4 sm:px-6 pt-14 pb-16 sm:pt-20 sm:pb-24 grid lg:grid-cols-12 gap-10 lg:gap-14 items-start">
                <div class="lg:col-span-7 space-y-6">
                    <h1 class="text-3xl sm:text-[42px] font-semibold tracking-tight leading-[1.15] text-[var(--text-primary)]">
                        Temukan baris data yang ganda di file CSV, Excel, atau Google Sheets.
                    </h1>

                    <p class="text-[15.5px] leading-relaxed text-[var(--text-secondary)] max-w-xl">
                        Adoublee mencocokkan isi tabel Anda berdasarkan kolom pilihan, mengelompokkan baris yang sama, dan membuat ringkasan singkat agar lebih mudah dibersihkan.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <Link :href="user ? '/dashboard' : (canRegister ? '/register' : '/login')">
                            <Button variant="primary" size="lg">
                                {{ user ? 'Buka Ruang Kerja' : (canRegister ? 'Buat Akun Gratis' : 'Masuk ke Akun') }}
                            </Button>
                        </Link>

                        <a href="#cara-kerja">
                            <Button variant="secondary" size="lg">Lihat Cara Kerja</Button>
                        </a>
                    </div>
                </div>

                <!-- Ringkasan Cakupan (tanpa angka buatan) -->
                <aside class="lg:col-span-5 rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-6 space-y-4">
                    <h2 class="text-[14px] font-semibold text-[var(--text-primary)]">Yang dicek Adoublee</h2>
                    <ul class="space-y-3 text-[13.5px] leading-relaxed text-[var(--text-secondary)]">
                        <li class="flex items-start gap-2.5">
                            <Check class="w-4 h-4 text-[var(--brand-accent)] shrink-0 mt-1" aria-hidden="true" />
                            <span>File CSV, Excel (.xlsx), dan tautan Google Sheets publik.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <Check class="w-4 h-4 text-[var(--brand-accent)] shrink-0 mt-1" aria-hidden="true" />
                            <span>Pencocokan satu atau banyak kolom, dengan pilihan abaikan huruf besar/kecil dan spasi di tepi.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <Check class="w-4 h-4 text-[var(--brand-accent)] shrink-0 mt-1" aria-hidden="true" />
                            <span>Ringkasan otomatis oleh AI dari maksimal 20 baris contoh, hanya setelah Anda menyetujuinya.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <Check class="w-4 h-4 text-[var(--brand-accent)] shrink-0 mt-1" aria-hidden="true" />
                            <span>Unduhan CSV dan tautan berbagi sementara yang dapat Anda cabut kapan saja.</span>
                        </li>
                    </ul>
                </aside>
            </section>

            <!-- Cara Kerja: Asymmetric Split -->
            <section id="cara-kerja" class="border-t border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 py-16 sm:py-20 grid lg:grid-cols-12 gap-10">
                    <div class="lg:col-span-4 space-y-3">
                        <h2 class="text-2xl font-semibold tracking-tight text-[var(--text-primary)]">Cara kerja</h2>
                        <p class="text-[14px] leading-relaxed text-[var(--text-secondary)]">
                            Pencarian data ganda dan pembuatan ringkasan AI berjalan secara terpisah. Jadi meski kuota AI harian sedang habis, daftar baris ganda tetap selesai dan bisa langsung Anda pakai.
                        </p>
                    </div>

                    <ol class="lg:col-span-8 divide-y divide-[var(--border-default)] border-y border-[var(--border-default)]">
                        <li v-for="step in steps" :key="step.num" class="py-5 flex items-start gap-5">
                            <span class="w-7 h-7 rounded-[var(--radius-sm)] bg-[var(--brand-accent-soft)] border border-[var(--brand-accent-border)] text-[var(--link-fg)] text-[13px] font-semibold grid place-items-center shrink-0 tabular-nums mt-0.5">
                                {{ step.num }}
                            </span>
                            <div class="space-y-1">
                                <h3 class="text-[15px] font-semibold text-[var(--text-primary)]">{{ step.title }}</h3>
                                <p class="text-[13.5px] leading-relaxed text-[var(--text-secondary)]">{{ step.desc }}</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </section>

            <!-- Batas & Privasi: Tabel Spesifikasi Bersih -->
            <section id="batas-ketentuan" class="border-t border-[var(--border-default)]">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 py-16 sm:py-20 space-y-8">
                    <div class="max-w-2xl space-y-2">
                        <h2 class="text-2xl font-semibold tracking-tight text-[var(--text-primary)]">Batas penggunaan &amp; privasi</h2>
                        <p class="text-[14px] leading-relaxed text-[var(--text-secondary)]">
                            Semua batasan ditulis terbuka agar Anda tahu persis file apa yang bisa diproses dan bagaimana data contoh ditangani.
                        </p>
                    </div>

                    <dl class="divide-y divide-[var(--border-default)] border-y border-[var(--border-default)]">
                        <div
                            v-for="item in specs"
                            :key="item.label"
                            class="py-4 grid sm:grid-cols-12 gap-2 sm:gap-6 items-baseline"
                        >
                            <dt class="sm:col-span-4 text-[13.5px] font-semibold text-[var(--text-primary)]">
                                {{ item.label }}
                            </dt>
                            <dd class="sm:col-span-8 text-[13.5px] leading-relaxed text-[var(--text-secondary)]">
                                {{ item.value }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </section>

            <!-- Banner Ajakan Bawah (Deep Forest + Honey Amber kontras 7.02:1) -->
            <section class="mx-auto max-w-6xl px-4 sm:px-6 pb-16 sm:pb-20">
                <div class="rounded-[var(--radius-xl)] bg-[#14532d] dark:bg-[#0f3d22] text-white p-8 sm:p-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                    <div class="space-y-2 max-w-xl">
                        <h2 class="text-xl sm:text-2xl font-semibold tracking-tight">Siap merapikan tabel data Anda?</h2>
                        <p class="text-[14px] text-emerald-100">
                            Masuk ke Adoublee atau buat akun baru untuk mulai memeriksa file pertama Anda.
                        </p>
                    </div>
                    <Link :href="user ? '/dashboard' : (canRegister ? '/register' : '/login')" class="shrink-0">
                        <button
                            type="button"
                            class="inline-flex items-center justify-center rounded-[var(--radius-sm)] bg-[#f38f02] hover:bg-[#d97706] px-5 min-h-[44px] text-[14px] font-semibold text-[#1b1d21] transition"
                        >
                            {{ user ? 'Buka Beranda' : (canRegister ? 'Buat Akun Gratis' : 'Masuk Sekarang') }}
                        </button>
                    </Link>
                </div>
            </section>
        </main>

        <footer class="border-t border-[var(--border-default)]">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 py-5 flex flex-wrap items-center justify-between gap-2 text-[12px] text-[var(--text-muted)]">
                <span>Adoublee &middot; Pencari Data Ganda</span>
                <a href="/api/v1" target="_blank" rel="noopener noreferrer" class="hover:text-[var(--text-primary)] hover:underline">Status API</a>
            </div>
        </footer>
    </div>
</template>
