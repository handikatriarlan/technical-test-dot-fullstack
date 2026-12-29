<x-layouts.app
    title="New project"
    :breadcrumbs="[
        ['label' => 'Projects', 'href' => route('projects.index')],
        ['label' => 'New project', 'href' => null],
    ]"
>
    <div class="mx-auto max-w-3xl">
        <div class="studio-card rounded-xl p-6 sm:p-8">
            <form method="POST" action="{{ route('projects.store') }}" class="space-y-6">
                @csrf

                @include('projects._form', [
                    'project' => null,
                    'clients' => $clients,
                    'statuses' => $statuses,
                    'selectedClientId' => $selectedClientId,
                    'sliderId' => 'create-page-project-progress',
                    'idPrefix' => 'create-page-project',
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
                        Create project
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
