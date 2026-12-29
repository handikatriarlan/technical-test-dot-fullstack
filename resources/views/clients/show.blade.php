@php
    $totalProjects = (int) ($clientStats['total_projects'] ?? $client->projects_count ?? 0);
    $activeProjects = (int) ($clientStats['active_projects'] ?? 0);
    $completedProjects = (int) ($clientStats['completed_projects'] ?? 0);
    $totalBudgetFormatted = 'Rp '.number_format((float) ($clientStats['total_budget'] ?? 0), 0, ',', '.');

    $isEditClientError = $errors->any() && old('_modal') === 'edit-client';
    $isCreateProjectError = $errors->any() && old('_modal') === 'create-project';
    $isEditProjectError = $errors->any() && old('_modal') === 'edit-project';

    $canUpdateClient = auth()->user()?->can('update', $client) ?? false;
    $canDeleteClient = auth()->user()?->can('delete', $client) ?? false;
    $canCreateProject = auth()->user()?->can('create', \App\Models\Project::class) ?? false;
    $canEditProjects = $projects->contains(fn ($project): bool => auth()->user()?->can('update', $project) ?? false) || $isEditProjectError;

    $deleteModalPayload = $canDeleteClient ? [
        'title' => 'Move client to trash?',
        'message' => 'Move '.$client->name.' to trash. Linked projects remain visible and you can restore this client later.',
        'action' => route('clients.destroy', $client),
        'method' => 'DELETE',
        'confirmLabel' => 'Move to trash',
        'tone' => 'danger',
    ] : null;

    $projectPayloads = [];

    if ($canEditProjects) {
        foreach ($projects as $rowProject) {
            if (auth()->user()?->can('update', $rowProject)) {
                $projectPayloads[$rowProject->id] = [
                    'id' => $rowProject->id,
                    'client_id' => (string) $rowProject->client_id,
                    'clientName' => $client->name,
                    'clientTrashed' => (bool) $client->trashed(),
                    'name' => $rowProject->name,
                    'status' => $rowProject->status->value,
                    'deadline' => $rowProject->deadline?->format('Y-m-d') ?? '',
                    'budget' => $rowProject->budget !== null ? (string) $rowProject->budget : '',
                    'progress' => (int) $rowProject->progress,
                    'description' => $rowProject->description ?? '',
                    'updateUrl' => route('projects.update', $rowProject),
                ];
            }
        }
    }

    $initialEditingProject = [
        'updateUrl' => $isEditProjectError ? (string) old('_edit_action', '') : '',
        'client_id' => $isEditProjectError ? (string) old('client_id', '') : '',
        'clientName' => $client->name,
        'clientTrashed' => (bool) $client->trashed(),
        'name' => $isEditProjectError ? (string) old('name', '') : '',
        'status' => $isEditProjectError ? (string) old('status', \App\Enums\ProjectStatus::Pending->value) : \App\Enums\ProjectStatus::Pending->value,
        'deadline' => $isEditProjectError ? (string) old('deadline', '') : '',
        'budget' => $isEditProjectError ? (string) old('budget', '') : '',
        'progress' => $isEditProjectError ? (int) old('progress', 0) : 0,
        'description' => $isEditProjectError ? (string) old('description', '') : '',
    ];
@endphp

<x-layouts.app
    :title="$client->name"
    :breadcrumbs="[
        ['label' => 'Clients', 'href' => route('clients.index')],
        ['label' => $client->name, 'href' => null],
    ]"
