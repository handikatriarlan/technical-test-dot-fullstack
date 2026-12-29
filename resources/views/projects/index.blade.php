@php
    $isAdmin = auth()->user()?->isAdmin() ?? false;
    $isTrashView = $isAdmin && (($filters['trashed'] ?? null) === 'only');

    $searchValue = (string) ($filters['search'] ?? '');
    $selectedClientFilter = (string) ($filters['client_id'] ?? '');
    $selectedStatusFilter = (string) ($filters['status'] ?? '');
    $isOverdueFilter = filter_var($filters['overdue'] ?? false, FILTER_VALIDATE_BOOLEAN);

    $hasActiveFilters = trim($searchValue) !== ''
        || $selectedClientFilter !== ''
        || $selectedStatusFilter !== ''
        || $isOverdueFilter;

    $baseFilterQuery = array_filter([
        'search' => trim($searchValue) !== '' ? trim($searchValue) : null,
        'client_id' => $selectedClientFilter !== '' ? $selectedClientFilter : null,
        'status' => $selectedStatusFilter !== '' ? $selectedStatusFilter : null,
        'overdue' => $isOverdueFilter ? '1' : null,
    ], static fn (mixed $value): bool => $value !== null);

    $resetUrl = $isTrashView
        ? route('projects.index', ['trashed' => 'only'])
        : route('projects.index');

    $createModalHasErrors = $errors->any() && old('_modal') === 'create-project';
    $editModalHasErrors = $errors->any() && old('_modal') === 'edit-project';

    $initialEditState = [
        'updateUrl' => $editModalHasErrors ? (string) old('_edit_action', '') : '',
        'client_id' => $editModalHasErrors ? (string) old('client_id', '') : '',
        'clientName' => $editModalHasErrors ? (string) old('_edit_client_name', '') : '',
        'clientTrashed' => $editModalHasErrors && old('_edit_client_trashed') === '1',
        'name' => $editModalHasErrors ? (string) old('name', '') : '',
        'status' => $editModalHasErrors ? (string) old('status', \App\Enums\ProjectStatus::Pending->value) : \App\Enums\ProjectStatus::Pending->value,
        'deadline' => $editModalHasErrors ? (string) old('deadline', '') : '',
        'budget' => $editModalHasErrors ? (string) old('budget', '') : '',
        'progress' => $editModalHasErrors ? (int) old('progress', 0) : 0,
        'description' => $editModalHasErrors ? (string) old('description', '') : '',
    ];

    $exportQuery = request()->query();

    $filterClientOptions = array_merge(
        [['value' => '', 'label' => 'All clients']],
        $clients->map(static fn ($client): array => [
            'value' => (string) $client->id,
            'label' => $client->name,
        ])->values()->all()
    );

    $filterStatusOptions = array_merge(
        [['value' => '', 'label' => 'All statuses']],
        collect($statuses)->map(static fn ($statusOption): array => [
            'value' => $statusOption->value,
            'label' => $statusOption->label(),
        ])->values()->all()
    );
@endphp

