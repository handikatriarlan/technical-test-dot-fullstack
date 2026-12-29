@php
    $totalProjects = (int) ($stats['total_projects'] ?? 0);
    $overdueCount = (int) ($stats['overdue_projects'] ?? 0);
    $activeBudgetFormatted = 'Rp '.number_format((float) ($stats['active_budget'] ?? 0), 0, ',', '.');
    $statusDistribution = $stats['status_distribution'] ?? [];

    $actionMeta = [
        'created' => ['label' => 'Created', 'classes' => 'border-[#BBF7D0] bg-[#DCFCE7] text-[#166534]'],
        'updated' => ['label' => 'Updated', 'classes' => 'border-[#E6E3DC] bg-[#EFECE5] text-[#141413]'],
        'status_changed' => ['label' => 'Status', 'classes' => 'border-[#BAE6FD] bg-[#E0F2FE] text-[#075985]'],
        'deleted' => ['label' => 'Archived', 'classes' => 'border-[#FECACA] bg-[#FEE2E2] text-[#991B1B]'],
        'restored' => ['label' => 'Restored', 'classes' => 'border-[#FDE68A] bg-[#FEF3C7] text-[#92400E]'],
    ];
@endphp

<x-layouts.app title="Dashboard">
    <x-slot:actions>
        <button
            type="button"
            @click="$dispatch('open-modal', 'create-project')"
            class="inline-flex h-11 sm:h-10 items-center gap-2 rounded-lg bg-[#141413] px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors duration-150 whitespace-nowrap"
        >
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14" />
                <path d="M5 12h14" />
            </svg>
            <span class="hidden sm:inline">New project</span>
            <span class="sm:hidden">New</span>
        </button>
    </x-slot:actions>

    <div class="space-y-8">
        <section aria-label="Workspace metrics" class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
            <a
                href="{{ route('clients.index') }}"
                class="studio-card studio-card-interactive group flex flex-col justify-between rounded-xl p-6 sm:p-7 min-w-0"
            >
                <div class="flex items-center justify-between gap-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">Total clients</p>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#E6E3DC] bg-[#F6F5F1] text-[#141413]" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                        </svg>
                    </span>
                </div>
                <div class="mt-5">
                    <p class="font-tabular text-3xl font-bold tracking-[-0.025em] text-[#141413]">
                        {{ $stats['total_clients'] }}
                    </p>
                    <p class="mt-1.5 text-xs text-[#57544D] group-hover:text-[#141413] transition-colors">
                        Client directory
                    </p>
                </div>
            </a>

            <a
                href="{{ route('projects.index', ['status' => 'in_progress']) }}"
                class="studio-card studio-card-interactive group flex flex-col justify-between rounded-xl p-6 sm:p-7 min-w-0"
            >
                <div class="flex items-center justify-between gap-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">Active projects</p>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#BAE6FD] bg-[#E0F2FE] text-[#075985]" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9" stroke-opacity="0.35" />
                            <path d="M12 3a9 9 0 0 1 9 9" />
                        </svg>
                    </span>
                </div>
                <div class="mt-5">
                    <p class="font-tabular text-3xl font-bold tracking-[-0.025em] text-[#141413]">
                        {{ $stats['active_projects'] }}
                    </p>
                    <p class="mt-1.5 truncate font-tabular text-xs text-[#57544D]" title="{{ $activeBudgetFormatted }}">
                        {{ $activeBudgetFormatted }}
                    </p>
                </div>
            </a>

            <a
                href="{{ route('projects.index', ['status' => 'completed']) }}"
                class="studio-card studio-card-interactive group flex flex-col justify-between rounded-xl p-6 sm:p-7 min-w-0"
            >
                <div class="flex items-center justify-between gap-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">Completed</p>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#BBF7D0] bg-[#DCFCE7] text-[#166534]" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M8.5 12.2l2.3 2.3 4.7-4.8" />
                        </svg>
                    </span>
                </div>
                <div class="mt-5">
                    <p class="font-tabular text-3xl font-bold tracking-[-0.025em] text-[#141413]">
                        {{ $stats['completed_projects'] }}
                    </p>
                    <p class="mt-1.5 font-tabular text-xs text-[#57544D]">
                        {{ $stats['completed_projects'] }} / {{ $totalProjects }} done
                    </p>
                </div>
            </a>

            <a
                href="{{ route('projects.index', ['overdue' => 1]) }}"
                @class([
                    'studio-card-interactive group flex flex-col justify-between rounded-xl border p-6 sm:p-7 min-w-0',
                    'border-[#FECACA] bg-[#FEF2F2] hover:border-[#F87171]' => $overdueCount > 0,
                    'studio-card' => $overdueCount === 0,
                ])
            >
                <div class="flex items-center justify-between gap-3">
                    <p @class([
                        'text-[11px] font-semibold uppercase tracking-[0.07em]',
                        'text-[#991B1B]' => $overdueCount > 0,
                        'text-[#57544D]' => $overdueCount === 0,
                    ])>
                        Overdue
                    </p>
                    @if ($overdueCount > 0)
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#FECACA] bg-[#FEE2E2] text-[#991B1B]" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 9v4" />
                                <path d="M12 17h.01" />
                                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                            </svg>
                        </span>
                    @else
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#E6E3DC] bg-[#F6F5F1] text-[#57544D]" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 7v5l3 2" />
                            </svg>
                        </span>
                    @endif
                </div>
                <div class="mt-5">
                    <p @class([
                        'font-tabular text-3xl font-bold tracking-[-0.025em]',
                        'text-[#991B1B]' => $overdueCount > 0,
                        'text-[#141413]' => $overdueCount === 0,
                    ])>
                        {{ $overdueCount }}
                    </p>
                    <p @class([
                        'mt-1.5 text-xs font-medium',
                        'text-[#991B1B]' => $overdueCount > 0,
                        'text-[#57544D]' => $overdueCount === 0,
                    ])>
                        {{ $overdueCount > 0 ? 'Action needed' : 'On track' }}
                    </p>
                </div>
            </a>
        </section>

        <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="studio-card min-w-0 rounded-xl lg:col-span-7 flex flex-col overflow-hidden">
                <div class="flex items-center justify-between gap-4 border-b border-[#E6E3DC] px-6 py-5">
                    <h2 class="font-display text-lg font-bold tracking-[-0.02em] text-[#141413]">
                        Upcoming deadlines
                    </h2>
                    <a
                        href="{{ route('projects.index') }}"
                        aria-label="View all projects"
                        title="View all projects"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#E6E3DC] bg-white text-[#57544D] hover:border-[#C9C4B8] hover:bg-[#FAF9F6] hover:text-[#141413] transition-colors duration-150"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14" />
                            <path d="M13 6l6 6-6 6" />
                        </svg>
                    </a>
                </div>

                @if ($upcomingDeadlines->isEmpty())
                    <div class="p-6">
                        <x-empty-state
                            title="No open deadlines"
                            description="All tracked projects are completed."
                        >
                            <button
                                type="button"
                                @click="$dispatch('open-modal', 'create-project')"
                                class="inline-flex h-10 items-center rounded-lg bg-[#141413] px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors duration-150"
                            >
                                New project
                            </button>
                        </x-empty-state>
                    </div>
                @else
                    <ul class="divide-y divide-[#E6E3DC]" role="list">
                        @foreach ($upcomingDeadlines as $deadlineProject)
                            <li class="px-6 py-4 hover:bg-[#FAF9F6] transition-colors">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <a
                                            href="{{ route('projects.show', $deadlineProject) }}"
                                            class="block truncate text-sm font-semibold text-[#141413] hover:text-[#BA4827] transition-colors"
                                        >
                                            {{ $deadlineProject->name }}
                                        </a>
                                        <p class="truncate text-xs text-[#57544D]">
                                            {{ $deadlineProject->client?->name ?? 'Unassigned' }}
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-3 sm:shrink-0 sm:gap-4">
                                        <div class="flex w-28 items-center gap-2.5" aria-label="Progress {{ $deadlineProject->progress }} percent">
                                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-[#EFECE5]">
                                                <div
                                                    class="h-full rounded-full {{ $deadlineProject->is_overdue ? 'bg-[#DC2626]' : 'bg-[#D95D39]' }}"
                                                    style="width: {{ max(0, min(100, (int) $deadlineProject->progress)) }}%"
                                                ></div>
                                            </div>
                                            <span class="w-9 text-right font-tabular text-xs font-medium text-[#141413]">
                                                {{ $deadlineProject->progress }}%
                                            </span>
                                        </div>

                                        <div class="flex items-center gap-2.5 sm:w-44 sm:justify-end">
                                            <span class="font-tabular text-xs text-[#57544D] whitespace-nowrap">
                                                {{ $deadlineProject->deadline?->format('d M Y') ?? '-' }}
                                            </span>
                                            <x-status-badge
                                                :status="$deadlineProject->status"
                                                :overdue="$deadlineProject->is_overdue"
                                            />
                                        </div>

                                        <a
                                            href="{{ route('projects.show', $deadlineProject) }}"
                                            aria-label="View project"
                                            title="View project"
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-transparent text-[#57544D] hover:border-[#E6E3DC] hover:bg-white hover:text-[#141413] transition-colors duration-150"
                                        >
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                        </a>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="studio-card min-w-0 rounded-xl p-6 sm:p-7 lg:col-span-5 flex flex-col">
                <div class="mb-6">
                    <h2 class="font-display text-lg font-bold tracking-[-0.02em] text-[#141413]">
                        Status overview
                    </h2>
                </div>

                @if ($totalProjects === 0)
                    <div class="my-auto py-10 text-center">
                        <p class="text-sm font-medium text-[#141413]">No projects yet</p>
                    </div>
                @else
                    <div class="relative mx-auto h-52 w-full max-w-[232px]">
                        <canvas
                            id="project-status-chart"
                            role="img"
                            aria-label="Doughnut chart showing project distribution by status"
                        ></canvas>
                        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                            <span class="font-display font-tabular text-3xl font-bold tracking-[-0.025em] text-[#141413]">
                                {{ $totalProjects }}
                            </span>
                            <span class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">Total</span>
                        </div>
                    </div>

                    <dl class="mt-7 divide-y divide-[#E6E3DC] border-t border-[#E6E3DC]">
                        @foreach ($statusDistribution as $segment)
                            @php
                                $count = (int) ($segment['count'] ?? 0);
                                $share = $totalProjects > 0 ? round(($count / $totalProjects) * 100) : 0;
                            @endphp
                            <div class="flex items-center justify-between gap-3 py-3 text-sm">
                                <dt class="flex items-center gap-2.5 min-w-0">
                                    <span
                                        class="h-2.5 w-2.5 shrink-0 rounded-full"
                                        style="background-color: {{ $segment['color'] }}"
                                        aria-hidden="true"
                                    ></span>
                                    <span class="truncate text-[#141413] font-medium">{{ $segment['label'] }}</span>
                                </dt>
                                <dd class="flex shrink-0 items-center gap-3 font-tabular text-xs">
                                    <span class="font-semibold text-[#141413]">{{ $count }}</span>
                                    <span class="w-10 text-right text-[#57544D]">{{ $share }}%</span>
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </section>

        <section class="studio-card min-w-0 rounded-xl overflow-hidden" aria-labelledby="recent-activity-heading">
            <div class="flex items-center justify-between gap-4 border-b border-[#E6E3DC] px-6 py-5">
                <h2 id="recent-activity-heading" class="font-display text-lg font-bold tracking-[-0.02em] text-[#141413]">
                    Recent activity
                </h2>
            </div>

            @if ($recentActivities->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-medium text-[#141413]">No recorded activity yet</p>
                </div>
            @else
                <ul class="divide-y divide-[#E6E3DC]" role="list">
                    @foreach ($recentActivities as $activity)
                        @php
                            $actorName = $activity->user?->name ?? 'System';
                            $actorInitials = collect(explode(' ', trim($actorName)))
                                ->filter()
                                ->take(2)
                                ->map(static fn (string $part): string => strtoupper(substr($part, 0, 1)))
                                ->implode('') ?: 'SY';
                            $badge = $actionMeta[$activity->action] ?? [
                                'label' => ucfirst(str_replace('_', ' ', (string) $activity->action)),
                                'classes' => 'border-[#E6E3DC] bg-[#EFECE5] text-[#141413]',
                            ];
                            $summary = $activity->description ?: $activity->subject_name;
                        @endphp
                        <li class="flex flex-col gap-2.5 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-center gap-3.5">
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#E6E3DC] bg-[#F6F5F1] font-tabular text-[11px] font-semibold text-[#141413]"
                                    aria-hidden="true"
                                >
                                    {{ $actorInitials }}
                                </span>

                                <div class="flex min-w-0 flex-1 flex-wrap items-center gap-x-2.5 gap-y-1 text-sm">
                                    <span class="font-semibold text-[#141413]">{{ $actorName }}</span>
                                    <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-medium {{ $badge['classes'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                    <span class="min-w-0 truncate text-[#57544D]">{{ $summary }}</span>
                                </div>
                            </div>

                            <time
                                datetime="{{ $activity->created_at?->toIso8601String() }}"
                                title="{{ $activity->created_at?->format('d M Y, H:i') }}"
                                class="pl-11 sm:pl-0 shrink-0 font-tabular text-xs text-[#57544D] whitespace-nowrap"
                            >
                                {{ $activity->created_at?->diffForHumans() ?? '-' }}
                            </time>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <x-modal
        name="create-project"
        title="New project"
        maxWidth="max-w-xl"
        :openOnError="$errors->any() && old('_modal') === 'create-project'"
    >
        <form
            id="dashboard-create-project-form"
            method="POST"
            action="{{ route('projects.store') }}"
        >
            @csrf
            <input type="hidden" name="_modal" value="create-project">
            <input type="hidden" name="_redirect" value="back">

            @include('projects._form', [
                'project' => null,
                'selectedClientId' => null,
                'clients' => $clients,
                'statuses' => $statuses,
                'sliderId' => 'dashboard-create-progress',
                'idPrefix' => 'dashboard-create',
                'showErrors' => old('_modal') === 'create-project',
            ])
        </form>

        <x-slot:footer>
            <button
                type="button"
                @click="$dispatch('close-modal', 'create-project')"
                class="inline-flex h-10 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white px-4 text-sm font-medium text-[#141413] hover:bg-[#EFECE5] transition-colors duration-150"
            >
                Cancel
            </button>
            <button
                type="submit"
                form="dashboard-create-project-form"
                class="inline-flex h-10 items-center justify-center rounded-lg bg-[#141413] px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors duration-150"
            >
                Create project
            </button>
        </x-slot:footer>
    </x-modal>

    @if ($totalProjects > 0)
        @push('scripts')
            <script>
                (function () {
                    const data = @json($statusDistribution);

                    function renderStatusChart() {
                        const canvas = document.getElementById('project-status-chart');
                        if (!canvas || !window.Chart) return;

                        if (canvas._dotTrackChart) {
                            canvas._dotTrackChart.destroy();
                        }

                        canvas._dotTrackChart = new window.Chart(canvas, {
                            type: 'doughnut',
                            data: {
                                labels: data.map((item) => item.label),
                                datasets: [{
                                    data: data.map((item) => item.count),
                                    backgroundColor: data.map((item) => item.color),
                                    borderColor: '#FFFFFF',
                                    borderWidth: 2,
                                    hoverOffset: 4,
                                }],
                            },
                            options: {
                                animation: false,
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '72%',
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        backgroundColor: '#141413',
                                        titleColor: '#F6F5F1',
                                        bodyColor: '#F6F5F1',
                                        padding: 10,
                                        cornerRadius: 8,
                                        displayColors: true,
                                    },
                                },
                            },
                        });
                    }

                    if (document.readyState === 'complete') {
                        renderStatusChart();
                    } else {
                        window.addEventListener('load', renderStatusChart, { once: true });
                    }
                })();
            </script>
        @endpush
    @endif
</x-layouts.app>