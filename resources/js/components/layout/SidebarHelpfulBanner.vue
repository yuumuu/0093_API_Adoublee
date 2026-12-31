<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { FileText, Keyboard, RefreshCw, ShieldCheck, Table2, X } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

const emit = defineEmits<{
    (e: 'open-command'): void;
}>();

const DISMISS_KEY = 'adoublee_sidebar_banner_dismissed';

interface BannerItem {
    id: string;
    badge: string;
    text: string;
    icon: 'ai' | 'sheets' | 'command' | 'shortcut' | 'share';
    actionLabel?: string;
    href?: string;
    actionType?: 'command';
}

const items: BannerItem[] = [
    {
        id: 'gemini-ai',
        badge: 'Kuota AI (WIB)',
        text: 'Kuota 10 ringkasan AI per hari (reset WIB). Maksimal 20 baris contoh dikirim hanya setelah izin Anda.',
        icon: 'ai',
        actionLabel: 'Jalankan Analisis',
        href: '/analyses',
    },
    {
        id: 'upload-limits',
        badge: 'Batas Sumber Data',
        text: 'Batas file: maks. 5 MB, 5.000 baris, 30 kolom, dan isi file Excel maks. 100 MB setelah dibuka.',
        icon: 'sheets',
        actionLabel: 'Tambah Sumber',
        href: '/sources',
    },
    {
        id: 'tip-command',
        badge: 'Tips Cepat',
        text: 'Tekan Ctrl+K untuk lompat ke Sources, Configs, Reports, atau ganti tema dengan cepat.',
        icon: 'command',
        actionLabel: 'Coba Sekarang',
        actionType: 'command',
    },
    {
        id: 'tip-sidebar',
        badge: 'Pintasan',
        text: 'Tekan Ctrl+B untuk melipat sidebar saat membaca tabel laporan duplikasi yang lebar.',
        icon: 'shortcut',
    },
    {
        id: 'share-security',
        badge: 'Share Aman',
        text: 'Token tautan berbagi hanya tampil sekali saat dibuat dan bisa dicabut kapan saja.',
        icon: 'share',
        actionLabel: 'Kelola Shares',
        href: '/shares',
    },
];

const dismissed = ref(false);
const activeIndex = ref(0);

const currentBanner = computed<BannerItem>(() => items[activeIndex.value % items.length]);

function shuffleBanner() {
    if (items.length <= 1) return;
    let next = activeIndex.value;
    while (next === activeIndex.value) {
        next = Math.floor(Math.random() * items.length);
    }
    activeIndex.value = next;
}

function dismissBanner() {
    dismissed.value = true;
    try {
        window.sessionStorage.setItem(DISMISS_KEY, '1');
    } catch {
        // Abaikan jika sessionStorage dibatasi.
    }
}

function iconFor(type: BannerItem['icon']) {
    if (type === 'ai') return FileText;
    if (type === 'sheets') return Table2;
    if (type === 'shortcut') return Keyboard;
    if (type === 'share') return ShieldCheck;
    return FileText;
}

onMounted(() => {
    try {
        if (window.sessionStorage.getItem(DISMISS_KEY) === '1') {
            dismissed.value = true;
            return;
        }
    } catch {
        // Abaikan error storage.
    }
    activeIndex.value = Math.floor(Math.random() * items.length);
});
</script>

<template>
    <div
        v-if="!dismissed"
        class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-2.5 text-[11.5px] space-y-1.5"
    >
        <div class="flex items-center justify-between gap-1.5">
            <span class="inline-flex items-center gap-1.5 font-semibold text-[var(--text-primary)]">
                <component
                    :is="iconFor(currentBanner.icon)"
                    class="w-3.5 h-3.5 text-[var(--amber-accent)] shrink-0"
                    aria-hidden="true"
                />
                <span>{{ currentBanner.badge }}</span>
            </span>

            <div class="inline-flex items-center gap-0.5 shrink-0">
                <button
                    type="button"
                    aria-label="Ganti info banner"
                    title="Tampilkan info lain"
                    class="p-1 rounded-[var(--radius-xs)] text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                    @click="shuffleBanner"
                >
                    <RefreshCw class="w-3 h-3" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    aria-label="Tutup banner"
                    title="Tutup sementara"
                    class="p-1 rounded-[var(--radius-xs)] text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                    @click="dismissBanner"
                >
                    <X class="w-3 h-3" aria-hidden="true" />
                </button>
            </div>
        </div>

        <p class="text-[11px] leading-relaxed text-[var(--text-secondary)]">
            {{ currentBanner.text }}
        </p>

        <Link
            v-if="currentBanner.href && currentBanner.actionLabel"
            :href="currentBanner.href"
            class="inline-flex items-center text-[11px] font-semibold text-[var(--link-fg)] hover:underline"
        >
            {{ currentBanner.actionLabel }}
        </Link>
        <button
            v-else-if="currentBanner.actionType === 'command' && currentBanner.actionLabel"
            type="button"
            class="inline-flex items-center text-[11px] font-semibold text-[var(--link-fg)] hover:underline"
            @click="emit('open-command')"
        >
            {{ currentBanner.actionLabel }}
        </button>
    </div>
</template>
