@php
    $progressValue = max(0, min(100, (int) $project->progress));
    $client = $project->client;
    $clientIsTrashed = $client?->trashed() ?? false;
    $milestones = [0, 25, 50, 75, 100];
    $editModalHasErrors = $errors->any() && old('_modal') === 'edit-project';

    $deadlineNote = null;

    if ($project->deadline !== null && $project->status !== \App\Enums\ProjectStatus::Completed) {
        $daysDiff = (int) today()->diffInDays($project->deadline, false);

        if ($daysDiff < 0) {
            $daysAgo = abs($daysDiff);
            $deadlineNote = $daysAgo === 1 ? '1 day overdue' : "{$daysAgo} days overdue";
        } elseif ($daysDiff === 0) {
            $deadlineNote = 'Due today';
        } else {
            $deadlineNote = $daysDiff === 1 ? 'Due tomorrow' : "Due in {$daysDiff} days";
        }
    }
@endphp

<x-layouts.app
    :title="$project->name"
    :breadcrumbs="[
        ['label' => 'Projects', 'href' => route('projects.index')],
        ['label' => $project->name, 'href' => null],
    ]"
>
    <x-slot:actions>
        @can('update', $project)
            <button
                type="button"
                @click="$dispatch('open-modal', 'edit-project')"
                aria-label="Edit project"
                title="Edit project"
                class="inline-flex h-11 w-11 sm:h-10 sm:w-10 items-center justify-center rounded-lg bg-[#141413] text-[#F6F5F1] hover:bg-[#2A2927] transition-colors duration-150"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
                class="inline-flex h-11 w-11 sm:h-10 sm:w-10 items-center justify-center rounded-lg border border-[#FECACA] bg-white text-[#991B1B] hover:border-[#991B1B] hover:bg-[#FEE2E2] transition-colors duration-150"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 6h18" />
                    <path d="M8 6V4h8v2" />
                    <path d="M19 6l-1 14H6L5 6" />
                </svg>
            </button>
        @endcan
    </x-slot:actions>

    <div class="space-y-8">
        <div class="grid grid-cols-1 gap-7 lg:grid-cols-12">
            <div class="min-w-0 space-y-7 lg:col-span-8">
                <section class="studio-card rounded-xl p-6 sm:p-7 space-y-6" aria-labelledby="project-summary-heading">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 id="project-summary-heading" class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">
                            Progress
                        </h2>

                        <div class="flex flex-wrap items-center gap-2">
                            <x-status-badge :status="$project->status" />
                            @if ($project->is_overdue)
                                <x-status-badge :overdue="true" />
                            @endif
                        </div>
                    </div>

                    @if ($project->is_overdue)
                        <div class="flex items-start gap-2.5 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B]" role="status">
                            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 8v4" />
                                <path d="M12 16h.01" />
                            </svg>
                            <p>
                                Past deadline
                                <span class="font-tabular font-semibold">{{ $project->deadline?->format('d M Y') }}</span>
                            </p>
                        </div>
                    @endif

                    <div class="space-y-3.5">
                        <div class="flex items-end justify-between gap-3">
                            <span class="font-tabular text-4xl font-semibold tracking-[-0.03em] text-[#141413]">
                                {{ $progressValue }}%
                            </span>
                            @if ($deadlineNote)
                                <span class="text-xs font-medium {{ $project->is_overdue ? 'text-[#991B1B]' : 'text-[#57544D]' }}">
                                    {{ $deadlineNote }}
                                </span>
                            @endif
                        </div>

                        <div
                            class="h-3 w-full overflow-hidden rounded-full border border-[#E6E3DC] bg-[#EFECE5]"
                            role="progressbar"
                            aria-label="Project completion progress"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="{{ $progressValue }}"
                        >
                            <div
                                class="h-full rounded-full {{ $progressValue === 100 ? 'bg-[#16A34A]' : 'bg-[#D95D39]' }}"
                                style="width: {{ $progressValue }}%"
                            ></div>
                        </div>

                        <div class="flex items-center justify-between font-tabular text-xs text-[#57544D]" aria-hidden="true">
                            @foreach ($milestones as $milestone)
                                <span class="{{ $progressValue >= $milestone ? 'text-[#141413] font-medium' : '' }}">
                                    {{ $milestone }}%
                                </span>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section class="studio-card rounded-xl p-6 sm:p-7 space-y-4" aria-labelledby="project-description-heading">
                    <h2 id="project-description-heading" class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">
                        Description
                    </h2>

                    @if (filled($project->description))
                        <div class="text-sm leading-relaxed text-[#141413] whitespace-pre-line break-words">{{ $project->description }}</div>
                    @else
                        <div class="rounded-lg border border-dashed border-[#C9C4B8] bg-[#F6F5F1] px-5 py-7 text-sm text-[#57544D]">
                            <p>No description yet.</p>
                            @can('update', $project)
                                <button
                                    type="button"
                                    @click="$dispatch('open-modal', 'edit-project')"
                                    class="mt-2 inline-flex font-medium text-[#BA4827] hover:underline underline-offset-2"
                                >
                                    Add description
                                </button>
                            @endcan
                        </div>
                    @endif
                </section>
            </div>

            <aside class="min-w-0 space-y-7 lg:col-span-4" aria-label="Project metadata">
                <section class="studio-card rounded-xl p-6 sm:p-7 space-y-5">
                    <h2 class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">
                        Details
                    </h2>

                    <dl class="divide-y divide-[#E6E3DC] text-sm">
                        <div class="py-3.5 first:pt-0 space-y-1.5">
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">Client</dt>
                            <dd class="min-w-0 space-y-0.5">
                                @if ($client && ! $clientIsTrashed)
                                    <a
                                        href="{{ route('clients.show', $client) }}"
                                        class="block truncate font-semibold text-[#141413] hover:text-[#BA4827] hover:underline underline-offset-2"
                                    >
                                        {{ $client->name }}
                                    </a>
                                @elseif ($client)
                                    <p class="truncate font-semibold text-[#141413]">
                                        {{ $client->name }}
                                        <span class="font-normal text-[#57544D]">(archived)</span>
                                    </p>
                                @else
                                    <p class="font-medium text-[#57544D]">Unassigned client</p>
                                @endif

                                @if (filled($client?->email))
                                    <a
                                        href="mailto:{{ $client->email }}"
                                        class="block truncate text-xs text-[#57544D] hover:text-[#141413] hover:underline underline-offset-2"
                                    >
                                        {{ $client->email }}
                                    </a>
                                @endif
                            </dd>
                        </div>

                        <div class="py-3.5 space-y-1.5">
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">Deadline</dt>
                            <dd class="space-y-0.5">
                                <p class="font-tabular font-semibold text-[#141413]">
                                    {{ $project->deadline?->format('d M Y') ?? '-' }}
                                </p>
                                @if ($deadlineNote)
                                    <p class="text-xs {{ $project->is_overdue ? 'font-medium text-[#991B1B]' : 'text-[#57544D]' }}">
                                        {{ $deadlineNote }}
                                    </p>
                                @elseif ($project->status === \App\Enums\ProjectStatus::Completed)
                                    <p class="text-xs text-[#166534]">Completed</p>
                                @endif
                            </dd>
                        </div>

                        <div class="py-3.5 space-y-1.5">
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">Budget</dt>
                            <dd class="font-tabular text-base font-semibold text-[#141413]">
                                {{ $project->formatted_budget }}
                            </dd>
                        </div>

                        <div class="py-3.5 space-y-1.5">
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">Created</dt>
                            <dd class="font-tabular text-xs font-medium text-[#141413]">
                                {{ $project->created_at?->format('d M Y, H:i') ?? '-' }}
                            </dd>
                        </div>

                        <div class="py-3.5 last:pb-0 space-y-1.5">
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#57544D]">Updated</dt>
                            <dd class="font-tabular text-xs font-medium text-[#141413]">
                                {{ $project->updated_at?->format('d M Y, H:i') ?? '-' }}
                            </dd>
                        </div>
                    </dl>
                </section>
            </aside>
        </div>

        @can('update', $project)
            <x-modal
                name="edit-project"
                title="Edit project"
                maxWidth="max-w-xl"
                :openOnError="$editModalHasErrors"
            >
                <form
                    id="show-edit-project-form"
                    method="POST"
                    action="{{ route('projects.update', $project) }}"
                    class="space-y-5"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_redirect" value="back">
                    <input type="hidden" name="_modal" value="edit-project">

                    @include('projects._form', [
                        'project' => $project,
                        'clients' => $clients,
                        'statuses' => $statuses,
                        'selectedClientId' => null,
                        'sliderId' => 'show-edit-project-progress',
                        'idPrefix' => 'show-edit-project',
                        'alpineModel' => null,
                        'showErrors' => $editModalHasErrors,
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
                        form="show-edit-project-form"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#141413] px-5 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors duration-150"
                    >
                        Save changes
                    </button>
                </x-slot:footer>
            </x-modal>
        @endcan
    </div>
</x-layouts.app>
