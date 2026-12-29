@php
    $commands = [
        [
            'group' => 'Navigate',
            'label' => 'Dashboard',
            'url' => route('dashboard'),
        ],
        [
            'group' => 'Navigate',
            'label' => 'Clients',
            'url' => route('clients.index'),
        ],
        [
            'group' => 'Navigate',
            'label' => 'Projects',
            'url' => route('projects.index'),
        ],
        [
            'group' => 'Create',
            'label' => 'New Project',
            'modal' => 'create-project',
            'url' => route('projects.index', ['action' => 'create']),
        ],
    ];

    if (auth()->user()?->can('create', \App\Models\Client::class)) {
        $commands[] = [
            'group' => 'Create',
            'label' => 'New Client',
            'modal' => 'create-client',
            'url' => route('clients.index', ['action' => 'create']),
        ];
    }

    $commands[] = [
        'group' => 'Filter',
        'label' => 'Overdue Projects',
        'url' => route('projects.index', ['overdue' => 1]),
    ];
    $commands[] = [
        'group' => 'Filter',
        'label' => 'In Progress Projects',
        'url' => route('projects.index', ['status' => 'in_progress']),
    ];
    $commands[] = [
        'group' => 'Filter',
        'label' => 'Pending Projects',
        'url' => route('projects.index', ['status' => 'pending']),
    ];
    $commands[] = [
        'group' => 'Filter',
        'label' => 'Completed Projects',
        'url' => route('projects.index', ['status' => 'completed']),
    ];

    if (auth()->user()?->can('export', \App\Models\Project::class)) {
        $commands[] = [
            'group' => 'Export',
            'label' => 'Export Projects CSV',
            'url' => route('projects.export.csv'),
        ];
        $commands[] = [
            'group' => 'Export',
            'label' => 'Export Projects PDF',
            'url' => route('projects.export.pdf'),
        ];
    }
@endphp

<div
    x-data="{
        open: false,
        query: '',
        activeIndex: 0,
        lastFocus: null,
        items: @js($commands),
        get filtered() {
            const q = this.query.trim().toLowerCase();
            if (!q) return this.items;
            return this.items.filter((item) =>
                item.label.toLowerCase().includes(q) ||
                item.group.toLowerCase().includes(q)
            );
        },
        openPalette() {
            this.lastFocus = document.activeElement;
            this.open = true;
            this.query = '';
            this.activeIndex = 0;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => this.$refs.searchInput?.focus());
        },
        closePalette(restoreFocus = true) {
            if (!this.open) return;
            this.open = false;
            if (document.querySelectorAll('[data-modal-open=&quot;true&quot;]').length === 0) {
                document.body.classList.remove('overflow-hidden');
            }
            if (restoreFocus) {
                this.$nextTick(() => this.lastFocus?.focus?.());
            }
        },
        moveDown() {
            if (!this.filtered.length) return;
            this.activeIndex = (this.activeIndex + 1) % this.filtered.length;
        },
        moveUp() {
            if (!this.filtered.length) return;
            this.activeIndex = (this.activeIndex - 1 + this.filtered.length) % this.filtered.length;
        },
        selectItem(item) {
            if (!item) return;
            if (item.modal && document.querySelector(`[data-modal-name='${item.modal}']`)) {
                this.closePalette(false);
                this.$nextTick(() => {
                    window.dispatchEvent(new CustomEvent('open-modal', { detail: item.modal }));
                });
                return;
            }
            this.closePalette(false);
            if (item.url) {
                window.location.href = item.url;
            }
        },
        goActive() {
            this.selectItem(this.filtered[this.activeIndex]);
        }
    }"
    @keydown.window.cmd.k.prevent="open ? closePalette() : openPalette()"
    @keydown.window.ctrl.k.prevent="open ? closePalette() : openPalette()"
    @open-command-palette.window="openPalette()"
    @keydown.escape.window="if (open) closePalette()"
    x-show="open"
    x-cloak
    @click.self="closePalette()"
    class="fixed inset-0 z-[70] flex items-start justify-center p-4 sm:p-6 pt-[12vh] sm:pt-[15vh]"
    role="dialog"
    aria-modal="true"
    aria-label="Quick command palette"
