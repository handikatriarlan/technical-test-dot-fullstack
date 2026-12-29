@props([
    'name',
    'title',
    'openOnError' => false,
    'maxWidth' => 'max-w-lg',
])

<div
    x-data="{
        open: @js((bool) $openOnError),
        name: @js($name),
        lastFocus: null,
        init() {
            this.$watch('open', (isOpen) => {
                if (isOpen) {
                    this.lastFocus = document.activeElement;
                    document.body.classList.add('overflow-hidden');
                    this.$nextTick(() => {
                        const invalid = this.$el.querySelector('[aria-invalid=&quot;true&quot;]');
                        (invalid || this.$refs.closeBtn)?.focus();
                    });
                } else {
                    if (document.querySelectorAll('[data-modal-open=&quot;true&quot;]').length === 0) {
                        document.body.classList.remove('overflow-hidden');
                    }
                    this.$nextTick(() => this.lastFocus?.focus?.());
                }
            });
            if (this.open) {
                document.body.classList.add('overflow-hidden');
            }
        },
        handleOpen(detail) {
            const targetName = typeof detail === 'string' ? detail : detail?.name;
            if (targetName === this.name) {
                this.open = true;
            }
        },
        handleClose(detail) {
            const targetName = typeof detail === 'string' ? detail : detail?.name;
            if (!targetName || targetName === this.name) {
                this.open = false;
            }
        },
        close() {
            this.open = false;
        }
    }"
    data-modal-name="{{ $name }}"
    :data-modal-open="open ? 'true' : 'false'"
    @open-modal.window="handleOpen($event.detail)"
    @close-modal.window="handleClose($event.detail)"
    @keydown.escape.window="if (open) close()"
    x-show="open"
    x-cloak
    @click.self="close()"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 lg:p-8"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-title-{{ $name }}"
>
    <div
        x-show="open"
        x-transition:enter="transition-opacity ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="close()"
        class="fixed inset-0 bg-[#141413]/55 motion-reduce:transition-none"
        aria-hidden="true"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 translate-y-1.5"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-1.5"
        class="relative z-10 flex w-full {{ $maxWidth }} flex-col overflow-hidden rounded-2xl border border-[#E6E3DC] bg-white shadow-[0_24px_48px_-12px_rgba(20,20,19,0.18)] max-h-[calc(100dvh-2rem)] sm:max-h-[calc(100dvh-3rem)] lg:max-h-[calc(100dvh-4rem)] motion-reduce:transition-none"
    >
        <header class="flex items-center justify-between gap-4 border-b border-[#E6E3DC] px-6 sm:px-7 py-5">
            <h2
                id="modal-title-{{ $name }}"
                class="font-display text-lg font-bold tracking-[-0.02em] text-[#141413] truncate"
            >
                {{ $title }}
            </h2>

            <button
                type="button"
                x-ref="closeBtn"
                @click="close()"
                aria-label="Close"
                title="Close"
                class="-mr-1.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-transparent text-[#57544D] hover:border-[#E6E3DC] hover:bg-[#F6F5F1] hover:text-[#141413] transition-colors duration-150"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6L6 18" />
                    <path d="M6 6l12 12" />
                </svg>
            </button>
        </header>

        <div class="px-6 sm:px-7 py-6 max-h-[72dvh] overflow-y-auto">
            {{ $slot }}
        </div>

        @isset($footer)
            <footer class="flex items-center justify-end gap-3 border-t border-[#E6E3DC] bg-[#FAF9F6] px-6 sm:px-7 py-4">
                {{ $footer }}
            </footer>
        @endisset
    </div>
</div>