<x-layouts.app title="Projects">
    <x-slot:actions>
        @can('export', \App\Models\Project::class)
            <a
                href="{{ route('projects.export.csv', $exportQuery) }}"
                aria-label="Export CSV"
                title="Export CSV"
                class="hidden sm:inline-flex h-11 sm:h-10 items-center gap-1.5 rounded-lg border border-[#C9C4B8] bg-white px-2.5 text-[#141413] hover:border-[#141413] hover:bg-[#EFECE5] transition-colors duration-150 whitespace-nowrap"
            >
                <svg class="h-4 w-4 shrink-0 text-[#57544D]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="18" height="18" rx="2" />
                    <path d="M3 9h18" />
                    <path d="M3 15h18" />
                    <path d="M9 3v18" />
                </svg>
                <span class="text-[10px] font-tabular font-semibold tracking-[0.04em] text-[#57544D]">CSV</span>
            </a>

            <a
                href="{{ route('projects.export.pdf', $exportQuery) }}"
                aria-label="Export PDF"
                title="Export PDF"
                class="hidden sm:inline-flex h-11 sm:h-10 items-center gap-1.5 rounded-lg border border-[#C9C4B8] bg-white px-2.5 text-[#141413] hover:border-[#141413] hover:bg-[#EFECE5] transition-colors duration-150 whitespace-nowrap"
            >
                <svg class="h-4 w-4 shrink-0 text-[#57544D]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                    <path d="M14 2v6h6" />
                    <path d="M8 13h8" />
                    <path d="M8 17h5" />
                </svg>
                <span class="text-[10px] font-tabular font-semibold tracking-[0.04em] text-[#57544D]">PDF</span>
            </a>
        @endcan

        @can('create', \App\Models\Project::class)
            <button
                type="button"
                @click="$dispatch('open-modal', 'create-project')"
                class="inline-flex h-11 sm:h-10 items-center gap-2 rounded-lg bg-[#141413] px-3.5 sm:px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] active:bg-[#141413] transition-colors duration-150 whitespace-nowrap"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                    <path d="M12 5v14" />
                    <path d="M5 12h14" />
                </svg>
                <span class="hidden sm:inline">New project</span>
                <span class="sm:hidden">New</span>
            </button>
        @endcan
    </x-slot:actions>

    <div
        x-data="{
            editingProject: @js($initialEditState),
            init() {
                const params = new URLSearchParams(window.location.search);
                if (params.get('action') === 'create' && document.querySelector('[data-modal-name=\'create-project\']')) {
                    params.delete('action');
                    const cleanQuery = params.toString();
                    const cleanUrl = window.location.pathname + (cleanQuery ? `?${cleanQuery}` : '') + window.location.hash;
                    window.history.replaceState({}, document.title, cleanUrl);
                    this.$nextTick(() => this.$dispatch('open-modal', 'create-project'));
                }
            },
            openEdit(payload) {
                const clientId = payload.client_id !== null ? String(payload.client_id) : '';
                this.editingProject = {
                    updateUrl: payload.updateUrl,
                    client_id: clientId,
                    clientName: payload.clientName || '',
                    clientTrashed: Boolean(payload.clientTrashed),
                    name: payload.name || '',
                    status: payload.status || 'pending',
                    deadline: payload.deadline || '',
                    budget: payload.budget !== null ? String(payload.budget) : '',
                    progress: Number(payload.progress) || 0,
                    description: payload.description || '',
                };
                this.$nextTick(() => {
                    this.editingProject.client_id = clientId;
                });
                this.$dispatch('set-progress', {
                    id: 'edit-project-progress',
                    value: this.editingProject.progress,
                });
                this.$dispatch('open-modal', 'edit-project');
            }
        }"
        class="space-y-7"
    >
        <section class="studio-card rounded-xl p-5 sm:p-6 space-y-5" aria-label="Project filters">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                @if ($isAdmin)
                    <nav aria-label="Record visibility" class="inline-flex w-full sm:w-auto items-center rounded-lg border border-[#E6E3DC] bg-[#F6F5F1] p-1">
                        <a
                            href="{{ route('projects.index', $baseFilterQuery) }}"
                            @if (! $isTrashView) aria-current="page" @endif
                            class="inline-flex min-h-10 sm:min-h-9 flex-1 sm:flex-initial items-center justify-center gap-2 rounded-md px-3.5 text-sm font-medium transition-colors duration-150 {{ ! $isTrashView ? 'bg-[#141413] text-[#F6F5F1]' : 'text-[#57544D] hover:text-[#141413]' }}"
                        >
                            <span>Active</span>
                        </a>

                        <a
                            href="{{ route('projects.index', array_merge($baseFilterQuery, ['trashed' => 'only'])) }}"
                            @if ($isTrashView) aria-current="page" @endif
                            class="inline-flex min-h-10 sm:min-h-9 flex-1 sm:flex-initial items-center justify-center gap-2 rounded-md px-3.5 text-sm font-medium transition-colors duration-150 {{ $isTrashView ? 'bg-[#141413] text-[#F6F5F1]' : 'text-[#57544D] hover:text-[#141413]' }}"
                        >
                            <span>Trash</span>
                            <span class="inline-flex min-w-6 items-center justify-center rounded-full px-1.5 py-0.5 font-tabular text-xs font-semibold {{ $isTrashView ? 'bg-white/15 text-[#F6F5F1]' : 'border border-[#E6E3DC] bg-white text-[#141413]' }}">
                                {{ $trashedCount }}
                            </span>
                        </a>
                    </nav>
                @else
                    <p class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">
                        Filters
                    </p>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-2.5 sm:justify-end">
                    <p class="font-tabular text-xs text-[#57544D]">
                        {{ $projects->total() }} {{ $projects->total() === 1 ? 'project' : 'projects' }}
                        @if ($isTrashView)
                            in trash
                        @endif
                    </p>

                    @can('export', \App\Models\Project::class)
                        <div class="flex items-center gap-2 sm:hidden">
                            <a
                                href="{{ route('projects.export.csv', $exportQuery) }}"
                                aria-label="Export CSV"
                                title="Export CSV"
                                class="inline-flex h-10 items-center gap-1.5 rounded-lg border border-[#C9C4B8] bg-white px-2.5 text-[#141413] hover:bg-[#EFECE5] transition-colors duration-150"
                            >
                                <svg class="h-4 w-4 shrink-0 text-[#57544D]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="3" width="18" height="18" rx="2" />
                                    <path d="M3 9h18" />
                                    <path d="M3 15h18" />
                                    <path d="M9 3v18" />
                                </svg>
                                <span class="text-[10px] font-tabular font-semibold tracking-[0.04em] text-[#57544D]">CSV</span>
                            </a>
                            <a
                                href="{{ route('projects.export.pdf', $exportQuery) }}"
                                aria-label="Export PDF"
                                title="Export PDF"
                                class="inline-flex h-10 items-center gap-1.5 rounded-lg border border-[#C9C4B8] bg-white px-2.5 text-[#141413] hover:bg-[#EFECE5] transition-colors duration-150"
                            >
                                <svg class="h-4 w-4 shrink-0 text-[#57544D]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                    <path d="M14 2v6h6" />
                                    <path d="M8 13h8" />
                                    <path d="M8 17h5" />
                                </svg>
                                <span class="text-[10px] font-tabular font-semibold tracking-[0.04em] text-[#57544D]">PDF</span>
                            </a>
                        </div>
                    @endcan
                </div>
            </div>

            <form
                method="GET"
                action="{{ route('projects.index') }}"
                x-data="{
                    submitFilters() {
                        const form = this.$refs.filterForm;
                        const params = new URLSearchParams();
                        for (const [key, value] of new FormData(form).entries()) {
                            const trimmed = typeof value === 'string' ? value.trim() : '';
                            if (trimmed !== '') {
                                params.append(key, trimmed);
                            }
                        }
                        const query = params.toString();
                        window.location.assign(query ? `${form.action}?${query}` : form.action);
                    }
                }"
                x-ref="filterForm"
                @submit.prevent="submitFilters()"
                class="flex flex-col gap-4 lg:flex-row lg:items-end"
            >
                @if ($isTrashView)
                    <input type="hidden" name="trashed" value="only">
                @endif

                <div class="grid flex-1 min-w-0 grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-10">
                    <div class="min-w-0 sm:col-span-2 lg:col-span-4">
                        <label for="filter-search" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">
                            Search
                        </label>
                        <div class="relative">
                            <svg
                                class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#57544D]"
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
                                type="search"
                                id="filter-search"
                                name="search"
                                value="{{ $searchValue }}"
                                placeholder="Search project name"
                                @input.debounce.350ms="submitFilters()"
                                @if (request()->filled('search') && ! $errors->any())
                                    x-init="$el.focus(); $el.setSelectionRange($el.value.length, $el.value.length);"
                                @endif
                                class="min-h-11 w-full rounded-lg border border-[#C9C4B8] bg-white pl-10 pr-3.5 py-2.5 text-sm text-[#141413] placeholder:text-[#57544D]/70 hover:border-[#9E988A] focus:border-[#D95D39] focus:outline-none focus:ring-2 focus:ring-[#D95D39]/25"
                            >
                        </div>
                    </div>

                    <div class="min-w-0 lg:col-span-3">
                        <label for="filter-client" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">
                            Client
                        </label>
                        <x-select
                            name="client_id"
                            id="filter-client"
                            :options="$filterClientOptions"
                            :value="$selectedClientFilter"
                            placeholder="All clients"
                            search-placeholder="Search clients..."
                            on-change="submitFilters()"
                        />
                    </div>

                    <div class="min-w-0 lg:col-span-3">
                        <label for="filter-status" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">
                            Status
                        </label>
                        <x-select
                            name="status"
                            id="filter-status"
                            :options="$filterStatusOptions"
                            :value="$selectedStatusFilter"
                            placeholder="All statuses"
                            search-placeholder="Search statuses..."
                            on-change="submitFilters()"
                        />
                    </div>
                </div>

                <div class="flex shrink-0 items-center justify-between gap-2.5 sm:justify-start">
                    <label
                        for="filter-overdue"
                        class="flex min-h-11 shrink-0 cursor-pointer items-center gap-2.5 rounded-lg border px-3.5 text-sm font-medium whitespace-nowrap transition-colors duration-150 {{ $isOverdueFilter ? 'border-[#FECACA] bg-[#FEE2E2]/70 text-[#991B1B]' : 'border-[#C9C4B8] bg-white text-[#141413] hover:bg-[#F6F5F1]' }}"
                    >
                        <input
                            type="checkbox"
                            id="filter-overdue"
                            name="overdue"
                            value="1"
                            @change="submitFilters()"
                            @checked($isOverdueFilter)
                            class="h-4 w-4 shrink-0 rounded border-[#C9C4B8] accent-[#D95D39]"
                        >
                        <span>Overdue</span>
                    </label>

                    @if ($hasActiveFilters)
                        <a
                            href="{{ $resetUrl }}"
                            aria-label="Reset filters"
                            title="Reset filters"
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#57544D] hover:border-[#141413] hover:bg-[#EFECE5] hover:text-[#141413] transition-colors duration-150"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                                <path d="M3 3v5h5" />
                            </svg>
                        </a>
                    @endif
                </div>
            </form>
        </section>

        @if ($projects->isEmpty())
            @if ($isTrashView)
                <x-empty-state
                    :title="$hasActiveFilters ? 'No matching trashed projects' : 'Trash is empty'"
                    :description="$hasActiveFilters
                        ? 'No trashed projects match your current filters.'
                        : 'Projects moved to trash appear here until restored.'"
                    :resetUrl="$hasActiveFilters ? $resetUrl : route('projects.index')"
                    :resetLabel="$hasActiveFilters ? 'Reset filters' : 'Back to projects'"
                />
            @elseif ($hasActiveFilters)
                <x-empty-state
                    title="No matching projects"
                    description="Adjust your filters to see more projects."
                    :resetUrl="$resetUrl"
                    resetLabel="Reset filters"
                />
            @else
                <x-empty-state
                    title="No projects yet"
                    description="Create a project to track progress, deadlines, and budgets."
                >
                    @can('create', \App\Models\Project::class)
                        <button
                            type="button"
                            @click="$dispatch('open-modal', 'create-project')"
                            class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[#141413] px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors duration-150"
                        >
                            New project
                        </button>
                    @endcan
                </x-empty-state>
            @endif
        @else
            <div class="hidden lg:block studio-card rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[780px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-[#E6E3DC] bg-[#F6F5F1] text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">
                                <th scope="col" class="px-6 py-3.5">Project</th>
                                <th scope="col" class="px-6 py-3.5">Status</th>
                                <th scope="col" class="px-6 py-3.5 w-48">Progress</th>
                                <th scope="col" class="px-6 py-3.5">Deadline</th>
                                <th scope="col" class="px-6 py-3.5 text-right">Budget</th>
                                <th scope="col" class="px-6 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E6E3DC]">
                            @foreach ($projects as $project)
                                @php
                                    $progressValue = max(0, min(100, (int) $project->progress));
                                    $client = $project->client;
                                    $clientIsTrashed = $client?->trashed() ?? false;
                                    $editPayload = [
                                        'updateUrl' => route('projects.update', $project),
                                        'client_id' => $project->client_id,
                                        'clientName' => $client?->name ?? '',
                                        'clientTrashed' => $clientIsTrashed,
                                        'name' => $project->name,
                                        'status' => $project->status->value,
                                        'deadline' => $project->deadline?->format('Y-m-d') ?? '',
                                        'budget' => $project->budget !== null ? (string) $project->budget : '',
                                        'progress' => $progressValue,
                                        'description' => $project->description ?? '',
                                    ];
                                @endphp
                                <tr class="transition-colors duration-150 hover:bg-[#F6F5F1]/60">
                                    <td class="px-6 py-4 min-w-0 max-w-xs">
                                        <div class="min-w-0 space-y-0.5">
                                            @if ($isTrashView)
                                                <p class="truncate font-semibold text-[#141413]">{{ $project->name }}</p>
                                            @else
                                                <a
                                                    href="{{ route('projects.show', $project) }}"
                                                    class="block truncate font-semibold text-[#141413] hover:text-[#BA4827] transition-colors"
                                                >
                                                    {{ $project->name }}
                                                </a>
                                            @endif

                                            @if ($client && ! $clientIsTrashed)
                                                <a
                                                    href="{{ route('clients.show', $client) }}"
                                                    class="block truncate text-xs text-[#57544D] hover:text-[#141413] hover:underline underline-offset-2"
                                                >
                                                    {{ $client->name }}
                                                </a>
                                            @elseif ($client)
                                                <p class="truncate text-xs text-[#57544D]">
                                                    {{ $client->name }} (archived)
                                                </p>
                                            @else
                                                <p class="truncate text-xs text-[#57544D]">Unassigned client</p>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-status-badge :status="$project->status" />
                                            @if ($isTrashView)
                                                <span class="inline-flex items-center rounded-full border border-[#E6E3DC] bg-[#EFECE5] px-2 py-0.5 text-[11px] font-medium text-[#57544D]">
                                                    Trashed
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2.5" aria-label="Completion progress {{ $progressValue }} percent">
                                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-[#EFECE5]">
                                                <div
                                                    class="h-full rounded-full {{ $progressValue === 100 ? 'bg-[#16A34A]' : 'bg-[#D95D39]' }}"
                                                    style="width: {{ $progressValue }}%"
                                                ></div>
                                            </div>
                                            <span class="w-10 text-right font-tabular text-xs font-medium text-[#141413]">
                                                {{ $progressValue }}%
                                            </span>
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-tabular text-xs font-medium text-[#141413]">
                                                {{ $project->deadline?->format('d M Y') ?? '-' }}
                                            </span>
                                            @if (! $isTrashView && $project->is_overdue)
                                                <x-status-badge :overdue="true" />
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <span class="font-tabular text-xs font-medium text-[#141413]">
                                            {{ $project->formatted_budget }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        @if ($isTrashView)
                                            @can('restore', $project)
                                                <form method="POST" action="{{ route('projects.restore', $project) }}" class="inline-flex">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button
                                                        type="submit"
                                                        aria-label="Restore project"
                                                        title="Restore project"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#57544D] hover:border-[#141413] hover:bg-[#EFECE5] hover:text-[#141413] transition-colors duration-150"
                                                    >
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                                                            <path d="M3 3v5h5" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endcan
                                        @else
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <a
                                                    href="{{ route('projects.show', $project) }}"
                                                    aria-label="View project"
                                                    title="View project"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#E6E3DC] bg-white text-[#57544D] hover:border-[#141413] hover:bg-[#EFECE5] hover:text-[#141413] transition-colors duration-150"
                                                >
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                        <circle cx="12" cy="12" r="3" />
                                                    </svg>
                                                </a>

                                                @can('update', $project)
                                                    <button
                                                        type="button"
                                                        @click="openEdit(@js($editPayload))"
                                                        aria-label="Edit project"
                                                        title="Edit project"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#57544D] hover:border-[#141413] hover:bg-[#EFECE5] hover:text-[#141413] transition-colors duration-150"
                                                    >
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M12 20h9" />
                                                            <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                        </svg>
                                                    </button>
                                                @endcan

                                                @can('delete', $project)
                                                    <button
                                                        type="button"
                                                        @click="$dispatch('open-confirm-modal', {
                                                            title: 'Move project to trash?',
                                                            message: @js("Project \"{$project->name}\" will be moved to trash. Admins can restore it later."),
                                                            action: @js(route('projects.destroy', $project)),
                                                            method: 'DELETE',
                                                            confirmLabel: 'Move to trash',
                                                            tone: 'danger'
                                                        })"
                                                        aria-label="Move project to trash"
                                                        title="Move to trash"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#FECACA] bg-white text-[#991B1B] hover:border-[#991B1B] hover:bg-[#FEE2E2] transition-colors duration-150"
                                                    >
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M3 6h18" />
                                                            <path d="M8 6V4h8v2" />
                                                            <path d="M19 6l-1 14H6L5 6" />
                                                        </svg>
                                                    </button>
                                                @endcan
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:hidden">
                @foreach ($projects as $project)
                    @php
                        $progressValue = max(0, min(100, (int) $project->progress));
                        $client = $project->client;
                        $clientIsTrashed = $client?->trashed() ?? false;
                        $editPayload = [
                            'updateUrl' => route('projects.update', $project),
                            'client_id' => $project->client_id,
                            'clientName' => $client?->name ?? '',
                            'clientTrashed' => $clientIsTrashed,
                            'name' => $project->name,
                            'status' => $project->status->value,
                            'deadline' => $project->deadline?->format('Y-m-d') ?? '',
                            'budget' => $project->budget !== null ? (string) $project->budget : '',
                            'progress' => $progressValue,
                            'description' => $project->description ?? '',
                        ];
                    @endphp
                    <article class="studio-card flex min-w-0 flex-col justify-between space-y-4 rounded-xl p-5">
                        <div class="space-y-4 min-w-0">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    @if ($isTrashView)
                                        <h2 class="truncate font-display text-base font-semibold tracking-[-0.02em] text-[#141413]">
                                            {{ $project->name }}
                                        </h2>
                                    @else
                                        <h2 class="min-w-0">
                                            <a
                                                href="{{ route('projects.show', $project) }}"
                                                class="block truncate font-display text-base font-semibold tracking-[-0.02em] text-[#141413] hover:text-[#BA4827]"
                                            >
                                                {{ $project->name }}
                                            </a>
                                        </h2>
                                    @endif

                                    @if ($client && ! $clientIsTrashed)
                                        <a
                                            href="{{ route('clients.show', $client) }}"
                                            class="block truncate text-xs text-[#57544D] hover:text-[#141413] hover:underline underline-offset-2"
                                        >
                                            {{ $client->name }}
                                        </a>
                                    @elseif ($client)
                                        <p class="truncate text-xs text-[#57544D]">
                                            {{ $client->name }} (archived)
                                        </p>
                                    @else
                                        <p class="truncate text-xs text-[#57544D]">Unassigned client</p>
                                    @endif
                                </div>

                                <x-status-badge :status="$project->status" />
                            </div>

                            <div class="space-y-1.5" aria-label="Completion progress {{ $progressValue }} percent">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">Progress</span>
                                    <span class="font-tabular font-semibold text-[#141413]">{{ $progressValue }}%</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-[#EFECE5]">
                                    <div
                                        class="h-full rounded-full {{ $progressValue === 100 ? 'bg-[#16A34A]' : 'bg-[#D95D39]' }}"
                                        style="width: {{ $progressValue }}%"
                                    ></div>
                                </div>
                            </div>

                            <dl class="grid grid-cols-2 gap-4 border-t border-[#E6E3DC] pt-3.5 text-xs">
                                <div class="min-w-0 space-y-1">
                                    <dt class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">Deadline</dt>
                                    <dd class="flex flex-wrap items-center gap-1.5 font-tabular font-medium text-[#141413]">
                                        <span>{{ $project->deadline?->format('d M Y') ?? '-' }}</span>
                                        @if (! $isTrashView && $project->is_overdue)
                                            <x-status-badge :overdue="true" />
                                        @endif
                                    </dd>
                                </div>
                                <div class="min-w-0 space-y-1 text-right">
                                    <dt class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">Budget</dt>
                                    <dd class="truncate font-tabular font-medium text-[#141413]">
                                        {{ $project->formatted_budget }}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-[#E6E3DC] pt-3.5">
                            @if ($isTrashView)
                                @can('restore', $project)
                                    <form method="POST" action="{{ route('projects.restore', $project) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            aria-label="Restore project"
                                            title="Restore project"
                                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#57544D] hover:border-[#141413] hover:bg-[#EFECE5] hover:text-[#141413] transition-colors duration-150"
                                        >
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                                                <path d="M3 3v5h5" />
                                            </svg>
                                        </button>
                                    </form>
                                @endcan
                            @else
                                <a
                                    href="{{ route('projects.show', $project) }}"
                                    aria-label="View project"
                                    title="View project"
                                    class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#E6E3DC] bg-white text-[#57544D] hover:border-[#141413] hover:bg-[#EFECE5] hover:text-[#141413] transition-colors duration-150"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </a>

                                @can('update', $project)
                                    <button
                                        type="button"
                                        @click="openEdit(@js($editPayload))"
                                        aria-label="Edit project"
                                        title="Edit project"
                                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#57544D] hover:border-[#141413] hover:bg-[#EFECE5] hover:text-[#141413] transition-colors duration-150"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 20h9" />
                                            <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                        </svg>
                                    </button>
                                @endcan

                                @can('delete', $project)
                                    <button
                                        type="button"
                                        @click="$dispatch('open-confirm-modal', {
                                            title: 'Move project to trash?',
                                            message: @js("Project \"{$project->name}\" will be moved to trash. Admins can restore it later."),
                                            action: @js(route('projects.destroy', $project)),
                                            method: 'DELETE',
                                            confirmLabel: 'Move to trash',
                                            tone: 'danger'
                                        })"
                                        aria-label="Move project to trash"
                                        title="Move to trash"
                                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#FECACA] bg-white text-[#991B1B] hover:border-[#991B1B] hover:bg-[#FEE2E2] transition-colors duration-150"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 6h18" />
                                            <path d="M8 6V4h8v2" />
                                            <path d="M19 6l-1 14H6L5 6" />
                                        </svg>
                                    </button>
                                @endcan
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($projects->hasPages())
                <div class="studio-card rounded-xl px-5 py-3.5 sm:px-6">
                    {{ $projects->links() }}
                </div>
            @endif
        @endif

        @can('create', \App\Models\Project::class)
            <x-modal
                name="create-project"
                title="New project"
                maxWidth="max-w-xl"
                :openOnError="$createModalHasErrors"
            >
                <form
                    id="create-project-form"
                    method="POST"
                    action="{{ route('projects.store') }}"
                    class="space-y-5"
                >
                    @csrf
                    <input type="hidden" name="_modal" value="create-project">

                    @include('projects._form', [
                        'project' => null,
                        'clients' => $clients,
                        'statuses' => $statuses,
                        'selectedClientId' => null,
                        'sliderId' => 'create-project-progress',
                        'idPrefix' => 'create-project',
                        'alpineModel' => null,
                        'showErrors' => old('_modal') === 'create-project',
                    ])
                </form>

                <x-slot:footer>
                    <button
                        type="button"
                        @click="$dispatch('close-modal', 'create-project')"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white px-4 text-sm font-medium text-[#141413] hover:bg-[#EFECE5] transition-colors duration-150"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        form="create-project-form"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#141413] px-5 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors duration-150"
                    >
                        Create project
                    </button>
                </x-slot:footer>
            </x-modal>
        @endcan

        @if (! $isTrashView && ($editModalHasErrors || $projects->contains(fn (\App\Models\Project $project): bool => auth()->user()?->can('update', $project) ?? false)))
            <x-modal
                name="edit-project"
                title="Edit project"
                maxWidth="max-w-xl"
                :openOnError="$editModalHasErrors"
            >
                <form
                    id="edit-project-form"
                    method="POST"
                    :action="editingProject.updateUrl"
                    class="space-y-5"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-project">
                    <input type="hidden" name="_edit_action" :value="editingProject.updateUrl">
                    <input type="hidden" name="_edit_client_name" :value="editingProject.clientName">
                    <input type="hidden" name="_edit_client_trashed" :value="editingProject.clientTrashed ? '1' : '0'">

                    @include('projects._form', [
                        'project' => null,
                        'clients' => $clients,
                        'statuses' => $statuses,
                        'selectedClientId' => null,
                        'sliderId' => 'edit-project-progress',
                        'idPrefix' => 'edit-project',
                        'alpineModel' => 'editingProject',
                        'showErrors' => old('_modal') === 'edit-project',
                    ])
                </form>

                <x-slot:footer>
                    <button
                        type="button"
                        @click="$dispatch('close-modal', 'edit-project')"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white px-4 text-sm font-medium text-[#141413] hover:bg-[#EFECE5] transition-colors duration-150"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        form="edit-project-form"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#141413] px-5 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors duration-150"
                    >
                        Save changes
                    </button>
                </x-slot:footer>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
