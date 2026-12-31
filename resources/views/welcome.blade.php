<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        <div class="mx-auto flex min-h-screen max-w-5xl flex-col justify-between px-6 py-10">
            <header class="flex items-center justify-between">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">
                    <x-app-logo-icon class="size-8" />
                    <span>Adoublee</span>
                </a>

                @if (Route::has('login'))
                    <nav class="flex items-center gap-3">
                        @auth
                            <flux:button :href="route('dashboard')" variant="primary" size="sm" wire:navigate>
                                Dashboard
                            </flux:button>
                        @else
                            <flux:button :href="route('login')" variant="ghost" size="sm" wire:navigate>
                                Masuk
                            </flux:button>
                            @if (Route::has('register'))
                                <flux:button :href="route('register')" variant="primary" size="sm" wire:navigate>
                                    Daftar
                                </flux:button>
                            @endif
                        @endauth
                    </nav>
                @endif
            </header>

            <main class="my-16 max-w-2xl">
                <h1 class="text-3xl font-semibold tracking-tight text-zinc-900 sm:text-4xl dark:text-zinc-100">
                    Deteksi duplikat data tabular dengan cepat, terstruktur, dan ringkasan AI.
                </h1>
                <p class="mt-4 text-base leading-relaxed text-zinc-600 dark:text-zinc-400">
                    Unggah berkas CSV atau XLSX, atau hubungkan Google Sheets publik. Tentukan kolom kunci dan normalisasi, jalankan analisis di latar belakang, lalu bagikan laporan baca-saja secara aman.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    @auth
                        <flux:button :href="route('dashboard')" variant="primary" wire:navigate>
                            Buka Workspace
                        </flux:button>
                    @else
                        <flux:button :href="route('login')" variant="primary" wire:navigate>
                            Mulai Sekarang
                        </flux:button>
                    @endauth
                    <flux:button href="{{ url('/api/v1') }}" variant="filled" target="_blank">
                        Status API v1
                    </flux:button>
                </div>

                <dl class="mt-14 grid gap-6 border-t border-zinc-200 pt-8 sm:grid-cols-3 dark:border-zinc-800">
                    <div>
                        <dt class="text-sm font-medium text-zinc-900 dark:text-zinc-100">CSV, XLSX &amp; Sheets</dt>
                        <dd class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Validasi ukuran, batas baris/kolom, dan proteksi SSRF untuk tautan eksternal.</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-zinc-900 dark:text-zinc-100">Ringkasan Gemini AI</dt>
                        <dd class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Hanya maksimal 20 baris sampel dikirim dengan persetujuan eksplisit.</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-zinc-900 dark:text-zinc-100">Ekspor &amp; Share Aman</dt>
                        <dd class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Unduh CSV hasil pengelompokan atau bagikan tautan bertoken sementara.</dd>
                    </div>
                </dl>
            </main>

            <footer class="border-t border-zinc-200 pt-6 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                Adoublee &middot; REST API v1 &amp; Livewire Workspace
            </footer>
        </div>
        @fluxScripts
    </body>
</html>
