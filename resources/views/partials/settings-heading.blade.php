@php
    $user = auth()->user();
    $tabs = [
        ['label' => 'Profil', 'href' => route('profile.edit'), 'active' => request()->routeIs('profile.edit')],
        ['label' => 'Keamanan', 'href' => route('security.edit'), 'active' => request()->routeIs('security.edit')],
        ['label' => 'Tampilan', 'href' => route('appearance.edit'), 'active' => request()->routeIs('appearance.edit')],
    ];
@endphp

<div class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] px-4 md:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
    <nav aria-label="Pengaturan" class="inline-flex items-center gap-1 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5">
        @foreach ($tabs as $tab)
            <a
                href="{{ $tab['href'] }}"
                wire:navigate
                class="px-3 py-1 rounded-[var(--radius-sm)] text-[12.5px] font-medium transition {{ $tab['active'] ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-attio-xs border border-[var(--border-default)]' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)] border border-transparent' }}"
            >
                {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>

    @if ($user)
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-[var(--text-secondary)]">
                {{ $user->isAdmin() ? 'Admin' : 'User' }}
            </span>
            @if ($user->hasVerifiedEmail())
                <span class="inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] border border-emerald-500/30 bg-emerald-500/10 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:text-emerald-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Email Terverifikasi
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] border border-[var(--amber-border)] bg-[var(--amber-soft)] px-2 py-0.5 text-[11px] font-medium text-[var(--amber-fg)]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[var(--amber-accent)]"></span>
                    Belum Terverifikasi
                </span>
            @endif
        </div>
    @endif
</div>
