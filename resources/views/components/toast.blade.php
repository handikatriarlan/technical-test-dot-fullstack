@php
    $initialMessage = session('success') ?? session('error');
    $initialType = session('error') ? 'error' : 'success';
@endphp

<div
    x-data="{
        show: {{ $initialMessage ? 'true' : 'false' }},
        message: @js($initialMessage ?? ''),
        type: @js($initialType),
        timer: null,
        init() {
            if (this.show) {
                this.startTimer();
            }
        },
        open(detail) {
            if (typeof detail === 'string') {
                this.message = detail;
                this.type = 'success';
            } else if (detail && detail.message) {
                this.message = detail.message;
                this.type = detail.type || 'success';
            }
            this.show = true;
            this.startTimer();
        },
        startTimer() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                this.show = false;
            }, 4500);
        },
        dismiss() {
            clearTimeout(this.timer);
            this.show = false;
        }
    }"
    @notify.window="open($event.detail)"
    class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex justify-end sm:inset-x-auto sm:bottom-6 sm:right-6"
    role="status"
    aria-live="polite"
>
    <div
        x-show="show"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        :class="type === 'error'
            ? 'border-[#FECACA] bg-[#991B1B] text-white'
            : 'border-[#2A2927] bg-[#141413] text-[#F6F5F1]'"
        class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border px-4 py-3 shadow-lg motion-reduce:transition-none"
    >
        <span class="mt-0.5 shrink-0" aria-hidden="true">
            <template x-if="type === 'error'">
                <svg class="h-4 w-4 text-[#FEE2E2]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 8v4" />
                    <path d="M12 16h.01" />
                </svg>
            </template>
            <template x-if="type !== 'error'">
                <svg class="h-4 w-4 text-[#D95D39]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M8.5 12.2l2.3 2.3 4.7-4.8" />
                </svg>
            </template>
        </span>

        <p class="min-w-0 flex-1 text-sm font-medium leading-snug" x-text="message"></p>

        <button
            type="button"
            @click="dismiss()"
            aria-label="Dismiss notification"
            title="Dismiss"
            class="-my-1 -mr-1.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-white/80 hover:bg-white/10 hover:text-white transition-colors duration-150"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 6L6 18" />
                <path d="M6 6l12 12" />
            </svg>
        </button>
    </div>
</div>