>
    <x-slot:actions>
        @can('create', \App\Models\Project::class)
            <button
                type="button"
                @click="$dispatch('open-modal', 'create-project')"
                aria-label="New project"
                class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-[#141413] px-3.5 sm:px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors duration-150 whitespace-nowrap"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M12 5v14" />
                    <path d="M5 12h14" />
                </svg>
                <span class="hidden sm:inline">New project</span>
                <span class="sm:hidden">New</span>
            </button>
        @endcan

        @can('update', $client)
            <button
                type="button"
                @click="$dispatch('open-modal', 'edit-client')"
                aria-label="Edit client"
                title="Edit client"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#141413] hover:bg-[#EFECE5] transition-colors duration-150"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20h9" />
                    <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z" />
                </svg>
            </button>
        @endcan

        @can('delete', $client)
            <div x-data="{ modal: @js($deleteModalPayload) }" class="inline-flex">
                <button
                    type="button"
                    @click="$dispatch('open-confirm-modal', modal)"
                    aria-label="Move client to trash"
                    title="Move to trash"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-[#FECACA] bg-white text-[#991B1B] hover:bg-[#FEF2F2] transition-colors duration-150"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 6h18" />
                        <path d="M8 6V4h8v2" />
                        <path d="M19 6l-1 14H6L5 6" />
                    </svg>
                </button>
            </div>
        @endcan
    </x-slot:actions>

    <div
        @if ($canEditProjects)
            x-data="{
                projectPayloads: @js($projectPayloads),
                editingProject: @js($initialEditingProject),
                openEditProject(id) {
                    const record = this.projectPayloads[id];
                    if (!record) return;
                    this.editingProject = {
                        updateUrl: record.updateUrl,
                        client_id: String(record.client_id),
                        clientName: record.clientName,
                        clientTrashed: Boolean(record.clientTrashed),
                        name: record.name,
                        status: record.status,
                        deadline: record.deadline,
                        budget: record.budget,
                        progress: Number(record.progress),
                        description: record.description,
                    };
                    this.$dispatch('set-progress', {
                        id: 'client-edit-project-progress',
                        value: Number(record.progress),
                    });
                    this.$dispatch('open-modal', 'edit-project');
                }
            }"
        @endif
        class="space-y-8 min-w-0"
    >
        <section aria-label="Client overview" class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="studio-card min-w-0 rounded-xl p-6 sm:p-7 lg:col-span-7 flex flex-col justify-between">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E6E3DC] pb-4">
                    <h2 class="font-display text-lg font-semibold tracking-[-0.02em] text-[#141413]">
                        Client profile
                    </h2>
                    <span class="inline-flex items-center rounded-md border border-[#E6E3DC] bg-[#F6F5F1] px-2.5 py-1 font-tabular text-xs font-medium text-[#57544D]">
                        Added {{ $client->created_at?->format('d M Y') ?? '-' }}
                    </span>
                </div>

                <dl class="mt-4 divide-y divide-[#E6E3DC]">
                    <div class="grid grid-cols-1 gap-1 py-3.5 sm:grid-cols-3 sm:gap-4">
                        <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D] sm:pt-0.5">Email</dt>
                        <dd class="min-w-0 sm:col-span-2">
                            <a
                                href="mailto:{{ $client->email }}"
                                class="break-all text-sm font-medium text-[#141413] underline-offset-2 hover:text-[#BA4827] hover:underline"
                            >
                                {{ $client->email }}
                            </a>
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 gap-1 py-3.5 sm:grid-cols-3 sm:gap-4">
                        <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D] sm:pt-0.5">Phone</dt>
                        <dd class="font-tabular text-sm text-[#141413] sm:col-span-2">
                            @if (filled($client->phone))
                                <a
                                    href="tel:{{ preg_replace('/[^0-9+]/', '', $client->phone) }}"
                                    class="underline-offset-2 hover:text-[#BA4827] hover:underline"
                                >
                                    {{ $client->phone }}
                                </a>
                            @else
                                <span class="text-[#57544D]">-</span>
                            @endif
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 gap-1 py-3.5 sm:grid-cols-3 sm:gap-4">
                        <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D] sm:pt-0.5">Address</dt>
                        <dd class="text-sm text-[#141413] leading-relaxed sm:col-span-2">
                            @if (filled($client->company_address))
                                <p class="whitespace-pre-line">{{ $client->company_address }}</p>
                            @else
                                <span class="text-[#57544D]">-</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="grid grid-cols-2 gap-4 lg:col-span-5 min-w-0">
                <div class="studio-card min-w-0 rounded-xl p-6 flex flex-col justify-between">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">Total projects</p>
                    <p class="mt-3 font-tabular text-2xl sm:text-3xl font-semibold tracking-[-0.02em] text-[#141413]">
                        {{ $totalProjects }}
                    </p>
                </div>

                <div class="studio-card min-w-0 rounded-xl p-6 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">Active</p>
                        <span class="h-2 w-2 shrink-0 rounded-full bg-[#0284C7]" aria-hidden="true"></span>
                    </div>
                    <p class="mt-3 font-tabular text-2xl sm:text-3xl font-semibold tracking-[-0.02em] text-[#141413]">
                        {{ $activeProjects }}
                    </p>
                </div>

                <div class="studio-card min-w-0 rounded-xl p-6 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">Completed</p>
                        <span class="h-2 w-2 shrink-0 rounded-full bg-[#16A34A]" aria-hidden="true"></span>
                    </div>
                    <p class="mt-3 font-tabular text-2xl sm:text-3xl font-semibold tracking-[-0.02em] text-[#141413]">
                        {{ $completedProjects }}
                    </p>
                </div>

                <div class="studio-card min-w-0 rounded-xl p-6 flex flex-col justify-between">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">Total budget</p>
                    <p class="mt-3 break-words font-tabular text-base sm:text-lg xl:text-xl font-semibold tracking-[-0.02em] text-[#141413]" title="{{ $totalBudgetFormatted }}">
                        {{ $totalBudgetFormatted }}
                    </p>
                </div>
            </div>
        </section>

        <section aria-label="Client projects" class="space-y-4 min-w-0">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <h2 class="font-display text-xl font-semibold tracking-[-0.025em] text-[#141413]">
                        Projects
                    </h2>
                    <span class="inline-flex items-center rounded-md border border-[#E6E3DC] bg-[#EFECE5] px-2 py-0.5 font-tabular text-xs font-medium text-[#141413]">
                        {{ $totalProjects }}
                    </span>
                </div>
            </div>

            @if ($projects->isEmpty())
                <x-empty-state
                    title="No projects for this client"
                    description="Create a project to track deliverables, deadlines, and budgets."
                >
                    @can('create', \App\Models\Project::class)
                        <button
                            type="button"
                            @click="$dispatch('open-modal', 'create-project')"
                            class="inline-flex min-h-11 items-center rounded-lg bg-[#141413] px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors"
                        >
                            New project
                        </button>
                    @endcan
                </x-empty-state>
            @else
                <div class="hidden md:block studio-card rounded-xl overflow-hidden min-w-0">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#E6E3DC] text-left">
                            <thead class="bg-[#F6F5F1]">
                                <tr>
                                    <th scope="col" class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">
                                        Project
                                    </th>
                                    <th scope="col" class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">
                                        Status
                                    </th>
                                    <th scope="col" class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">
                                        Progress
                                    </th>
                                    <th scope="col" class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">
                                        Deadline
                                    </th>
                                    <th scope="col" class="px-6 py-3.5 text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">
                                        Budget
                                    </th>
                                    <th scope="col" class="px-6 py-3.5 text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E6E3DC] bg-white">
                                @foreach ($projects as $project)
                                    @php
                                        $barColor = $project->status === \App\Enums\ProjectStatus::Completed
                                            ? 'bg-[#16A34A]'
                                            : ($project->is_overdue ? 'bg-[#DC2626]' : 'bg-[#D95D39]');
                                    @endphp
                                    <tr class="hover:bg-[#F6F5F1]/60 transition-colors duration-150">
                                        <td class="px-6 py-4 align-middle max-w-[260px]">
                                            <a
                                                href="{{ route('projects.show', $project) }}"
                                                class="block truncate text-sm font-semibold text-[#141413] hover:text-[#BA4827] transition-colors"
                                            >
                                                {{ $project->name }}
                                            </a>
                                        </td>

                                        <td class="px-6 py-4 align-middle whitespace-nowrap">
                                            <x-status-badge :status="$project->status" />
                                        </td>

                                        <td class="px-6 py-4 align-middle whitespace-nowrap">
                                            <div class="flex items-center gap-2.5 min-w-[120px]">
                                                <div class="h-1.5 flex-1 rounded-full bg-[#EFECE5] overflow-hidden" role="progressbar" aria-valuenow="{{ $project->progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $project->name }} progress">
                                                    <div class="h-full rounded-full {{ $barColor }}" style="width: {{ max(0, min(100, (int) $project->progress)) }}%"></div>
                                                </div>
                                                <span class="w-9 text-right font-tabular text-xs font-medium text-[#141413]">
                                                    {{ $project->progress }}%
                                                </span>
                                            </div>
                                        </td>

                                        <td class="px-6 py-4 align-middle whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <span class="font-tabular text-sm {{ $project->is_overdue ? 'font-medium text-[#991B1B]' : 'text-[#141413]' }}">
                                                    {{ $project->deadline?->format('d M Y') ?? '-' }}
                                                </span>
                                                @if ($project->is_overdue)
                                                    <x-status-badge :overdue="true" />
                                                @endif
                                            </div>
                                        </td>

                                        <td class="px-6 py-4 align-middle text-right font-tabular text-sm text-[#141413] whitespace-nowrap">
                                            {{ $project->formatted_budget }}
                                        </td>

                                        <td class="px-6 py-4 align-middle text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <a
                                                    href="{{ route('projects.show', $project) }}"
                                                    aria-label="View {{ $project->name }}"
                                                    title="View"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#E6E3DC] bg-[#F6F5F1] text-[#141413] hover:border-[#C9C4B8] hover:bg-[#EFECE5] transition-colors duration-150"
                                                >
                                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                        <circle cx="12" cy="12" r="3" />
                                                    </svg>
                                                </a>

                                                @can('update', $project)
                                                    <button
                                                        type="button"
                                                        @click="openEditProject({{ $project->id }})"
                                                        aria-label="Edit {{ $project->name }}"
                                                        title="Edit"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#141413] hover:bg-[#EFECE5] transition-colors duration-150"
                                                    >
                                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M12 20h9" />
                                                            <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                        </svg>
                                                    </button>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="md:hidden space-y-4" role="list" aria-label="Client project cards">
                    @foreach ($projects as $project)
                        @php
                            $barColor = $project->status === \App\Enums\ProjectStatus::Completed
                                ? 'bg-[#16A34A]'
                                : ($project->is_overdue ? 'bg-[#DC2626]' : 'bg-[#D95D39]');
                        @endphp
                        <article role="listitem" class="studio-card rounded-xl p-5 min-w-0 space-y-4">
                            <div class="flex items-start justify-between gap-2 min-w-0">
                                <h3 class="min-w-0 flex-1 truncate text-base font-semibold text-[#141413]">
                                    <a href="{{ route('projects.show', $project) }}" class="hover:text-[#BA4827] transition-colors">
                                        {{ $project->name }}
                                    </a>
                                </h3>
                                <x-status-badge :status="$project->status" class="shrink-0" />
                            </div>

                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">Progress</span>
                                    <span class="font-tabular font-medium text-[#141413]">{{ $project->progress }}%</span>
                                </div>
                                <div class="h-1.5 w-full rounded-full bg-[#EFECE5] overflow-hidden" role="progressbar" aria-valuenow="{{ $project->progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $project->name }} progress">
                                    <div class="h-full rounded-full {{ $barColor }}" style="width: {{ max(0, min(100, (int) $project->progress)) }}%"></div>
                                </div>
                            </div>

                            <dl class="grid grid-cols-2 gap-3 border-t border-[#E6E3DC] pt-3.5 text-xs">
                                <div class="space-y-1">
                                    <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">Deadline</dt>
                                    <dd class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-tabular text-sm {{ $project->is_overdue ? 'font-medium text-[#991B1B]' : 'text-[#141413]' }}">
                                            {{ $project->deadline?->format('d M Y') ?? '-' }}
                                        </span>
                                        @if ($project->is_overdue)
                                            <x-status-badge :overdue="true" />
                                        @endif
                                    </dd>
                                </div>
                                <div class="space-y-1 text-right">
                                    <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">Budget</dt>
                                    <dd class="font-tabular text-sm font-medium text-[#141413]">
                                        {{ $project->formatted_budget }}
                                    </dd>
                                </div>
                            </dl>

                            <div class="flex items-center justify-end gap-2 border-t border-[#E6E3DC] pt-3.5">
                                <a
                                    href="{{ route('projects.show', $project) }}"
                                    aria-label="View {{ $project->name }}"
                                    title="View"
                                    class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#E6E3DC] bg-[#F6F5F1] text-[#141413] hover:bg-[#EFECE5] transition-colors"
                                >
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </a>

                                @can('update', $project)
                                    <button
                                        type="button"
                                        @click="openEditProject({{ $project->id }})"
                                        aria-label="Edit {{ $project->name }}"
                                        title="Edit"
                                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#141413] hover:bg-[#EFECE5] transition-colors"
                                    >
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 20h9" />
                                            <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                        </svg>
                                    </button>
                                @endcan
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($projects->hasPages())
                    <nav aria-label="Client projects pagination" class="studio-card rounded-xl px-5 py-3.5">
                        {{ $projects->links() }}
                    </nav>
                @endif
            @endif
        </section>

        @if ($canUpdateClient)
            <x-modal
                name="edit-client"
                title="Edit client"
                maxWidth="max-w-lg"
                :openOnError="$isEditClientError"
            >
                <form
                    id="show-edit-client-form"
                    method="POST"
                    action="{{ route('clients.update', $client) }}"
                    class="space-y-5"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_redirect" value="back">
                    <input type="hidden" name="_modal" value="edit-client">

                    @include('clients._form', [
                        'client' => $client,
                        'prefix' => 'show-edit-client-',
                        'showErrors' => $isEditClientError,
                    ])
                </form>

                <x-slot:footer>
                    <button
                        type="button"
                        @click="$dispatch('close-modal', 'edit-client')"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white px-4 text-sm font-medium text-[#141413] hover:bg-[#EFECE5] transition-colors"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        form="show-edit-client-form"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#141413] px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors"
                    >
                        Save changes
                    </button>
                </x-slot:footer>
            </x-modal>
        @endif

        @if ($canCreateProject)
            <x-modal
                name="create-project"
                title="New project"
                maxWidth="max-w-2xl"
                :openOnError="$isCreateProjectError"
            >
                <form
                    id="client-create-project-form"
                    method="POST"
                    action="{{ route('projects.store') }}"
                    class="space-y-5"
                >
                    @csrf
                    <input type="hidden" name="_redirect" value="back">
                    <input type="hidden" name="_modal" value="create-project">

                    @include('projects._form', [
                        'project' => null,
                        'selectedClientId' => $client->id,
                        'clients' => $clients,
                        'statuses' => $statuses,
                        'sliderId' => 'client-create-project-progress',
                        'idPrefix' => 'client-create-project',
                        'showErrors' => $isCreateProjectError,
                    ])
                </form>

                <x-slot:footer>
                    <button
                        type="button"
                        @click="$dispatch('close-modal', 'create-project')"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white px-4 text-sm font-medium text-[#141413] hover:bg-[#EFECE5] transition-colors"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        form="client-create-project-form"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#141413] px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors"
                    >
                        Create project
                    </button>
                </x-slot:footer>
            </x-modal>
        @endif

        @if ($canEditProjects)
            <x-modal
                name="edit-project"
                title="Edit project"
                maxWidth="max-w-2xl"
                :openOnError="$isEditProjectError"
            >
                <form
                    id="client-edit-project-form"
                    :action="editingProject.updateUrl"
                    method="POST"
                    class="space-y-5"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_redirect" value="back">
                    <input type="hidden" name="_modal" value="edit-project">
                    <input type="hidden" name="_edit_action" :value="editingProject.updateUrl">

                    @include('projects._form', [
                        'project' => null,
                        'clients' => $clients,
                        'statuses' => $statuses,
                        'sliderId' => 'client-edit-project-progress',
                        'idPrefix' => 'client-edit-project',
                        'alpineModel' => 'editingProject',
                        'showErrors' => $isEditProjectError,
                    ])
                </form>

                <x-slot:footer>
                    <button
                        type="button"
                        @click="$dispatch('close-modal', 'edit-project')"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white px-4 text-sm font-medium text-[#141413] hover:bg-[#EFECE5] transition-colors"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        form="client-edit-project-form"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#141413] px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors"
                    >
                        Save changes
                    </button>
                </x-slot:footer>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
