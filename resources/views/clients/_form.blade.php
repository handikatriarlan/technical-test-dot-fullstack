@props([
    'client' => null,
    'prefix' => '',
    'errorBag' => 'default',
    'alpineModel' => null,
    'showErrors' => true,
])

@php
    $bag = $errorBag === 'default' ? $errors : $errors->getBag($errorBag);
    $hasError = static fn (string $field): bool => $showErrors && $bag->has($field);
    $firstError = static fn (string $field): ?string => $showErrors ? $bag->first($field) : null;

    $nameId = $prefix.'name';
    $emailId = $prefix.'email';
    $phoneId = $prefix.'phone';
    $addressId = $prefix.'company_address';

    $nameValue = $showErrors ? old('name', $client?->name ?? '') : ($client?->name ?? '');
    $emailValue = $showErrors ? old('email', $client?->email ?? '') : ($client?->email ?? '');
    $phoneValue = $showErrors ? old('phone', $client?->phone ?? '') : ($client?->phone ?? '');
    $addressValue = $showErrors ? old('company_address', $client?->company_address ?? '') : ($client?->company_address ?? '');
@endphp

<div class="space-y-5">
    <div class="space-y-1.5 min-w-0">
        <label for="{{ $nameId }}" class="block text-sm font-medium text-[#141413]">
            Client name
            <span class="text-[#BA4827]" aria-hidden="true">*</span>
            <span class="sr-only">(required)</span>
        </label>
        <input
            type="text"
            id="{{ $nameId }}"
            name="name"
            required
            maxlength="150"
            autocomplete="organization"
            placeholder="e.g. PT Nusantara Karya"
            @if ($alpineModel)
                x-model="{{ $alpineModel }}.name"
            @else
                value="{{ $nameValue }}"
            @endif
            @if ($hasError('name'))
                aria-invalid="true"
                aria-describedby="{{ $nameId }}-error"
            @endif
            @class([
                'block min-h-11 w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-[#141413] placeholder:text-[#57544D]/75 transition-colors duration-150',
                'border-[#991B1B] bg-[#FEF2F2]/40 focus:border-[#991B1B]' => $hasError('name'),
                'border-[#C9C4B8] hover:border-[#8C877C] focus:border-[#D95D39]' => ! $hasError('name'),
            ])
        >
        @if ($hasError('name'))
            <p id="{{ $nameId }}-error" role="alert" class="flex items-start gap-1.5 text-xs font-medium text-[#991B1B]">
                <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <circle cx="8" cy="8" r="6" />
                    <path d="M8 5v3.5" stroke-linecap="round" />
                    <circle cx="8" cy="11.2" r="0.6" fill="currentColor" stroke="none" />
                </svg>
                <span>{{ $firstError('name') }}</span>
            </p>
        @endif
    </div>

    <div class="space-y-1.5 min-w-0">
        <label for="{{ $emailId }}" class="block text-sm font-medium text-[#141413]">
            Email
            <span class="text-[#BA4827]" aria-hidden="true">*</span>
            <span class="sr-only">(required)</span>
        </label>
        <input
            type="email"
            id="{{ $emailId }}"
            name="email"
            required
            maxlength="150"
            autocomplete="email"
            placeholder="contact@company.co.id"
            @if ($alpineModel)
                x-model="{{ $alpineModel }}.email"
            @else
                value="{{ $emailValue }}"
            @endif
            @if ($hasError('email'))
                aria-invalid="true"
                aria-describedby="{{ $emailId }}-error"
            @endif
            @class([
                'block min-h-11 w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-[#141413] placeholder:text-[#57544D]/75 transition-colors duration-150',
                'border-[#991B1B] bg-[#FEF2F2]/40 focus:border-[#991B1B]' => $hasError('email'),
                'border-[#C9C4B8] hover:border-[#8C877C] focus:border-[#D95D39]' => ! $hasError('email'),
            ])
        >
        @if ($hasError('email'))
            <p id="{{ $emailId }}-error" role="alert" class="flex items-start gap-1.5 text-xs font-medium text-[#991B1B]">
                <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <circle cx="8" cy="8" r="6" />
                    <path d="M8 5v3.5" stroke-linecap="round" />
                    <circle cx="8" cy="11.2" r="0.6" fill="currentColor" stroke="none" />
                </svg>
                <span>{{ $firstError('email') }}</span>
            </p>
        @endif
    </div>

    <div class="space-y-1.5 min-w-0">
        <div class="flex items-baseline justify-between gap-2">
            <label for="{{ $phoneId }}" class="block text-sm font-medium text-[#141413]">
                Phone
            </label>
            <span class="text-xs text-[#57544D]">Optional</span>
        </div>
        <input
            type="tel"
            id="{{ $phoneId }}"
            name="phone"
            maxlength="30"
            autocomplete="tel"
            placeholder="+62 812 3456 7890"
            @if ($alpineModel)
                x-model="{{ $alpineModel }}.phone"
            @else
                value="{{ $phoneValue }}"
            @endif
            @if ($hasError('phone'))
                aria-invalid="true"
                aria-describedby="{{ $phoneId }}-error"
            @endif
            @class([
                'block min-h-11 w-full rounded-lg border bg-white px-3.5 py-2.5 font-tabular text-sm text-[#141413] placeholder:text-[#57544D]/75 transition-colors duration-150',
                'border-[#991B1B] bg-[#FEF2F2]/40 focus:border-[#991B1B]' => $hasError('phone'),
                'border-[#C9C4B8] hover:border-[#8C877C] focus:border-[#D95D39]' => ! $hasError('phone'),
            ])
        >
        @if ($hasError('phone'))
            <p id="{{ $phoneId }}-error" role="alert" class="flex items-start gap-1.5 text-xs font-medium text-[#991B1B]">
                <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <circle cx="8" cy="8" r="6" />
                    <path d="M8 5v3.5" stroke-linecap="round" />
                    <circle cx="8" cy="11.2" r="0.6" fill="currentColor" stroke="none" />
                </svg>
                <span>{{ $firstError('phone') }}</span>
            </p>
        @endif
    </div>

    <div class="space-y-1.5 min-w-0">
        <div class="flex items-baseline justify-between gap-2">
            <label for="{{ $addressId }}" class="block text-sm font-medium text-[#141413]">
                Company address
            </label>
            <span class="text-xs text-[#57544D]">Optional</span>
        </div>
        <textarea
            id="{{ $addressId }}"
            name="company_address"
            rows="3"
            maxlength="1000"
            placeholder="Street address, city, postal code"
            @if ($alpineModel)
                x-model="{{ $alpineModel }}.company_address"
            @endif
            @if ($hasError('company_address'))
                aria-invalid="true"
                aria-describedby="{{ $addressId }}-error"
            @endif
            @class([
                'block w-full resize-y rounded-lg border bg-white px-3.5 py-2.5 text-sm text-[#141413] leading-relaxed placeholder:text-[#57544D]/75 transition-colors duration-150',
                'border-[#991B1B] bg-[#FEF2F2]/40 focus:border-[#991B1B]' => $hasError('company_address'),
                'border-[#C9C4B8] hover:border-[#8C877C] focus:border-[#D95D39]' => ! $hasError('company_address'),
            ])
        >{{ $alpineModel ? '' : $addressValue }}</textarea>
        @if ($hasError('company_address'))
            <p id="{{ $addressId }}-error" role="alert" class="flex items-start gap-1.5 text-xs font-medium text-[#991B1B]">
                <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <circle cx="8" cy="8" r="6" />
                    <path d="M8 5v3.5" stroke-linecap="round" />
                    <circle cx="8" cy="11.2" r="0.6" fill="currentColor" stroke="none" />
                </svg>
                <span>{{ $firstError('company_address') }}</span>
            </p>
        @endif
    </div>
</div>