>
    <div
        x-show="open"
        x-transition:enter="transition-opacity ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="closePalette()"
        class="fixed inset-0 bg-[#141413]/55 motion-reduce:transition-none"
        aria-hidden="true"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-1.5"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 -translate-y-1.5"
        class="relative z-10 w-full max-w-xl overflow-hidden rounded-2xl border border-[#E6E3DC] bg-white shadow-[0_24px_48px_-12px_rgba(20,20,19,0.18)] motion-reduce:transition-none"
    >
        <div class="flex items-center gap-3 border-b border-[#E6E3DC] px-5">
            <svg class="h-4 w-4 shrink-0 text-[#57544D]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7" />
                <path d="M21 21l-4.35-4.35" />
            </svg>

            <label for="command-palette-search" class="sr-only">Search commands</label>
            <input
                id="command-palette-search"
                type="text"
                x-ref="searchInput"
                x-model="query"
                @input="activeIndex = 0"
                @keydown.arrow-down.prevent="moveDown()"
                @keydown.arrow-up.prevent="moveUp()"
                @keydown.enter.prevent="goActive()"
                placeholder="Jump to..."
                autocomplete="off"
                class="h-14 w-full min-w-0 bg-transparent text-sm text-[#141413] placeholder:text-[#57544D] focus:outline-none"
            >

            <button
                type="button"
                @click="closePalette()"
                aria-label="Close"
                title="Close"
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-transparent text-[#57544D] hover:border-[#E6E3DC] hover:bg-[#F6F5F1] hover:text-[#141413]"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6L6 18" />
                    <path d="M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="max-h-[60dvh] overflow-y-auto py-2" role="listbox" aria-label="Available commands">
            <template x-if="filtered.length === 0">
                <div class="px-5 py-10 text-center">
                    <p class="text-sm font-medium text-[#141413]">No matching commands</p>
                </div>
            </template>

            <template x-for="(item, idx) in filtered" :key="item.url + item.label">
                <a
                    :href="item.url"
                    @click.prevent="selectItem(item)"
                    role="option"
                    :aria-selected="(activeIndex === idx).toString()"
                    @mouseenter="activeIndex = idx"
                    :class="activeIndex === idx
                        ? 'bg-[#141413] text-[#F6F5F1]'
                        : 'text-[#141413] hover:bg-[#FAF9F6]'"
                    class="flex items-center justify-between gap-4 px-5 py-3 text-sm transition-colors duration-100"
                >
                    <span class="truncate font-medium" x-text="item.label"></span>
                    <span
                        :class="activeIndex === idx
                            ? 'border-white/20 bg-white/10 text-[#F6F5F1]'
                            : 'border-[#E6E3DC] bg-[#F6F5F1] text-[#57544D]'"
                        class="shrink-0 rounded-md border px-2 py-0.5 text-[11px] font-semibold uppercase tracking-[0.07em]"
                        x-text="item.group"
                    ></span>
                </a>
            </template>
        </div>

        <div class="hidden sm:flex items-center justify-between border-t border-[#E6E3DC] bg-[#FAF9F6] px-5 py-3 text-[11px] text-[#57544D]">
            <div class="flex items-center gap-3">
                <span><kbd class="rounded border border-[#C9C4B8] bg-white px-1.5 py-0.5 font-tabular">↑↓</kbd> Move</span>
                <span><kbd class="rounded border border-[#C9C4B8] bg-white px-1.5 py-0.5 font-tabular">Enter</kbd> Open</span>
            </div>
            <span><kbd class="rounded border border-[#C9C4B8] bg-white px-1.5 py-0.5 font-tabular">Esc</kbd> Close</span>
        </div>
    </div>
</div>