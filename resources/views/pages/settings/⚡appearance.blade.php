<?php

use Livewire\Component;
use Livewire\Attributes\Title;

new #[Title('Appearance settings')] class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Appearance settings') }}</flux:heading>

    <x-pages::settings.layout heading="Tampilan Workspace" subheading="Pilih mode tema yang paling nyaman. Pengaturan disinkronkan otomatis ke seluruh halaman Adoublee.">
        <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
            <div class="px-5 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Mode Tema</h2>
                <p class="text-[11.5px] text-[var(--text-muted)]">Beralih antara tampilan terang, gelap, atau mengikuti preferensi sistem operasi Anda.</p>
            </div>

            <div
                class="p-5 grid grid-cols-1 sm:grid-cols-3 gap-3.5"
                x-data="{
                    active: (localStorage.getItem('adoublee_theme') || 'light'),
                    select(mode) {
                        this.active = mode;
                        try {
                            localStorage.setItem('adoublee_theme', mode);
                            localStorage.setItem('flux.appearance', mode);
                        } catch (e) {}
                        if (window.$flux && typeof window.$flux.appearance !== 'undefined') {
                            window.$flux.appearance = mode;
                        }
                        if (typeof setTheme === 'function') {
                            setTheme(mode);
                        } else {
                            const isDark = mode === 'dark' || (mode === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
                            document.documentElement.classList.toggle('dark', isDark);
                        }
                        window.dispatchEvent(new CustomEvent('adoublee-theme-changed', { detail: mode }));
                    }
                }"
            >
                <!-- Light Card -->
                <button
                    type="button"
                    class="text-left rounded-[var(--radius-md)] border p-3 space-y-3 transition cursor-pointer"
                    :class="active === 'light' ? 'border-[var(--brand-accent)] ring-2 ring-[var(--brand-accent)]/25 bg-[var(--brand-accent-soft)]/30' : 'border-[var(--border-default)] bg-[var(--bg-canvas)] hover:border-[var(--border-strong)]'"
                    @click="select('light')"
                >
                    <div class="h-20 rounded-[var(--radius-sm)] border border-neutral-200 bg-white overflow-hidden flex">
                        <div class="w-1/4 bg-neutral-100 border-r border-neutral-200 p-1.5 space-y-1">
                            <div class="h-1.5 w-full rounded bg-[#14532d]"></div>
                            <div class="h-1 w-3/4 rounded bg-neutral-300"></div>
                            <div class="h-1 w-2/3 rounded bg-neutral-300"></div>
                        </div>
                        <div class="flex-1 p-2 space-y-1.5">
                            <div class="h-2 w-1/2 rounded bg-neutral-200"></div>
                            <div class="flex gap-1">
                                <div class="h-6 flex-1 rounded bg-neutral-100 border border-neutral-200"></div>
                                <div class="h-6 flex-1 rounded bg-amber-50 border border-amber-200"></div>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-[13px] font-semibold text-[var(--text-primary)]">Terang</div>
                            <div class="text-[11px] text-[var(--text-muted)]">Pure Neutral bersih</div>
                        </div>
                        <span
                            class="w-4 h-4 rounded-full border-2 grid place-items-center"
                            :class="active === 'light' ? 'border-[var(--brand-accent)]' : 'border-[var(--border-strong)]'"
                        >
                            <span x-show="active === 'light'" class="w-2 h-2 rounded-full bg-[var(--brand-accent)]"></span>
                        </span>
                    </div>
                </button>

                <!-- Dark Card -->
                <button
                    type="button"
                    class="text-left rounded-[var(--radius-md)] border p-3 space-y-3 transition cursor-pointer"
                    :class="active === 'dark' ? 'border-[var(--brand-accent)] ring-2 ring-[var(--brand-accent)]/25 bg-[var(--brand-accent-soft)]/30' : 'border-[var(--border-default)] bg-[var(--bg-canvas)] hover:border-[var(--border-strong)]'"
                    @click="select('dark')"
                >
                    <div class="h-20 rounded-[var(--radius-sm)] border border-neutral-700 bg-[#0d0e10] overflow-hidden flex">
                        <div class="w-1/4 bg-[#111316] border-r border-neutral-800 p-1.5 space-y-1">
                            <div class="h-1.5 w-full rounded bg-[#166534]"></div>
                            <div class="h-1 w-3/4 rounded bg-neutral-700"></div>
                            <div class="h-1 w-2/3 rounded bg-neutral-700"></div>
                        </div>
                        <div class="flex-1 p-2 space-y-1.5">
                            <div class="h-2 w-1/2 rounded bg-neutral-700"></div>
                            <div class="flex gap-1">
                                <div class="h-6 flex-1 rounded bg-[#16191d] border border-neutral-700"></div>
                                <div class="h-6 flex-1 rounded bg-amber-950/60 border border-amber-700/50"></div>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-[13px] font-semibold text-[var(--text-primary)]">Gelap</div>
                            <div class="text-[11px] text-[var(--text-muted)]">Nyaman di minim cahaya</div>
                        </div>
                        <span
                            class="w-4 h-4 rounded-full border-2 grid place-items-center"
                            :class="active === 'dark' ? 'border-[var(--brand-accent)]' : 'border-[var(--border-strong)]'"
                        >
                            <span x-show="active === 'dark'" class="w-2 h-2 rounded-full bg-[var(--brand-accent)]"></span>
                        </span>
                    </div>
                </button>

                <!-- System Card -->
                <button
                    type="button"
                    class="text-left rounded-[var(--radius-md)] border p-3 space-y-3 transition cursor-pointer"
                    :class="active === 'system' ? 'border-[var(--brand-accent)] ring-2 ring-[var(--brand-accent)]/25 bg-[var(--brand-accent-soft)]/30' : 'border-[var(--border-default)] bg-[var(--bg-canvas)] hover:border-[var(--border-strong)]'"
                    @click="select('system')"
                >
                    <div class="h-20 rounded-[var(--radius-sm)] border border-[var(--border-default)] overflow-hidden grid grid-cols-2">
                        <div class="bg-white p-2 space-y-1.5 border-r border-neutral-300">
                            <div class="h-1.5 w-3/4 rounded bg-[#14532d]"></div>
                            <div class="h-6 rounded bg-neutral-100 border border-neutral-200"></div>
                        </div>
                        <div class="bg-[#0d0e10] p-2 space-y-1.5">
                            <div class="h-1.5 w-3/4 rounded bg-[#166534]"></div>
                            <div class="h-6 rounded bg-[#16191d] border border-neutral-700"></div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-[13px] font-semibold text-[var(--text-primary)]">Sistem</div>
                            <div class="text-[11px] text-[var(--text-muted)]">Otomatis sesuai OS</div>
                        </div>
                        <span
                            class="w-4 h-4 rounded-full border-2 grid place-items-center"
                            :class="active === 'system' ? 'border-[var(--brand-accent)]' : 'border-[var(--border-strong)]'"
                        >
                            <span x-show="active === 'system'" class="w-2 h-2 rounded-full bg-[var(--brand-accent)]"></span>
                        </span>
                    </div>
                </button>
            </div>
        </div>

        <!-- Ringkasan Design System Adoublee -->
        <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
            <div class="px-5 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Sistem Warna Adoublee (60-30-10)</h2>
                <p class="text-[11.5px] text-[var(--text-muted)]">Palet seimbang untuk keterbacaan tabel data panjang dan sorotan temuan AI.</p>
            </div>
            <div class="p-5 grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div class="rounded-[var(--radius-md)] border border-[var(--border-default)] p-3 flex items-center gap-3">
                    <span class="w-9 h-9 rounded-[var(--radius-sm)] bg-[var(--bg-subtle)] border border-[var(--border-strong)] shrink-0"></span>
                    <div class="min-w-0">
                        <div class="text-[12.5px] font-semibold text-[var(--text-primary)]">60% Pure Neutral</div>
                        <div class="text-[11px] text-[var(--text-muted)]">Permukaan &amp; keterbacaan</div>
                    </div>
                </div>
                <div class="rounded-[var(--radius-md)] border border-[var(--border-default)] p-3 flex items-center gap-3">
                    <span class="w-9 h-9 rounded-[var(--radius-sm)] bg-[#14532d] shrink-0"></span>
                    <div class="min-w-0">
                        <div class="text-[12.5px] font-semibold text-[var(--text-primary)]">30% Deep Forest</div>
                        <div class="text-[11px] text-[var(--text-muted)]">Identitas &amp; aksi utama</div>
                    </div>
                </div>
                <div class="rounded-[var(--radius-md)] border border-[var(--amber-border)] bg-[var(--amber-soft)]/50 p-3 flex items-center gap-3">
                    <span class="w-9 h-9 rounded-[var(--radius-sm)] bg-[#F38F02] shrink-0"></span>
                    <div class="min-w-0">
                        <div class="text-[12.5px] font-semibold text-[var(--text-primary)]">10% Honey Amber</div>
                        <div class="text-[11px] text-[var(--amber-fg)]">AI &amp; sorotan duplikat</div>
                    </div>
                </div>
            </div>
        </div>
    </x-pages::settings.layout>
</section>
