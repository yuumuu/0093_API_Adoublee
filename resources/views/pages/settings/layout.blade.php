<div class="max-w-[920px] mx-auto px-4 md:px-6 py-6 space-y-5">
    <div class="space-y-1">
        <h1 class="text-[18px] font-semibold tracking-tight text-[var(--text-primary)]">{{ $heading ?? '' }}</h1>
        @if (! empty($subheading))
            <p class="text-[12.5px] text-[var(--text-secondary)]">{{ $subheading }}</p>
        @endif
    </div>

    <div class="space-y-5">
        {{ $slot }}
    </div>
</div>
