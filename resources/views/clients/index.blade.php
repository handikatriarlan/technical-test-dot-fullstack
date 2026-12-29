@php
    $searchQuery = trim((string) ($filters['search'] ?? ''));
    $isTrashView = ($filters['trashed'] ?? null) === 'only';
    $hasSearch = $searchQuery !== '';
    $canManageClients = auth()->user()?->can('create', \App\Models\Client::class) ?? false;

    $isCreateModalError = $errors->any() && old('_modal') === 'create-client';
    $isEditModalError = $errors->any() && old('_modal') === 'edit-client';

    $clientPayloads = [];

    if ($canManageClients) {
        foreach ($clients as $rowClient) {
            $clientPayloads[$rowClient->id] = [
                'id' => $rowClient->id,
                'name' => $rowClient->name,
                'email' => $rowClient->email,
                'phone' => $rowClient->phone ?? '',
                'company_address' => $rowClient->company_address ?? '',
                'updateUrl' => route('clients.update', $rowClient),
                'destroyUrl' => route('clients.destroy', $rowClient),
            ];
        }
    }

    $initialEditingClient = [
        'updateUrl' => $isEditModalError ? (string) old('_edit_action', '') : '',
        'name' => $isEditModalError ? (string) old('name', '') : '',
        'email' => $isEditModalError ? (string) old('email', '') : '',
        'phone' => $isEditModalError ? (string) old('phone', '') : '',
        'company_address' => $isEditModalError ? (string) old('company_address', '') : '',
    ];

    $activeTabUrl = route('clients.index', $hasSearch ? ['search' => $searchQuery] : []);
    $trashTabUrl = route('clients.index', array_filter([
        'search' => $hasSearch ? $searchQuery : null,
        'trashed' => 'only',
    ]));
    $resetSearchUrl = route('clients.index', $isTrashView ? ['trashed' => 'only'] : []);
@endphp

