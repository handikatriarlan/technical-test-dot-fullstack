@props([
    'title' => 'No matching records',
    'description' => 'Try adjusting your filters or create a new record.',
    'resetUrl' => null,
    'resetLabel' => 'Reset filters',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-xl border border-dashed border-[#C9C4B8] bg-white px-6 py-14 sm:py-16 text-center']) }}>
    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl border border-[#E6E3DC] bg-[#F6F5F1] text-[#57544D]" aria-hidden="true">
        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4" width="18" height="16" rx="2" />
            <path d="M3 10h18" />
            <path d="M9 15h6" />
        </svg>
    </div>

    <h3 class="font-display text-lg font-bold tracking-[-0.02em] text-[#141413]">
        {{ $title }}
    </h3>
    <p class="mt-1.5 max-w-sm text-sm text-[#57544D] leading-relaxed">
        {{ $description }}
    </p>

    @if ($resetUrl || trim((string) $slot) !== '')
        <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
            @if ($resetUrl)
                <a
                    href="{{ $resetUrl }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white px-4 text-sm font-medium text-[#141413] hover:bg-[#EFECE5] transition-colors duration-150"
                >
                    {{ $resetLabel }}
                </a>
            @endif
            {{ $slot }}
        </div>
    @endif
</div>
