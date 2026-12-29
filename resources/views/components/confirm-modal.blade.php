<div
    x-data="{
        open: false,
        title: 'Confirm action',
        message: 'Are you sure you want to continue?',
        action: '',
        method: 'DELETE',
        confirmLabel: 'Move to trash',
        tone: 'danger',
        showModal(detail) {
            if (!detail || !detail.action) return;
            this.title = detail.title || 'Confirm action';
            this.message = detail.message || 'Are you sure you want to continue?';
            this.action = detail.action;
            this.method = (detail.method || 'DELETE').toUpperCase();
            this.confirmLabel = detail.confirmLabel || 'Move to trash';
            this.tone = detail.tone || 'danger';
            this.open = true;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => this.$refs.cancelBtn?.focus());
        },
        close() {
            if (!this.open) return;
            this.open = false;
            if (document.querySelectorAll('[data-modal-open=&quot;true&quot;]').length === 0) {
                document.body.classList.remove('overflow-hidden');
            }
        }
    }"
    @open-confirm-modal.window="showModal($event.detail)"
    @keydown.escape.window="if (open) close()"
    x-show="open"
    x-cloak
    @click.self="close()"
    class="fixed inset-0 z-[60] flex items-center justify-center p-4 sm:p-6 lg:p-8"
    role="dialog"
    aria-modal="true"
    aria-labelledby="confirm-modal-title"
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
        class="relative z-10 flex w-full max-w-md flex-col overflow-hidden rounded-2xl border border-[#E6E3DC] bg-white shadow-[0_24px_48px_-12px_rgba(20,20,19,0.18)] motion-reduce:transition-none"
    >
        <header class="flex items-center justify-between gap-4 border-b border-[#E6E3DC] px-6 sm:px-7 py-5">
            <h2 id="confirm-modal-title" class="font-display text-lg font-bold tracking-[-0.02em] text-[#141413] truncate" x-text="title"></h2>

            <button
                type="button"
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

        <div class="flex items-start gap-4 px-6 sm:px-7 py-6">
            <span
                :class="tone === 'danger' ? 'bg-[#FEE2E2] text-[#991B1B] border-[#FECACA]' : 'bg-[#FDF1EC] text-[#BA4827] border-[#F6D3C7]'"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border"
                aria-hidden="true"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 9v4" />
                    <path d="M12 17h.01" />
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                </svg>
            </span>

            <p class="min-w-0 flex-1 text-sm text-[#57544D] leading-relaxed" x-text="message"></p>
        </div>

        <footer class="flex items-center justify-end gap-3 border-t border-[#E6E3DC] bg-[#FAF9F6] px-6 sm:px-7 py-4">
            <button
                type="button"
                x-ref="cancelBtn"
                @click="close()"
                class="inline-flex h-10 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white px-4 text-sm font-medium text-[#141413] hover:bg-[#EFECE5] transition-colors duration-150"
            >
                Cancel
            </button>

            <form :action="action" method="POST">
                @csrf
                <input type="hidden" name="_method" :value="method" x-bind:disabled="method === 'POST'">
                <button
                    type="submit"
                    :class="tone === 'danger'
                        ? 'bg-[#991B1B] text-white hover:bg-[#7F1D1D]'
                        : 'bg-[#141413] text-[#F6F5F1] hover:bg-[#2A2927]'"
                    class="inline-flex h-10 items-center justify-center rounded-lg px-4 text-sm font-medium transition-colors duration-150"
                    x-text="confirmLabel"
                ></button>
            </form>
        </footer>
    </div>
</div>