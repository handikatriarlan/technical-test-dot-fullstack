@php
    $project = $project ?? null;
    $selectedClientId = $selectedClientId ?? null;
    $sliderId = $sliderId ?? 'project-progress';
    $idPrefix = $idPrefix ?? 'project';
    $alpineModel = $alpineModel ?? null;
    $showErrors = $showErrors ?? true;

    $useAlpine = filled($alpineModel);
    $errorBag = $showErrors ? $errors : new \Illuminate\Support\ViewErrorBag;

    $defaultClientId = $showErrors
        ? old('client_id', $selectedClientId ?? $project?->client_id ?? '')
        : ($selectedClientId ?? $project?->client_id ?? '');

    $defaultName = $showErrors
        ? old('name', $project?->name ?? '')
        : ($project?->name ?? '');

    $defaultStatus = $showErrors
        ? old('status', $project?->status?->value ?? '')
        : ($project?->status?->value ?? '');

    $defaultDeadline = $showErrors
        ? old('deadline', $project?->deadline?->format('Y-m-d') ?? '')
        : ($project?->deadline?->format('Y-m-d') ?? '');

    $defaultBudget = $showErrors
        ? old('budget', $project?->budget !== null ? (string) $project->budget : '')
        : ($project?->budget !== null ? (string) $project->budget : '');

    $initialBudget = preg_replace('/\.\d{1,2}$/', '', trim((string) $defaultBudget)) ?? '';
    $initialBudget = preg_replace('/\D/', '', $initialBudget) ?? '';
    $initialBudget = preg_replace('/^0+(?=\d)/', '', $initialBudget) ?? '';
    $initialBudgetFormatted = $initialBudget !== ''
        ? (preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $initialBudget) ?? $initialBudget)
        : '';

    $defaultProgress = (int) ($showErrors
        ? old('progress', $project?->progress ?? 0)
        : ($project?->progress ?? 0));

    $defaultDescription = $showErrors
        ? old('description', $project?->description ?? '')
        : ($project?->description ?? '');

    $hasArchivedAssignedClient = $project?->client !== null
        && $project->client->trashed()
        && ! $clients->contains('id', $project->client_id);

    $clientOptions = $clients
        ->map(static fn ($client): array => [
            'value' => (string) $client->id,
            'label' => $client->name,
        ])
        ->values()
        ->all();

    if (! $useAlpine && $hasArchivedAssignedClient) {
        array_unshift($clientOptions, [
            'value' => (string) $project->client->id,
            'label' => $project->client->name.' (archived)',
        ]);
    }

    $statusOptions = collect($statuses)
        ->map(static fn ($statusOption): array => [
            'value' => $statusOption->value,
            'label' => $statusOption->label(),
        ])
        ->values()
        ->all();

    $fieldBaseClasses = 'min-h-11 w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-[#141413] placeholder:text-[#57544D]/70 transition-colors duration-150 focus:border-[#D95D39] focus:outline-none focus:ring-2 focus:ring-[#D95D39]/25';
    $fieldOkClasses = 'border-[#C9C4B8] hover:border-[#9E988A]';
    $fieldErrorClasses = 'border-[#991B1B] bg-[#FEF2F2]/40';
@endphp

