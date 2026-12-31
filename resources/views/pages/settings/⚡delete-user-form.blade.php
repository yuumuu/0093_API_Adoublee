<?php

use Livewire\Component;

new class extends Component {}; ?>

<section class="rounded-[var(--radius-lg)] border border-rose-500/35 bg-rose-500/[0.03] overflow-hidden">
    <div class="px-5 py-3 border-b border-rose-500/20 flex items-center justify-between gap-2">
        <div>
            <h2 class="text-[13.5px] font-semibold text-rose-700 dark:text-rose-400">Zona Berbahaya &middot; Hapus Akun</h2>
            <p class="text-[11.5px] text-[var(--text-secondary)]">Tindakan ini menghapus seluruh sumber data, konfigurasi, analisis, laporan, dan tautan berbagi Anda secara permanen.</p>
        </div>
    </div>

    <div class="p-5 flex flex-wrap items-center justify-between gap-4">
        <p class="text-[12px] text-[var(--text-secondary)] max-w-xl">
            Demi keamanan data, penghapusan akun akan <strong>diblokir otomatis</strong> apabila masih ada pemeriksaan data yang sedang menunggu atau diproses.
        </p>

        <flux:modal.trigger name="confirm-user-deletion">
            <flux:button variant="danger" data-test="delete-user-button">
                Hapus Akun
            </flux:button>
        </flux:modal.trigger>
    </div>

    <livewire:pages::settings.delete-user-modal />
</section>
