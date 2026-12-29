@props([
    'status' => null,
    'overdue' => false,
])

@php
    $resolvedStatus = $status instanceof \App\Enums\ProjectStatus
        ? $status
        : ($status ? \App\Enums\ProjectStatus::tryFrom((string) $status) : null);
@endphp

@if ($overdue)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full border border-[#FECACA] bg-[#FEE2E2] px-2.5 py-0.5 text-xs font-medium text-[#991B1B] whitespace-nowrap']) }}>
        <span class="h-1.5 w-1.5 rounded-full bg-[#DC2626] animate-pulse motion-reduce:animate-none" aria-hidden="true"></span>
        <span>Overdue</span>
    </span>
@elseif ($resolvedStatus)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap ' . $resolvedStatus->badgeClasses()]) }}>
        @if ($resolvedStatus === \App\Enums\ProjectStatus::Pending)
            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <circle cx="8" cy="8" r="5.5" />
                <path d="M8 5v3l2 1.25" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        @elseif ($resolvedStatus === \App\Enums\ProjectStatus::InProgress)
            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <circle cx="8" cy="8" r="5.5" stroke-opacity="0.35" />
                <path d="M8 2.5A5.5 5.5 0 0 1 13.5 8" stroke-linecap="round" />
            </svg>
        @else
            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <circle cx="8" cy="8" r="5.5" />
                <path d="M5.5 8.2L7.2 9.9L10.7 6.3" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        @endif
        <span>{{ $resolvedStatus->label() }}</span>
    </span>
@endif