<x-layouts.app title="Clients">
    @can('create', \App\Models\Client::class)
        <x-slot:actions>
            <button
                type="button"
                @click="$dispatch('open-modal', 'create-client')"
                aria-label="New client"
                class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[#141413] px-3.5 sm:px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] active:bg-[#141413] transition-colors duration-150 whitespace-nowrap"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M12 5v14" />
                    <path d="M5 12h14" />
                </svg>
                <span class="hidden sm:inline">New client</span>
                <span class="sm:hidden">New</span>
            </button>
        </x-slot:actions>
    @endcan

    <div
        @if ($canManageClients)
            x-data="{
                payloads: @js($clientPayloads),
                editingClient: @js($initialEditingClient),
                init() {
                    const params = new URLSearchParams(window.location.search);
                    if (params.get('action') === 'create') {
                        this.$nextTick(() => this.$dispatch('open-modal', 'create-client'));
                        params.delete('action');
                        const qs = params.toString();
                        window.history.replaceState({}, '', window.location.pathname + (qs ? '?' + qs : '') + window.location.hash);
                    }
                },
                openEditClient(id) {
                    const record = this.payloads[id];
                    if (!record) return;
                    this.editingClient = {
                        updateUrl: record.updateUrl,
                        name: record.name,
                        email: record.email,
                        phone: record.phone,
                        company_address: record.company_address,
                    };
                    this.$dispatch('open-modal', 'edit-client');
                },
                confirmDeleteClient(id) {
                    const record = this.payloads[id];
                    if (!record) return;
                    this.$dispatch('open-confirm-modal', {
                        title: 'Move client to trash?',
                        message: 'Move ' + record.name + ' to trash. Linked projects remain visible and you can restore this client later.',
                        action: record.destroyUrl,
                        method: 'DELETE',
                        confirmLabel: 'Move to trash',
                        tone: 'danger',
                    });
                }
            }"
        @endif
        class="space-y-7 min-w-0"
    >
        <section aria-label="Client filters" class="studio-card rounded-xl p-5 sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <form
                    method="GET"
                    action="{{ route('clients.index') }}"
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
                    class="flex flex-1 items-center gap-2.5 min-w-0 sm:max-w-lg"
                >
                    @if ($isTrashView)
                        <input type="hidden" name="trashed" value="only">
                    @endif

                    <div class="relative flex-1 min-w-0">
                        <label for="clients-search" class="sr-only">Search clients by name or email</label>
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
                            id="clients-search"
                            name="search"
                            value="{{ $searchQuery }}"
                            placeholder="Search name or email..."
                            @input.debounce.350ms="submitFilters()"
                            @if (request()->filled('search') && ! $errors->any())
                                x-init="$el.focus(); $el.setSelectionRange($el.value.length, $el.value.length);"
                            @endif
                            class="block min-h-11 w-full rounded-lg border border-[#C9C4B8] bg-white pl-10 pr-3.5 text-sm text-[#141413] placeholder:text-[#57544D]/75 hover:border-[#8C877C] focus:border-[#D95D39] transition-colors duration-150"
                        >
                    </div>

                    @if ($hasSearch)
                        <a
                            href="{{ $resetSearchUrl }}"
                            aria-label="Reset filters"
                            title="Reset filters"
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#141413] hover:bg-[#EFECE5] transition-colors duration-150"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                                <path d="M3 3v5h5" />
                            </svg>
                        </a>
                    @endif
                </form>

                @can('create', \App\Models\Client::class)
                    <nav aria-label="Client view filter" class="inline-flex self-start rounded-lg border border-[#E6E3DC] bg-[#F6F5F1] p-1 lg:self-auto">
                        <a
                            href="{{ $activeTabUrl }}"
                            @if (! $isTrashView) aria-current="page" @endif
                            @class([
                                'inline-flex min-h-9 items-center gap-2 rounded-md px-3.5 text-sm font-medium transition-colors duration-150 whitespace-nowrap',
                                'bg-white text-[#141413] shadow-xs border border-[#E6E3DC]' => ! $isTrashView,
                                'text-[#57544D] hover:text-[#141413] border border-transparent' => $isTrashView,
                            ])
                        >
                            <span>Active</span>
                        </a>
                        <a
                            href="{{ $trashTabUrl }}"
                            @if ($isTrashView) aria-current="page" @endif
                            @class([
                                'inline-flex min-h-9 items-center gap-2 rounded-md px-3.5 text-sm font-medium transition-colors duration-150 whitespace-nowrap',
                                'bg-white text-[#141413] shadow-xs border border-[#E6E3DC]' => $isTrashView,
                                'text-[#57544D] hover:text-[#141413] border border-transparent' => ! $isTrashView,
                            ])
                        >
                            <span>Trash</span>
                            <span
                                @class([
                                    'inline-flex items-center rounded-md px-1.5 py-0.5 font-tabular text-xs font-medium',
                                    'bg-[#FEE2E2] text-[#991B1B] border border-[#FECACA]' => $trashedCount > 0,
                                    'bg-[#EFECE5] text-[#57544D] border border-[#E6E3DC]' => $trashedCount === 0,
                                ])
                            >
                                {{ $trashedCount }}
                            </span>
                        </a>
                    </nav>
                @endcan
            </div>

            @if ($isTrashView)
                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-[#FDE68A] bg-[#FEF3C7]/60 px-4 py-3 text-xs text-[#92400E]">
                    <p>Showing trashed clients. Restore a client to return it to active.</p>
                    <a href="{{ $activeTabUrl }}" class="font-semibold underline underline-offset-2 hover:text-[#78350F]">
                        Back to active
                    </a>
                </div>
            @endif
        </section>

        @if ($clients->isEmpty())
            @if ($isTrashView && ! $hasSearch)
                <x-empty-state
                    title="Trash is empty"
                    description="Clients moved to trash appear here."
                    :resetUrl="route('clients.index')"
                    resetLabel="View active clients"
                />
            @elseif ($hasSearch)
                <x-empty-state
                    title="No matching clients"
                    :description="'No clients matched \'' . $searchQuery . '\'.'"
                    :resetUrl="$resetSearchUrl"
                    resetLabel="Reset filters"
                />
            @else
                <x-empty-state
                    title="No clients yet"
                    description="Add your first client to start tracking projects."
                >
                    @can('create', \App\Models\Client::class)
                        <button
                            type="button"
                            @click="$dispatch('open-modal', 'create-client')"
                            class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[#141413] px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors duration-150"
                        >
                            New client
                        </button>
                    @endcan
                </x-empty-state>
            @endif
        @else
            <div class="flex items-center justify-between gap-3 px-1">
                <p class="font-tabular text-xs text-[#57544D]">
                    Showing {{ $clients->firstItem() }} to {{ $clients->lastItem() }} of {{ $clients->total() }} {{ $isTrashView ? 'trashed ' : '' }}{{ \Illuminate\Support\Str::plural('client', $clients->total()) }}
                </p>
            </div>

            <div class="hidden md:block studio-card rounded-xl overflow-hidden min-w-0">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#E6E3DC] text-left">
                        <thead class="bg-[#F6F5F1]">
                            <tr>
                                <th scope="col" class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">
                                    Client
                                </th>
                                <th scope="col" class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">
                                    Email
                                </th>
                                <th scope="col" class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">
                                    Phone
                                </th>
                                <th scope="col" class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">
                                    Projects
                                </th>
                                <th scope="col" class="px-6 py-3.5 text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E6E3DC] bg-white">
                            @foreach ($clients as $client)
                                <tr class="hover:bg-[#F6F5F1]/60 transition-colors duration-150">
                                    <td class="px-6 py-4 align-middle max-w-[260px]">
                                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                                            @if ($isTrashView)
                                                <span class="truncate text-sm font-semibold text-[#141413]">
                                                    {{ $client->name }}
                                                </span>
                                                <span class="inline-flex items-center rounded-full border border-[#FECACA] bg-[#FEE2E2] px-2 py-0.5 text-[11px] font-medium text-[#991B1B] whitespace-nowrap">
                                                    Trashed
                                                </span>
                                            @else
                                                <a
                                                    href="{{ route('clients.show', $client) }}"
                                                    class="truncate text-sm font-semibold text-[#141413] hover:text-[#BA4827] transition-colors"
                                                >
                                                    {{ $client->name }}
                                                </a>
                                            @endif
                                        </div>
                                        @if (filled($client->company_address))
                                            <p class="mt-0.5 truncate text-xs text-[#57544D]" title="{{ $client->company_address }}">
                                                {{ $client->company_address }}
                                            </p>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 align-middle text-sm text-[#57544D] max-w-[240px]">
                                        <span class="block truncate" title="{{ $client->email }}">{{ $client->email }}</span>
                                    </td>

                                    <td class="px-6 py-4 align-middle font-tabular text-sm text-[#141413] whitespace-nowrap">
                                        {{ filled($client->phone) ? $client->phone : '-' }}
                                    </td>

                                    <td class="px-6 py-4 align-middle whitespace-nowrap">
                                        @if ($isTrashView)
                                            <span class="inline-flex items-center rounded-md border border-[#E6E3DC] bg-[#F6F5F1] px-2.5 py-1 font-tabular text-xs font-medium text-[#57544D]">
                                                {{ $client->projects_count }}
                                            </span>
                                        @else
                                            <a
                                                href="{{ route('clients.show', $client) }}"
                                                class="inline-flex items-center rounded-md border border-[#E6E3DC] bg-[#F6F5F1] px-2.5 py-1 font-tabular text-xs font-medium text-[#141413] hover:border-[#C9C4B8] hover:bg-[#EFECE5] transition-colors"
                                            >
                                                {{ $client->projects_count }}
                                            </a>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 align-middle text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            @if ($isTrashView)
                                                @can('restore', $client)
                                                    <form method="POST" action="{{ route('clients.restore', $client) }}" class="inline-flex">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button
                                                            type="submit"
                                                            aria-label="Restore {{ $client->name }}"
                                                            title="Restore"
                                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#141413] hover:bg-[#EFECE5] transition-colors duration-150"
                                                        >
                                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                                                                <path d="M3 3v5h5" />
                                                            </svg>
                                                        </button>
                                                    </form>
                                                @endcan
                                            @else
                                                <a
                                                    href="{{ route('clients.show', $client) }}"
                                                    aria-label="View {{ $client->name }}"
                                                    title="View"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#E6E3DC] bg-[#F6F5F1] text-[#141413] hover:border-[#C9C4B8] hover:bg-[#EFECE5] transition-colors duration-150"
                                                >
                                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                        <circle cx="12" cy="12" r="3" />
                                                    </svg>
                                                </a>

                                                @can('update', $client)
                                                    <button
                                                        type="button"
                                                        @click="openEditClient({{ $client->id }})"
                                                        aria-label="Edit {{ $client->name }}"
                                                        title="Edit"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#141413] hover:bg-[#EFECE5] transition-colors duration-150"
                                                    >
                                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M12 20h9" />
                                                            <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                        </svg>
                                                    </button>
                                                @endcan

                                                @can('delete', $client)
                                                    <button
                                                        type="button"
                                                        @click="confirmDeleteClient({{ $client->id }})"
                                                        aria-label="Move {{ $client->name }} to trash"
                                                        title="Move to trash"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#FECACA] bg-white text-[#991B1B] hover:bg-[#FEF2F2] transition-colors duration-150"
                                                    >
                                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M3 6h18" />
                                                            <path d="M8 6V4h8v2" />
                                                            <path d="M19 6l-1 14H6L5 6" />
                                                        </svg>
                                                    </button>
                                                @endcan
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="md:hidden space-y-4" role="list" aria-label="Client cards">
                @foreach ($clients as $client)
                    <article role="listitem" class="studio-card rounded-xl p-5 min-w-0 space-y-4">
                        <div class="flex items-start justify-between gap-3 min-w-0">
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2 min-w-0">
                                    @if ($isTrashView)
                                        <h2 class="truncate text-base font-semibold text-[#141413]">
                                            {{ $client->name }}
                                        </h2>
                                        <span class="inline-flex items-center rounded-full border border-[#FECACA] bg-[#FEE2E2] px-2 py-0.5 text-[11px] font-medium text-[#991B1B]">
                                            Trashed
                                        </span>
                                    @else
                                        <h2 class="min-w-0 truncate text-base font-semibold text-[#141413]">
                                            <a href="{{ route('clients.show', $client) }}" class="hover:text-[#BA4827] transition-colors">
                                                {{ $client->name }}
                                            </a>
                                        </h2>
                                    @endif
                                </div>
                                <p class="truncate text-sm text-[#57544D]">{{ $client->email }}</p>
                            </div>

                            <span class="inline-flex shrink-0 items-center rounded-md border border-[#E6E3DC] bg-[#F6F5F1] px-2.5 py-1 font-tabular text-xs font-medium text-[#141413]">
                                {{ $client->projects_count }} {{ \Illuminate\Support\Str::plural('project', $client->projects_count) }}
                            </span>
                        </div>

                        <dl class="grid grid-cols-1 gap-2 border-t border-[#E6E3DC] pt-3.5 text-xs">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">Phone</dt>
                                <dd class="font-tabular text-sm text-[#141413]">{{ filled($client->phone) ? $client->phone : '-' }}</dd>
                            </div>
                            @if (filled($client->company_address))
                                <div class="space-y-0.5 pt-1">
                                    <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#57544D]">Address</dt>
                                    <dd class="text-xs text-[#141413] leading-relaxed">{{ $client->company_address }}</dd>
                                </div>
                            @endif
                        </dl>

                        <div class="flex items-center justify-end gap-2 border-t border-[#E6E3DC] pt-3.5">
                            @if ($isTrashView)
                                @can('restore', $client)
                                    <form method="POST" action="{{ route('clients.restore', $client) }}" class="inline-flex">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            aria-label="Restore {{ $client->name }}"
                                            title="Restore"
                                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#141413] hover:bg-[#EFECE5] transition-colors"
                                        >
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                                                <path d="M3 3v5h5" />
                                            </svg>
                                        </button>
                                    </form>
                                @endcan
                            @else
                                <a
                                    href="{{ route('clients.show', $client) }}"
                                    aria-label="View {{ $client->name }}"
                                    title="View"
                                    class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#E6E3DC] bg-[#F6F5F1] text-[#141413] hover:bg-[#EFECE5] transition-colors"
                                >
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </a>

                                @can('update', $client)
                                    <button
                                        type="button"
                                        @click="openEditClient({{ $client->id }})"
                                        aria-label="Edit {{ $client->name }}"
                                        title="Edit"
                                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#141413] hover:bg-[#EFECE5] transition-colors"
                                    >
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 20h9" />
                                            <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                        </svg>
                                    </button>
                                @endcan

                                @can('delete', $client)
                                    <button
                                        type="button"
                                        @click="confirmDeleteClient({{ $client->id }})"
                                        aria-label="Move {{ $client->name }} to trash"
                                        title="Move to trash"
                                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#FECACA] bg-white text-[#991B1B] hover:bg-[#FEF2F2] transition-colors"
                                    >
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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

            @if ($clients->hasPages())
                <nav aria-label="Clients pagination" class="studio-card rounded-xl px-5 py-3.5">
                    {{ $clients->links() }}
                </nav>
            @endif
        @endif

        @can('create', \App\Models\Client::class)
            <x-modal
                name="create-client"
                title="New client"
                maxWidth="max-w-lg"
                :openOnError="$isCreateModalError"
            >
                <form
                    id="create-client-form"
                    method="POST"
                    action="{{ route('clients.store') }}"
                    class="space-y-5"
                >
                    @csrf
                    <input type="hidden" name="_modal" value="create-client">

                    @include('clients._form', [
                        'client' => null,
                        'prefix' => 'create-modal-',
                        'showErrors' => $isCreateModalError,
                    ])
                </form>

                <x-slot:footer>
                    <button
                        type="button"
                        @click="$dispatch('close-modal', 'create-client')"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white px-4 text-sm font-medium text-[#141413] hover:bg-[#EFECE5] transition-colors"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        form="create-client-form"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#141413] px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors"
                    >
                        Create client
                    </button>
                </x-slot:footer>
            </x-modal>

            <x-modal
                name="edit-client"
                title="Edit client"
                maxWidth="max-w-lg"
                :openOnError="$isEditModalError"
            >
                <form
                    id="edit-client-form"
                    :action="editingClient.updateUrl"
                    method="POST"
                    class="space-y-5"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-client">
                    <input type="hidden" name="_edit_action" :value="editingClient.updateUrl">

                    @include('clients._form', [
                        'client' => null,
                        'prefix' => 'edit-modal-',
                        'alpineModel' => 'editingClient',
                        'showErrors' => $isEditModalError,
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
                        form="edit-client-form"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#141413] px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] transition-colors"
                    >
                        Save changes
                    </button>
                </x-slot:footer>
            </x-modal>
        @endcan
    </div>
</x-layouts.app>
