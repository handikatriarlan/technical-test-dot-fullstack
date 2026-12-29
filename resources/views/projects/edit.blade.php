<x-layouts.app
    title="Edit project"
    :breadcrumbs="[
        ['label' => 'Projects', 'href' => route('projects.index')],
        ['label' => $project->name, 'href' => route('projects.show', $project)],
        ['label' => 'Edit', 'href' => null],
    ]"
>
    <x-slot:actions>
        <a
            href="{{ route('projects.show', $project) }}"
            aria-label="View project"
            title="View project"
            class="inline-flex h-11 w-11 sm:h-10 sm:w-10 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#57544D] hover:border-[#141413] hover:bg-[#EFECE5] hover:text-[#141413] transition-colors duration-150"
        >
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                <circle cx="12" cy="12" r="3" />
            </svg>
        </a>
    </x-slot:actions>

    <div class="mx-auto max-w-3xl">
        <div class="studio-card rounded-xl p-6 sm:p-8 space-y-6">
            <div class="flex items-center justify-between gap-3 border-b border-[#E6E3DC] pb-4">
                <h2 class="truncate font-display text-base font-semibold tracking-[-0.02em] text-[#141413]">
                    {{ $project->name }}
                </h2>
                <x-status-badge :status="$project->status" />
            </div>

            <form method="POST" action="{{ route('projects.update', $project) }}" class="space-y-6">
                @csrf
                @method('PUT')

                @include('projects._form', [
                    'project' => $project,
                    'clients' => $clients,
                    'statuses' => $statuses,
                    'sliderId' => 'edit-page-project-progress',
                    'idPrefix' => 'edit-page-project',
                ])

                <div class="flex flex-col-reverse gap-3 border-t border-[#E6E3DC] pt-6 sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('projects.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white px-4 text-sm font-medium text-[#141413] hover:bg-[#EFECE5] transition-colors duration-150"
                    >
                        Cancel
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#141413] px-5 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors duration-150"
                    >
                        Save changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
