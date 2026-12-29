@props([
    'name',
    'id' => null,
    'options' => [],
    'value' => '',
    'placeholder' => 'Select option',
    'searchPlaceholder' => 'Search...',
    'invalid' => false,
    'describedBy' => null,
    'alpineModel' => null,
    'extraOptionExpr' => null,
    'onChange' => null,
])

@php
    $normalizedOptions = array_values(array_map(static fn (array $opt): array => [
        'value' => (string) ($opt['value'] ?? ''),
        'label' => (string) ($opt['label'] ?? ''),
    ], $options));

    $initialValue = (string) ($value ?? '');
    $matchedOption = null;
    foreach ($normalizedOptions as $opt) {
        if ($opt['value'] === $initialValue) {
            $matchedOption = $opt;
            break;
        }
    }
    $initialLabel = $matchedOption['label'] ?? $placeholder;

    $listboxId = ($id ?? $name).'-listbox';

    $selectConfig = [
        'value' => $initialValue,
        'options' => $normalizedOptions,
        'placeholder' => $placeholder,
        'extraOption' => null,
    ];

    $extraExpr = filled($extraOptionExpr) ? $extraOptionExpr : 'null';

    $changeHandlers = [];
    if (filled($alpineModel)) {
        $changeHandlers[] = "{$alpineModel} = \$event.detail.value";
    }
    if (filled($onChange)) {
        $changeHandlers[] = "\$nextTick(() => { {$onChange} })";
    }

    $borderClasses = $invalid
        ? 'border-[#991B1B] bg-[#FEF2F2]/40'
        : 'border-[#C9C4B8] hover:border-[#9E988A]';
@endphp

<div
    x-data="searchableSelect(@js($selectConfig))"
    @if (filled($alpineModel))
        x-effect="sync({{ $alpineModel }}, {{ $extraExpr }})"
        @open-modal.window="$nextTick(() => sync({{ $alpineModel }}, {{ $extraExpr }}))"
    @endif
    @if ($changeHandlers !== [])
        @select-change="{{ implode('; ', $changeHandlers) }}"
    @endif
    @click.outside="close()"
    @keydown.escape="if (open) { $event.stopPropagation(); close(true); }"
    class="relative min-w-0"
>
    <input type="hidden" name="{{ $name }}" value="{{ $initialValue }}" :value="value">

    <button
        type="button"
        x-ref="trigger"
        @if ($id) id="{{ $id }}" @endif
        role="combobox"
        :aria-expanded="open.toString()"
        aria-haspopup="listbox"
        aria-controls="{{ $listboxId }}"
        @if ($invalid) aria-invalid="true" @endif
        @if (filled($describedBy)) aria-describedby="{{ $describedBy }}" @endif
        @click="toggle()"
        @keydown.arrow-down.prevent="if (!open) { openMenu() } else { move(1) }"
        @keydown.arrow-up.prevent="if (!open) { openMenu() } else { move(-1) }"
        class="flex w-full min-h-11 items-center justify-between gap-2 rounded-xl border bg-white px-3.5 py-2.5 text-left text-sm transition-colors duration-150 focus:border-[#D95D39] focus:outline-none focus:ring-2 focus:ring-[#D95D39]/25 {{ $borderClasses }}"
    >
        <span
            class="min-w-0 flex-1 truncate {{ $initialValue !== '' ? 'text-[#141413]' : 'text-[#57544D]' }}"
            :class="value !== '' ? 'text-[#141413]' : 'text-[#57544D]'"
            x-text="selectedLabel"
        >
            {{ $initialLabel }}
        </span>
        <svg
            class="h-4 w-4 shrink-0 text-[#57544D] transition-transform duration-150"
            :class="open ? 'rotate-180' : ''"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.75"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path d="M6 9l6 6 6-6" />
        </svg>
    </button>

    <div
        x-show="open"
        x-cloak
        class="absolute left-0 right-0 z-50 mt-1.5 overflow-hidden rounded-xl border border-[#E6E3DC] bg-white shadow-[0_14px_32px_-10px_rgba(20,20,19,0.16)]"
    >
        <div class="relative border-b border-[#E6E3DC] bg-[#FAF9F6] p-2">
            <svg
                class="pointer-events-none absolute left-4.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#57544D]"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.75"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <circle cx="11" cy="11" r="7" />
                <path d="M21 21l-4.35-4.35" />
            </svg>
            <input
                type="text"
                x-ref="searchInput"
                x-model="search"
                placeholder="{{ $searchPlaceholder }}"
                aria-label="{{ $searchPlaceholder }}"
                autocomplete="off"
                @keydown.arrow-down.prevent="move(1)"
                @keydown.arrow-up.prevent="move(-1)"
                @keydown.enter.prevent="chooseHighlighted()"
                class="min-h-9 w-full rounded-lg border border-[#E6E3DC] bg-white pl-9 pr-8 py-1.5 text-sm text-[#141413] placeholder:text-[#57544D]/70 focus:border-[#D95D39] focus:outline-none focus:ring-2 focus:ring-[#D95D39]/25"
            >
            <button
                type="button"
                x-show="search !== ''"
                x-cloak
                @click="search = ''; $refs.searchInput?.focus()"
                aria-label="Clear search"
                title="Clear search"
                class="absolute right-3.5 top-1/2 flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded-md text-[#57544D] hover:bg-[#EFECE5] hover:text-[#141413] transition-colors duration-150"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6L6 18" />
                    <path d="M6 6l12 12" />
                </svg>
            </button>
        </div>

        <ul
            id="{{ $listboxId }}"
            x-ref="list"
            role="listbox"
            class="max-h-56 overflow-y-auto py-1"
        >
            <template x-for="(opt, idx) in filtered" :key="opt.value">
                <li>
                    <button
                        type="button"
                        role="option"
                        :aria-selected="(String(opt.value) === value).toString()"
                        @mouseenter="highlighted = idx"
                        @click="choose(opt.value)"
                        :class="[
                            idx === highlighted ? 'bg-[#F6F5F1]' : '',
                            String(opt.value) === value ? 'font-medium text-[#141413]' : 'text-[#141413]'
                        ]"
                        class="flex w-full min-h-10 items-center justify-between gap-2 px-3.5 py-2 text-left text-sm transition-colors duration-100"
                    >
                        <span class="min-w-0 flex-1 truncate" x-text="opt.label"></span>
                        <svg
                            x-show="String(opt.value) === value"
                            class="h-4 w-4 shrink-0 text-[#D95D39]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.25"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M20 6L9 17l-5-5" />
                        </svg>
                    </button>
                </li>
            </template>
            <li
                x-show="filtered.length === 0"
                class="px-3.5 py-3 text-center text-sm text-[#57544D]"
            >
                No matching options
            </li>
        </ul>
    </div>
</div>
