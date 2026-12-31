<script setup lang="ts">
import { ICON_REGISTRY } from '@/components/iconRegistry';
import SettingsShell from '@/components/settings/SettingsShell.vue';
import { useIconPack, type IconPack } from '@/composables/useIconPack';
import { useTheme, type AppearanceMode } from '@/composables/useTheme';
import { Head } from '@inertiajs/vue3';

defineProps<{
    pageHeading?: string;
    paletteLabel?: string;
}>();

const { appearance, setAppearance } = useTheme();
const { iconPack, setIconPack, options: iconPackOptions } = useIconPack();

const themeModes: Array<{ key: AppearanceMode; label: string; desc: string }> = [
    { key: 'light', label: 'Terang', desc: 'Tampilan bersih untuk ruangan terang' },
    { key: 'dark', label: 'Gelap', desc: 'Nyaman untuk ruangan minim cahaya' },
    { key: 'system', label: 'Sistem', desc: 'Otomatis mengikuti perangkat Anda' },
];

function choosePack(pack: IconPack) {
    setIconPack(pack);
}
</script>

<template>
    <Head title="Tampilan" />

    <SettingsShell
        active-tab="appearance"
        :heading="pageHeading || 'Tampilan Ruang Kerja'"
        subheading="Pilih mode tema dan paket ikon yang paling nyaman digunakan di seluruh halaman Adoublee."
    >
        <!-- Mode Tema -->
        <section class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
            <div class="px-5 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Mode Tema</h2>
                <p class="text-[11.5px] text-[var(--text-muted)]">Perubahan langsung aktif di seluruh halaman ruang kerja.</p>
            </div>

            <div class="p-5 grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <button
                    v-for="mode in themeModes"
                    :key="mode.key"
                    type="button"
                    class="text-left rounded-[var(--radius-md)] border p-3 space-y-3 transition"
                    :class="appearance === mode.key
                        ? 'border-[var(--brand-accent)] ring-2 ring-[var(--brand-accent)]/25 bg-[var(--brand-accent-soft)]/30'
                        : 'border-[var(--border-default)] bg-[var(--bg-canvas)] hover:border-[var(--border-strong)]'"
                    @click="setAppearance(mode.key)"
                >
                    <!-- Mini Preview -->
                    <div
                        v-if="mode.key === 'light'"
                        class="h-20 rounded-[var(--radius-sm)] border border-neutral-200 bg-white overflow-hidden flex"
                    >
                        <div class="w-1/4 bg-neutral-100 border-r border-neutral-200 p-1.5 space-y-1">
                            <div class="h-1.5 w-full rounded bg-[#14532d]" />
                            <div class="h-1 w-3/4 rounded bg-neutral-300" />
                            <div class="h-1 w-2/3 rounded bg-neutral-300" />
                        </div>
                        <div class="flex-1 p-2 space-y-1.5">
                            <div class="h-2 w-1/2 rounded bg-neutral-200" />
                            <div class="flex gap-1">
                                <div class="h-6 flex-1 rounded bg-neutral-100 border border-neutral-200" />
                                <div class="h-6 flex-1 rounded bg-amber-50 border border-amber-200" />
                            </div>
                        </div>
                    </div>

                    <div
                        v-else-if="mode.key === 'dark'"
                        class="h-20 rounded-[var(--radius-sm)] border border-neutral-700 bg-[#0d0e10] overflow-hidden flex"
                    >
                        <div class="w-1/4 bg-[#111316] border-r border-neutral-800 p-1.5 space-y-1">
                            <div class="h-1.5 w-full rounded bg-[#166534]" />
                            <div class="h-1 w-3/4 rounded bg-neutral-700" />
                            <div class="h-1 w-2/3 rounded bg-neutral-700" />
                        </div>
                        <div class="flex-1 p-2 space-y-1.5">
                            <div class="h-2 w-1/2 rounded bg-neutral-700" />
                            <div class="flex gap-1">
                                <div class="h-6 flex-1 rounded bg-[#16191d] border border-neutral-700" />
                                <div class="h-6 flex-1 rounded bg-amber-950/60 border border-amber-700/50" />
                            </div>
                        </div>
                    </div>

                    <div
                        v-else
                        class="h-20 rounded-[var(--radius-sm)] border border-[var(--border-default)] overflow-hidden grid grid-cols-2"
                    >
                        <div class="bg-white p-2 space-y-1.5 border-r border-neutral-300">
                            <div class="h-1.5 w-3/4 rounded bg-[#14532d]" />
                            <div class="h-6 rounded bg-neutral-100 border border-neutral-200" />
                        </div>
                        <div class="bg-[#0d0e10] p-2 space-y-1.5">
                            <div class="h-1.5 w-3/4 rounded bg-[#166534]" />
                            <div class="h-6 rounded bg-[#16191d] border border-neutral-700" />
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[13px] font-semibold text-[var(--text-primary)]">{{ mode.label }}</div>
                            <div class="text-[11px] text-[var(--text-muted)]">{{ mode.desc }}</div>
                        </div>
                        <span
                            class="w-4 h-4 rounded-full border-2 grid place-items-center shrink-0"
                            :class="appearance === mode.key ? 'border-[var(--brand-accent)]' : 'border-[var(--border-strong)]'"
                        >
                            <span v-if="appearance === mode.key" class="w-2 h-2 rounded-full bg-[var(--brand-accent)]" />
                        </span>
                    </div>
                </button>
            </div>
        </section>

        <!-- Paket Ikon -->
        <section class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
            <div class="px-5 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Paket Ikon</h2>
                <p class="text-[11.5px] text-[var(--text-muted)]">Pilih gaya ikon menu samping dan kartu ringkasan.</p>
            </div>

            <div class="p-5 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <button
                    v-for="opt in iconPackOptions"
                    :key="opt.value"
                    type="button"
                    class="rounded-[var(--radius-md)] border p-3 text-left space-y-2 transition"
                    :class="iconPack === opt.value
                        ? 'border-[var(--brand-accent)] ring-2 ring-[var(--brand-accent)]/25 bg-[var(--brand-accent-soft)]/30'
                        : 'border-[var(--border-default)] bg-[var(--bg-canvas)] hover:border-[var(--border-strong)]'"
                    @click="choosePack(opt.value)"
                >
                    <div class="flex items-center gap-2">
                        <component :is="ICON_REGISTRY[opt.value].dashboard" class="w-[18px] h-[18px] shrink-0" aria-hidden="true" />
                        <component :is="ICON_REGISTRY[opt.value]['empty-folder']" class="w-[18px] h-[18px] shrink-0" aria-hidden="true" />
                        <component :is="ICON_REGISTRY[opt.value].scan" class="w-[18px] h-[18px] shrink-0" aria-hidden="true" />
                    </div>
                    <div class="text-[12px] font-semibold text-[var(--text-primary)] truncate">{{ opt.label }}</div>
                </button>
            </div>
        </section>

        <!-- Sistem Warna Adoublee -->
        <section class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
            <div class="px-5 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">{{ paletteLabel || 'Sistem Warna Adoublee (60-30-10)' }}</h2>
                <p class="text-[11.5px] text-[var(--text-muted)]">Palet seimbang untuk kenyamanan membaca tabel data dan sorotan temuan.</p>
            </div>

            <div class="p-5 grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div class="rounded-[var(--radius-md)] border border-[var(--border-default)] p-3 flex items-center gap-3">
                    <span class="w-9 h-9 rounded-[var(--radius-sm)] bg-[var(--bg-subtle)] border border-[var(--border-strong)] shrink-0" />
                    <div class="min-w-0">
                        <div class="text-[12.5px] font-semibold text-[var(--text-primary)]">60% Pure Neutral</div>
                        <div class="text-[11px] text-[var(--text-muted)]">Permukaan &amp; keterbacaan</div>
                    </div>
                </div>
                <div class="rounded-[var(--radius-md)] border border-[var(--border-default)] p-3 flex items-center gap-3">
                    <span class="w-9 h-9 rounded-[var(--radius-sm)] bg-[#14532d] shrink-0" />
                    <div class="min-w-0">
                        <div class="text-[12.5px] font-semibold text-[var(--text-primary)]">30% Deep Forest</div>
                        <div class="text-[11px] text-[var(--text-muted)]">Identitas &amp; aksi utama</div>
                    </div>
                </div>
                <div class="rounded-[var(--radius-md)] border border-[var(--amber-border)] bg-[var(--amber-soft)]/50 p-3 flex items-center gap-3">
                    <span class="w-9 h-9 rounded-[var(--radius-sm)] bg-[#f38f02] shrink-0" />
                    <div class="min-w-0">
                        <div class="text-[12.5px] font-semibold text-[var(--text-primary)]">10% Honey Amber</div>
                        <div class="text-[11px] text-[var(--amber-fg)]">AI &amp; sorotan data ganda</div>
                    </div>
                </div>
            </div>
        </section>
    </SettingsShell>
</template>
