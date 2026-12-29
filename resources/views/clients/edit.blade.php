<x-layouts.app
    title="Edit client"
    :breadcrumbs="[
        ['label' => 'Clients', 'href' => route('clients.index')],
        ['label' => $client->name, 'href' => route('clients.show', $client)],
        ['label' => 'Edit', 'href' => null],
    ]"
>
    <div class="mx-auto w-full max-w-2xl min-w-0">
        <div class="studio-card rounded-xl overflow-hidden">
            <div class="border-b border-[#E6E3DC] px-6 py-5 sm:px-8">
                <h2 class="font-display text-lg font-semibold tracking-[-0.025em] text-[#141413]">
                    Client details
                </h2>
            </div>

            <form method="POST" action="{{ route('clients.update', $client) }}" class="divide-y divide-[#E6E3DC]">
                @csrf
                @method('PUT')

                <div class="p-6 sm:p-8">
                    @include('clients._form', [
                        'client' => $client,
                        'prefix' => 'edit-page-',
                    ])
                </div>

                <div class="flex flex-col-reverse gap-3 bg-[#F6F5F1] px-6 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-8">
                    <a
                        href="{{ route('clients.show', $client) }}"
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