<div class="space-y-5">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div class="min-w-0 sm:col-span-2">
            <label for="{{ $idPrefix }}-client-id" class="mb-1.5 block text-sm font-medium text-[#141413]">
                Client <span class="text-[#991B1B]" aria-hidden="true">*</span>
            </label>
            <x-select
                name="client_id"
                :id="$idPrefix.'-client-id'"
                :options="$clientOptions"
                :value="$useAlpine ? '' : (string) $defaultClientId"
                placeholder="Select a client"
                search-placeholder="Search clients..."
                :invalid="$errorBag->has('client_id')"
                :described-by="$errorBag->has('client_id') ? $idPrefix.'-client-id-error' : null"
                :alpine-model="$useAlpine ? $alpineModel.'.client_id' : null"
                :extra-option-expr="$useAlpine ? $alpineModel.'.clientTrashed && '.$alpineModel.'.client_id ? { value: String('.$alpineModel.'.client_id), label: '.$alpineModel.'.clientName + \' (archived)\' } : null' : null"
            />
            @if ($errorBag->has('client_id'))
                <p id="{{ $idPrefix }}-client-id-error" class="mt-1.5 text-xs font-medium text-[#991B1B]">
                    {{ $errorBag->first('client_id') }}
                </p>
            @endif
        </div>

        <div class="min-w-0 sm:col-span-2">
            <label for="{{ $idPrefix }}-name" class="mb-1.5 block text-sm font-medium text-[#141413]">
                Project name <span class="text-[#991B1B]" aria-hidden="true">*</span>
            </label>
            <input
                type="text"
                id="{{ $idPrefix }}-name"
                name="name"
                maxlength="180"
                required
                placeholder="Website Redesign Q3"
                @if ($useAlpine)
                    x-model="{{ $alpineModel }}.name"
                @else
                    value="{{ $defaultName }}"
                @endif
                @if ($errorBag->has('name'))
                    aria-invalid="true"
                    aria-describedby="{{ $idPrefix }}-name-error"
                @endif
                class="{{ $fieldBaseClasses }} {{ $errorBag->has('name') ? $fieldErrorClasses : $fieldOkClasses }}"
            >
            @if ($errorBag->has('name'))
                <p id="{{ $idPrefix }}-name-error" class="mt-1.5 text-xs font-medium text-[#991B1B]">
                    {{ $errorBag->first('name') }}
                </p>
            @endif
        </div>

        <div class="min-w-0">
            <label for="{{ $idPrefix }}-status" class="mb-1.5 block text-sm font-medium text-[#141413]">
                Status <span class="text-[#991B1B]" aria-hidden="true">*</span>
            </label>
            <x-select
                name="status"
                :id="$idPrefix.'-status'"
                :options="$statusOptions"
                :value="$useAlpine ? '' : (string) $defaultStatus"
                placeholder="Select status"
                search-placeholder="Search statuses..."
                :invalid="$errorBag->has('status')"
                :described-by="$errorBag->has('status') ? $idPrefix.'-status-error' : null"
                :alpine-model="$useAlpine ? $alpineModel.'.status' : null"
            />
            @if ($errorBag->has('status'))
                <p id="{{ $idPrefix }}-status-error" class="mt-1.5 text-xs font-medium text-[#991B1B]">
                    {{ $errorBag->first('status') }}
                </p>
            @endif
        </div>

        <div class="min-w-0">
            <label for="{{ $idPrefix }}-deadline" class="mb-1.5 block text-sm font-medium text-[#141413]">
                Deadline <span class="text-[#991B1B]" aria-hidden="true">*</span>
            </label>
            <input
                type="date"
                id="{{ $idPrefix }}-deadline"
                name="deadline"
                required
                @if ($useAlpine)
                    x-model="{{ $alpineModel }}.deadline"
                @else
                    value="{{ $defaultDeadline }}"
                @endif
                @if ($errorBag->has('deadline'))
                    aria-invalid="true"
                    aria-describedby="{{ $idPrefix }}-deadline-error"
                @endif
                class="{{ $fieldBaseClasses }} font-tabular {{ $errorBag->has('deadline') ? $fieldErrorClasses : $fieldOkClasses }}"
            >
            @if ($errorBag->has('deadline'))
                <p id="{{ $idPrefix }}-deadline-error" class="mt-1.5 text-xs font-medium text-[#991B1B]">
                    {{ $errorBag->first('deadline') }}
                </p>
            @endif
        </div>

        <div class="min-w-0 sm:col-span-2">
            <label for="{{ $idPrefix }}-budget" class="mb-1.5 block text-sm font-medium text-[#141413]">
                Budget (IDR)
            </label>
            <div
                x-data="currencyInput(@js($initialBudget))"
                @if ($useAlpine)
                    x-effect="void {{ $alpineModel }}.updateUrl; sync({{ $alpineModel }}.budget)"
                    @open-modal.window="$nextTick(() => sync({{ $alpineModel }}.budget))"
                @endif
                class="relative flex items-center"
            >
                <span
                    class="pointer-events-none absolute left-3.5 font-tabular text-sm font-medium text-[#57544D]"
                    aria-hidden="true"
                >
                    Rp
                </span>
                <input type="hidden" name="budget" value="{{ $initialBudget }}" :value="raw">
                <input
                    type="text"
                    id="{{ $idPrefix }}-budget"
                    inputmode="numeric"
                    autocomplete="off"
                    value="{{ $initialBudgetFormatted }}"
                    x-model="display"
                    @input="onInput($event)"
                    placeholder="150.000.000"
                    @if ($errorBag->has('budget'))
                        aria-invalid="true"
                        aria-describedby="{{ $idPrefix }}-budget-error"
                    @endif
                    class="{{ $fieldBaseClasses }} pl-10 font-tabular {{ $errorBag->has('budget') ? $fieldErrorClasses : $fieldOkClasses }}"
                >
            </div>
            @if ($errorBag->has('budget'))
                <p id="{{ $idPrefix }}-budget-error" class="mt-1.5 text-xs font-medium text-[#991B1B]">
                    {{ $errorBag->first('budget') }}
                </p>
            @endif
        </div>
    </div>

    <div class="rounded-xl border border-[#E6E3DC] bg-[#F6F5F1] p-4 sm:p-5">
        <x-progress-slider
            name="progress"
            :id="$sliderId"
            :value="$defaultProgress"
            label="Progress"
        />
        @if ($errorBag->has('progress'))
            <p id="{{ $idPrefix }}-progress-error" class="mt-2 text-xs font-medium text-[#991B1B]">
                {{ $errorBag->first('progress') }}
            </p>
        @endif
    </div>

    <div class="min-w-0">
        <label for="{{ $idPrefix }}-description" class="mb-1.5 block text-sm font-medium text-[#141413]">
            Description
        </label>
        <textarea
            id="{{ $idPrefix }}-description"
            name="description"
            rows="4"
            maxlength="5000"
            placeholder="Scope, key deliverables, or handover notes"
            @if ($useAlpine) x-model="{{ $alpineModel }}.description" @endif
            @if ($errorBag->has('description'))
                aria-invalid="true"
                aria-describedby="{{ $idPrefix }}-description-error"
            @endif
            class="w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm leading-relaxed text-[#141413] placeholder:text-[#57544D]/70 transition-colors duration-150 focus:border-[#D95D39] focus:outline-none focus:ring-2 focus:ring-[#D95D39]/25 {{ $errorBag->has('description') ? $fieldErrorClasses : $fieldOkClasses }}"
        >@if (! $useAlpine){{ $defaultDescription }}@endif</textarea>
        @if ($errorBag->has('description'))
            <p id="{{ $idPrefix }}-description-error" class="mt-1.5 text-xs font-medium text-[#991B1B]">
                {{ $errorBag->first('description') }}
            </p>
        @endif
    </div>
</div>
