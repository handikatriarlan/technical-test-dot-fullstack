<x-layouts.guest title="Sign in">
    <div
        x-data="{ showPassword: false }"
        class="min-h-dvh lg:grid lg:grid-cols-12"
    >
        <section class="bg-[#141413] text-[#F6F5F1] p-8 sm:p-12 lg:col-span-5 lg:flex lg:flex-col lg:justify-between lg:p-16 border-b border-[#2A2927] lg:border-b-0 lg:border-r">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#D95D39] text-[#141413]" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none">
                        <rect x="4" y="4" width="7" height="7" rx="1.5" fill="currentColor" />
                        <rect x="13" y="4" width="7" height="7" rx="1.5" fill="currentColor" fill-opacity="0.45" />
                        <rect x="4" y="13" width="7" height="7" rx="1.5" fill="currentColor" fill-opacity="0.45" />
                        <rect x="13" y="13" width="7" height="7" rx="1.5" fill="currentColor" />
                    </svg>
                </span>
                <p class="font-display text-lg font-bold tracking-[-0.025em] text-[#F6F5F1] leading-none">
                    DOT-Track
                </p>
            </div>

            <div class="hidden lg:block my-12 space-y-5">
                <h1 class="font-display text-4xl font-bold tracking-[-0.03em] leading-[1.08] text-[#F6F5F1] [text-wrap:balance]">
                    Clients, projects, and deadlines in one ledger.
                </h1>
                <p class="max-w-sm text-sm leading-relaxed text-[#B8B4AA]">
                    Track budgets, monitor due dates, and share status updates from one place.
                </p>
            </div>

            <p class="hidden lg:block text-[11px] font-semibold uppercase tracking-[0.07em] font-tabular text-[#B8B4AA]">
                DOT-Track Studio / {{ now()->year }}
            </p>
        </section>

        <section class="flex min-h-[calc(100dvh-105px)] lg:min-h-dvh items-center justify-center bg-[#F6F5F1] p-6 sm:p-10 lg:col-span-7 lg:p-14">
            <div class="w-full max-w-md">
                <div class="studio-card rounded-2xl p-7 sm:p-9">
                    <div class="mb-7">
                        <h2 class="font-display text-2xl sm:text-[1.75rem] font-bold tracking-[-0.025em] text-[#141413]">
                            Sign in
                        </h2>
                    </div>

                    @if ($errors->any())
                        <div
                            role="alert"
                            class="mb-6 flex items-start gap-2.5 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B]"
                        >
                            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 8v4" />
                                <path d="M12 16h.01" />
                            </svg>
                            <p class="min-w-0 flex-1 font-medium">
                                {{ $errors->first() }}
                            </p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                        @csrf

                        <div class="space-y-1.5">
                            <label for="email" class="block text-sm font-medium text-[#141413]">
                                Email
                            </label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                autocomplete="email"
                                autofocus
                                required
                                placeholder="name@company.com"
                                @class([
                                    'block min-h-11 w-full rounded-lg border bg-white px-3.5 text-sm text-[#141413] placeholder:text-[#57544D]/70 transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#D95D39]/25',
                                    'border-[#DC2626] focus:border-[#DC2626]' => $errors->has('email'),
                                    'border-[#C9C4B8] focus:border-[#D95D39]' => ! $errors->has('email'),
                                ])
                            >
                        </div>

                        <div class="space-y-1.5">
                            <label for="password" class="block text-sm font-medium text-[#141413]">
                                Password
                            </label>
                            <div class="relative">
                                <input
                                    id="password"
                                    name="password"
                                    :type="showPassword ? 'text' : 'password'"
                                    autocomplete="current-password"
                                    required
                                    placeholder="Enter your password"
                                    @class([
                                        'block min-h-11 w-full rounded-lg border bg-white pl-3.5 pr-12 text-sm text-[#141413] placeholder:text-[#57544D]/70 transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#D95D39]/25',
                                        'border-[#DC2626] focus:border-[#DC2626]' => $errors->has('password'),
                                        'border-[#C9C4B8] focus:border-[#D95D39]' => ! $errors->has('password'),
                                    ])
                                >
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                    :title="showPassword ? 'Hide password' : 'Show password'"
                                    :aria-pressed="showPassword.toString()"
                                    class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-[#57544D] hover:text-[#141413] transition-colors duration-150"
                                >
                                    <svg x-show="!showPassword" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    <svg x-show="showPassword" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                                        <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                                        <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                                        <path d="M2 2l20 20" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-0.5">
                            <label for="remember" class="inline-flex min-h-10 items-center gap-2.5 text-sm text-[#57544D] select-none">
                                <input
                                    id="remember"
                                    name="remember"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-[#C9C4B8] accent-[#141413]"
                                >
                                <span>Remember this device</span>
                            </label>
                        </div>

                        <button
                            type="submit"
                            class="flex min-h-11 w-full items-center justify-center rounded-lg bg-[#141413] px-4 text-sm font-medium text-[#F6F5F1] hover:bg-[#2A2927] active:bg-[#141413] transition-colors duration-150"
                        >
                            Sign in
                        </button>
                    </form>
                </div>
            </div>
        </section>
    </div>
</x-layouts.guest>