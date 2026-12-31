@php
    $user = auth()->user();
    $isAdmin = (bool) ($user?->isAdmin());
    $appName = config('app.name', 'Adoublee');

    $mainNav = [
        ['label' => 'Dashboard', 'href' => route('dashboard'), 'icon' => 'dashboard', 'group' => 'Menu Utama'],
        ['label' => 'Sources', 'href' => route('sources.index'), 'icon' => 'empty-folder', 'group' => 'Menu Utama'],
        ['label' => 'Configs', 'href' => route('configs.index'), 'icon' => 'settings', 'group' => 'Menu Utama'],
        ['label' => 'Analyses', 'href' => route('analyses.index'), 'icon' => 'scan', 'group' => 'Menu Utama'],
        ['label' => 'Reports', 'href' => route('reports.index'), 'icon' => 'report', 'group' => 'Menu Utama'],
        ['label' => 'Shares', 'href' => route('shares.index'), 'icon' => 'key', 'group' => 'Menu Utama'],
    ];
    $adminNav = [
        ['label' => 'Pengguna', 'href' => route('admin.users'), 'icon' => 'audit', 'group' => 'Administrasi'],
        ['label' => 'Resource Global', 'href' => route('admin.resources'), 'icon' => 'kanban', 'group' => 'Administrasi'],
        ['label' => 'Audit Logs', 'href' => route('admin.audit-logs'), 'icon' => 'lock', 'group' => 'Administrasi'],
    ];
    $settingsLabel = match (true) {
        request()->routeIs('security.edit') => 'Keamanan',
        request()->routeIs('appearance.edit') => 'Tampilan',
        default => 'Profil',
    };
    $isSettingsActive = request()->routeIs('profile.edit', 'security.edit', 'appearance.edit');

    $activeNotifCount = 0;
    if ($user) {
        $activeNotifCount = \App\Models\Analysis::query()
            ->where('user_id', $user->id)
            ->visible()
            ->where(function ($q) {
                $q->whereIn('status', ['queued', 'processing'])
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'done')->where('ai_status', 'pending');
                    })
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'done')
                            ->whereIn('ai_status', ['failed', 'quota_exceeded'])
                            ->where('updated_at', '>=', now()->subDay());
                    })
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'failed')->where('updated_at', '>=', now()->subDay());
                    });
            })
            ->count();
    }

    $commandItems = collect($mainNav)
        ->when($isAdmin, fn ($c) => $c->merge($adminNav))
        ->merge([
            ['label' => 'Pengaturan · Profil', 'href' => route('profile.edit'), 'icon' => 'settings', 'group' => 'Akun'],
            ['label' => 'Pengaturan · Keamanan', 'href' => route('security.edit'), 'icon' => 'lock', 'group' => 'Akun'],
            ['label' => 'Pengaturan · Tampilan', 'href' => route('appearance.edit'), 'icon' => 'dashboard', 'group' => 'Akun'],
            ['label' => 'Status API', 'href' => url('/api/v1'), 'icon' => 'key', 'group' => 'Utilitas'],
        ])
        ->values()
        ->all();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body
        class="min-h-screen bg-[var(--bg-canvas)] text-[var(--text-primary)] font-sans antialiased"
        x-data="{
            mobileOpen: false,
            commandOpen: false,
            commandQuery: '',
            isCollapsed: (function () {
                try { return localStorage.getItem('adoublee_sidebar_collapsed') === '1'; } catch (e) { return false; }
            })(),
            theme: (function () {
                try { return localStorage.getItem('adoublee_theme') || 'light'; } catch (e) { return 'light'; }
            })(),
            commands: @js($commandItems),
            get filteredCommands() {
                const q = this.commandQuery.trim().toLowerCase();
                if (!q) return this.commands;
                return this.commands.filter((item) =>
                    item.label.toLowerCase().includes(q) || item.group.toLowerCase().includes(q)
                );
            },
            toggleSidebar() {
                this.isCollapsed = !this.isCollapsed;
                try { localStorage.setItem('adoublee_sidebar_collapsed', this.isCollapsed ? '1' : '0'); } catch (e) {}
            },
            openCommand() {
                this.commandQuery = '';
                this.commandOpen = true;
                this.$nextTick(() => this.$refs.cmdInput?.focus());
            },
            closeCommand() {
                this.commandOpen = false;
                this.commandQuery = '';
            },
            toggleTheme() {
                this.setTheme(this.theme === 'dark' ? 'light' : 'dark');
            },
            setTheme(mode) {
                this.theme = mode;
                try {
                    localStorage.setItem('adoublee_theme', mode);
                    localStorage.setItem('flux.appearance', mode);
                } catch (e) {}
                if (window.$flux && typeof window.$flux.appearance !== 'undefined') {
                    window.$flux.appearance = mode;
                }
                const isDark = mode === 'dark' || (mode === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', isDark);
            },
            onKeydown(e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
                    e.preventDefault();
                    this.toggleSidebar();
                    return;
                }
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    if (this.commandOpen) this.closeCommand();
                    else this.openCommand();
                    return;
                }
                if (e.key === 'Escape') {
                    if (this.commandOpen) this.closeCommand();
                    if (this.mobileOpen) this.mobileOpen = false;
                }
            }
        }"
        @keydown.window="onKeydown($event)"
        @adoublee-theme-changed.window="theme = $event.detail"
    >
        <div class="min-h-screen flex bg-[var(--bg-canvas)] text-[var(--text-primary)]">
            <!-- Sidebar Desktop (> 700px), identik dengan AppLayout.vue -->
            <aside
                class="hidden min-[701px]:flex sticky top-0 h-screen shrink-0 flex-col overflow-hidden border-r border-[var(--border-default)] bg-[var(--bg-sidebar)] select-none transition-[width] duration-200 no-print"
                :class="isCollapsed ? 'w-[60px]' : 'w-[236px]'"
            >
                <!-- Zona Atas -->
                <div class="shrink-0 p-2.5 space-y-2 border-b border-[var(--border-subtle)]">
                    <div class="flex items-center gap-2" :class="isCollapsed ? 'justify-center' : 'justify-between px-1'">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 min-w-0" title="{{ $appName }}">
                            <img
                                src="/favicon.svg"
                                alt="{{ $appName }}"
                                width="24"
                                height="24"
                                class="w-6 h-6 rounded object-contain shrink-0"
                            />
                            <div x-show="!isCollapsed" class="min-w-0 leading-tight">
                                <div class="truncate text-[13px] font-semibold text-[var(--text-primary)]">
                                    {{ $appName }}
                                </div>
                                <div class="truncate text-[10.5px] text-[var(--text-muted)]">
                                    Pencari Data Ganda
                                </div>
                            </div>
                        </a>

                        <button
                            x-show="!isCollapsed"
                            type="button"
                            title="Lipat sidebar (Ctrl+B)"
                            aria-label="Lipat sidebar"
                            class="w-7 h-7 rounded-[var(--radius-sm)] grid place-items-center text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition shrink-0"
                            @click="toggleSidebar()"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="2" />
                                <path d="M9 3v18M16 15l-3-3 3-3" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </div>

                    <!-- Command Trigger Expanded -->
                    <button
                        x-show="!isCollapsed"
                        type="button"
                        aria-label="Cari menu atau aksi"
                        class="w-full h-[var(--control-sm)] px-2 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] text-[12px] text-[var(--text-muted)] flex items-center justify-between gap-2 hover:border-[var(--border-strong)] hover:text-[var(--text-secondary)] transition"
                        @click="openCommand()"
                    >
                        <span class="inline-flex items-center gap-1.5 min-w-0">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="8" />
                                <path d="M21 21l-4.35-4.35" stroke-linecap="round" />
                            </svg>
                            <span class="truncate">Cari menu / aksi...</span>
                        </span>
                        <span class="inline-flex items-center gap-0.5 shrink-0">
                            <kbd class="kbd-chip">Ctrl</kbd>
                            <kbd class="kbd-chip">K</kbd>
                        </span>
                    </button>

                    <!-- Compact Controls Collapsed -->
                    <div x-show="isCollapsed" x-cloak class="flex flex-col items-center gap-1.5">
                        <button
                            type="button"
                            title="Perluas sidebar (Ctrl+B)"
                            aria-label="Perluas sidebar"
                            class="w-9 h-8 rounded-[var(--radius-sm)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                            @click="toggleSidebar()"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="2" />
                                <path d="M9 3v18M14 9l3 3-3 3" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            title="Cari menu atau aksi (Ctrl+K)"
                            aria-label="Cari cepat"
                            class="w-9 h-8 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] grid place-items-center text-[var(--text-muted)] hover:border-[var(--border-strong)] hover:text-[var(--text-primary)] transition"
                            @click="openCommand()"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="8" />
                                <path d="M21 21l-4.35-4.35" stroke-linecap="round" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Zona Tengah -->
                <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-2.5 space-y-3.5">
                    <div>
                        <div x-show="!isCollapsed" class="flex items-center gap-1 px-2 py-1 text-[11px] font-medium text-[var(--text-muted)]">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                            </svg>
                            <span>Menu Utama</span>
                        </div>
                        <nav class="flex flex-col gap-0.5">
                            @foreach ($mainNav as $item)
                                <a
                                    href="{{ $item['href'] }}"
                                    title="{{ $item['label'] }}"
                                    aria-label="{{ $item['label'] }}"
                                    class="flex items-center rounded-md text-[13px] font-medium text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                                    :class="isCollapsed ? 'w-9 h-9 mx-auto justify-center' : 'gap-2 px-2 py-1.5'"
                                >
                                    <x-sticker-icon :name="$item['icon']" size="17" />
                                    <span x-show="!isCollapsed" class="truncate">{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </nav>
                    </div>

                    @if ($isAdmin)
                        <div>
                            <div x-show="!isCollapsed" class="flex items-center gap-1 px-2 py-1 text-[11px] font-medium text-[var(--text-muted)]">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                                </svg>
                                <span>Administrasi</span>
                            </div>
                            <div x-show="isCollapsed" x-cloak class="mx-2 my-1 border-t border-[var(--border-subtle)]"></div>
                            <nav class="flex flex-col gap-0.5">
                                @foreach ($adminNav as $item)
                                    <a
                                        href="{{ $item['href'] }}"
                                        title="{{ $item['label'] }}"
                                        aria-label="{{ $item['label'] }}"
                                        class="flex items-center rounded-md text-[13px] font-medium text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                                        :class="isCollapsed ? 'w-9 h-9 mx-auto justify-center' : 'gap-2 px-2 py-1.5'"
                                    >
                                        <x-sticker-icon :name="$item['icon']" size="17" />
                                        <span x-show="!isCollapsed" class="truncate">{{ $item['label'] }}</span>
                                    </a>
                                @endforeach
                            </nav>
                        </div>
                    @endif
                </div>

                <!-- Zona Bawah (Tetap): Kartu Profil + Keluar (identik dengan AppLayout.vue) -->
                @if ($user)
                    <div class="shrink-0 p-2.5 border-t border-[var(--border-default)] space-y-2">
                        <div x-show="!isCollapsed" class="flex items-center justify-between gap-1.5">
                            <a
                                href="{{ route('profile.edit') }}"
                                wire:navigate
                                title="Profil & Pengaturan Akun"
                                class="flex-1 min-w-0 flex items-center gap-2 rounded-md px-1.5 py-1 transition {{ $isSettingsActive ? 'bg-[var(--bg-active)]' : 'hover:bg-[var(--bg-hover)]' }}"
                            >
                                <span class="relative inline-flex w-7 h-7 rounded-full bg-[var(--brand-accent-soft)] border border-[var(--brand-accent-border)] text-[var(--link-fg)] font-semibold text-[11px] items-center justify-center shrink-0">
                                    {{ $user->initials() }}
                                    <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-[var(--bg-sidebar)]" aria-hidden="true"></span>
                                </span>
                                <div class="min-w-0">
                                    <div class="truncate text-[12.5px] font-semibold leading-tight text-[var(--text-primary)]">
                                        {{ $user->name }}
                                    </div>
                                    <div class="text-[11px] text-[var(--text-muted)] truncate">
                                        {{ $isAdmin ? 'Administrator' : 'Pengguna' }}
                                    </div>
                                </div>
                            </a>

                            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                                @csrf
                                <button
                                    type="submit"
                                    title="Keluar dari akun"
                                    aria-label="Keluar"
                                    data-test="logout-button"
                                    class="h-7 w-7 rounded-[var(--radius-sm)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-rose-600 transition"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                </button>
                            </form>
                        </div>

                        <div x-show="isCollapsed" x-cloak class="flex flex-col items-center gap-1.5">
                            <a
                                href="{{ route('profile.edit') }}"
                                wire:navigate
                                title="Pengaturan Akun"
                                aria-label="Pengaturan Akun"
                                class="relative inline-flex w-7 h-7 rounded-full bg-[var(--brand-accent-soft)] border border-[var(--brand-accent-border)] text-[var(--link-fg)] font-semibold text-[11px] items-center justify-center {{ $isSettingsActive ? 'ring-2 ring-[var(--brand-accent)]/40' : '' }}"
                            >
                                {{ $user->initials() }}
                                <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-[var(--bg-sidebar)]" aria-hidden="true"></span>
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    title="Keluar"
                                    aria-label="Keluar"
                                    class="h-7 w-7 rounded-[var(--radius-sm)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-rose-600 transition"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>
                @endif
            </aside>

            <!-- Drawer Navigasi Mobile (<= 700px) -->
            <div
                x-show="mobileOpen"
                x-cloak
                x-transition.opacity
                class="fixed inset-0 z-40 bg-black/45 backdrop-blur-sm min-[701px]:hidden no-print"
                @click="mobileOpen = false"
            ></div>

            <aside
                x-show="mobileOpen"
                x-cloak
                x-transition:enter="transition transform duration-200 ease-out"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition transform duration-150 ease-in"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                class="fixed inset-y-0 left-0 z-50 w-[280px] flex flex-col border-r border-[var(--border-default)] bg-[var(--bg-sidebar)] shadow-attio-modal min-[701px]:hidden no-print"
            >
                <div class="flex items-center justify-between px-4 py-3 border-b border-[var(--border-default)]">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold text-[14px]">
                        <img src="/favicon.svg" alt="{{ $appName }}" width="24" height="24" class="w-6 h-6 rounded object-contain" />
                        <span>{{ $appName }}</span>
                    </a>
                    <button
                        type="button"
                        aria-label="Tutup menu"
                        class="w-8 h-8 rounded-[var(--radius-sm)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]"
                        @click="mobileOpen = false"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-3 space-y-4">
                    <div>
                        <div class="px-3 pb-1 text-[11px] font-medium text-[var(--text-muted)]">Menu Utama</div>
                        <nav class="flex flex-col gap-0.5">
                            @foreach ($mainNav as $item)
                                <a href="{{ $item['href'] }}" class="flex items-center gap-2.5 rounded-md px-3 min-h-[44px] text-[14px] font-medium text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]">
                                    <x-sticker-icon :name="$item['icon']" size="18" />
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </nav>
                    </div>
                    @if ($isAdmin)
                        <div>
                            <div class="px-3 pb-1 text-[11px] font-medium text-[var(--text-muted)]">Administrasi</div>
                            <nav class="flex flex-col gap-0.5">
                                @foreach ($adminNav as $item)
                                    <a href="{{ $item['href'] }}" class="flex items-center gap-2.5 rounded-md px-3 min-h-[44px] text-[14px] font-medium text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]">
                                        <x-sticker-icon :name="$item['icon']" size="18" />
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                @endforeach
                            </nav>
                        </div>
                    @endif
                </div>

                <div class="p-3 border-t border-[var(--border-default)] space-y-2">
                    <a
                        href="{{ route('profile.edit') }}"
                        wire:navigate
                        class="w-full h-9 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] flex items-center justify-center text-[13px] font-medium text-[var(--text-primary)] hover:bg-[var(--bg-hover)] transition"
                    >
                        Pengaturan Akun
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full h-9 rounded-[var(--radius-sm)] text-[13px] font-medium text-rose-600 hover:bg-rose-500/10 transition">
                            Keluar
                        </button>
                    </form>
                </div>
            </aside>

            <!-- Area Konten Utama -->
            <div class="flex-1 flex flex-col min-w-0">
                <!-- Top Header Tipis (44px) identik dengan AppLayout.vue -->
                <header class="sticky top-0 z-20 h-[44px] flex items-center justify-between gap-2 px-4 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] no-print">
                    <div class="flex items-center gap-2 min-w-0">
                        <button
                            type="button"
                            aria-label="Buka menu navigasi"
                            class="min-[701px]:hidden w-8 h-8 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] grid place-items-center text-[var(--text-secondary)] shrink-0"
                            @click="mobileOpen = true"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <x-sticker-icon name="settings" size="16" />

                        <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-[12.5px] min-w-0">
                            <a href="{{ route('dashboard') }}" class="text-[var(--text-muted)] hover:text-[var(--text-primary)] truncate">Dashboard</a>
                            <span class="text-[var(--text-muted)]">/</span>
                            <span class="text-[var(--text-muted)] hidden sm:inline">Pengaturan</span>
                            <span class="text-[var(--text-muted)] hidden sm:inline">/</span>
                            <span class="font-semibold text-[var(--text-primary)] truncate">{{ $settingsLabel }}</span>
                        </nav>

                        @if ($isAdmin)
                            <span class="hidden sm:inline-flex items-center rounded-[var(--radius-sm)] border border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] px-1.5 py-0.5 text-[10.5px] font-semibold text-[var(--link-fg)] shrink-0">
                                Admin
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-1 shrink-0">
                        <button
                            type="button"
                            aria-label="Cari menu atau aksi"
                            class="min-[701px]:hidden h-8 w-8 rounded-[var(--radius-sm)] inline-flex items-center justify-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                            @click="openCommand()"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="8" />
                                <path d="M21 21l-4.35-4.35" stroke-linecap="round" />
                            </svg>
                        </button>

                        <a
                            href="{{ route('analyses.index') }}"
                            title="Aktivitas Analisis Terbaru"
                            aria-label="Aktivitas Analisis Terbaru"
                            class="relative h-8 w-8 rounded-[var(--radius-sm)] inline-flex items-center justify-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            @if ($activeNotifCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-[var(--amber-accent)] text-[#1b1d21] text-[10px] font-semibold font-sans tabular-nums inline-flex items-center justify-center leading-none">
                                    {{ $activeNotifCount > 99 ? '99+' : $activeNotifCount }}
                                </span>
                            @endif
                        </a>

                        <a
                            href="{{ url('/api/v1') }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            title="Status API"
                            aria-label="Status API"
                            class="h-8 w-8 rounded-[var(--radius-sm)] inline-flex items-center justify-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                            </svg>
                        </a>

                        <button
                            type="button"
                            aria-label="Ganti tema"
                            title="Ganti tema terang/gelap"
                            class="h-8 w-8 rounded-[var(--radius-sm)] inline-flex items-center justify-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                            @click="toggleTheme()"
                        >
                            <svg x-show="theme === 'dark'" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <svg x-show="theme !== 'dark'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                            </svg>
                        </button>
                    </div>
                </header>

                <main class="flex-1 min-w-0">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <!-- Quick-Jump Command Palette Modal (Ctrl+K) -->
        <div
            x-show="commandOpen"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-start justify-center pt-[12vh] px-4 bg-black/45 backdrop-blur-sm no-print"
            @mousedown.self="closeCommand()"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-label="Cari menu atau aksi"
                class="w-full max-w-lg rounded-[var(--radius-xl)] border border-[var(--border-default)] bg-[var(--bg-surface)] shadow-attio-modal overflow-hidden"
            >
                <div class="flex items-center gap-2.5 px-3.5 py-2.5 border-b border-[var(--border-default)]">
                    <svg class="w-4 h-4 text-[var(--text-muted)] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="8" />
                        <path d="M21 21l-4.35-4.35" stroke-linecap="round" />
                    </svg>
                    <input
                        x-ref="cmdInput"
                        x-model="commandQuery"
                        type="search"
                        placeholder="Lompat ke halaman Adoublee..."
                        aria-label="Cari halaman"
                        class="w-full bg-transparent text-[13.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none"
                    />
                    <kbd class="kbd-chip shrink-0">Esc</kbd>
                </div>

                <div class="max-h-[300px] overflow-y-auto p-1.5 space-y-0.5">
                    <template x-for="item in filteredCommands" :key="item.href + item.label">
                        <a
                            :href="item.href"
                            class="flex items-center justify-between gap-2 px-3 py-2 rounded-[var(--radius-sm)] text-[13px] text-[var(--text-primary)] hover:bg-[var(--bg-hover)] transition"
                            @click="closeCommand()"
                        >
                            <span x-text="item.label" class="font-medium truncate"></span>
                            <span x-text="item.group" class="text-[11px] text-[var(--text-muted)] shrink-0"></span>
                        </a>
                    </template>
                    <div x-show="filteredCommands.length === 0" class="px-3 py-6 text-center text-[12.5px] text-[var(--text-muted)]">
                        Menu tidak ditemukan.
                    </div>
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
