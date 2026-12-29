@props([
    'title' => 'Dashboard',
    'subtitle' => null,
    'breadcrumbs' => [],
])

@php
    $user = auth()->user();
    $userName = $user?->name ?? 'Workspace User';
    $userRoleLabel = $user?->role?->label() ?? 'Staff';
    $initials = collect(explode(' ', trim($userName)))
        ->filter()
        ->take(2)
        ->map(static fn (string $part): string => strtoupper(substr($part, 0, 1)))
        ->implode('') ?: 'DT';

    $navItems = [
        [
            'label' => 'Dashboard',
            'href' => route('dashboard'),
            'active' => request()->routeIs('dashboard'),
            'icon' => 'dashboard',
        ],
        [
            'label' => 'Clients',
            'href' => route('clients.index'),
            'active' => request()->routeIs('clients.*'),
            'icon' => 'clients',
        ],
        [
            'label' => 'Projects',
            'href' => route('projects.index'),
            'active' => request()->routeIs('projects.*'),
            'icon' => 'projects',
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} | {{ config('app.name', 'DOT-Track') }}</title>

        <script>
            try {
                if (window.localStorage.getItem('dot_track_sidebar') === 'collapsed') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        </script>

        {{ \Illuminate\Support\Facades\Vite::fonts() }}
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-dvh bg-[#F6F5F1] text-[#141413] font-sans antialiased overflow-x-hidden">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[70] focus:rounded-lg focus:bg-[#141413] focus:px-4 focus:py-2.5 focus:text-sm focus:font-medium focus:text-[#F6F5F1] focus:shadow-lg"
        >
            Skip to main content
        </a>

        <div
            x-data="{
                collapsed: document.documentElement.classList.contains('sidebar-collapsed'),
                mobileOpen: false,
                init() {
                    this.$watch('mobileOpen', (open) => {
                        document.body.classList.toggle('overflow-hidden', open);
                    });
                },
                toggleCollapse() {
                    this.collapsed = !this.collapsed;
                    document.documentElement.classList.toggle('sidebar-collapsed', this.collapsed);
                    try {
                        window.localStorage.setItem('dot_track_sidebar', this.collapsed ? 'collapsed' : 'expanded');
                    } catch (e) {}
                },
                openMobile() {
                    this.mobileOpen = true;
                    this.$nextTick(() => this.$refs.mobileCloseBtn?.focus());
                },
                closeMobile() {
                    if (!this.mobileOpen) return;
                    this.mobileOpen = false;
                    this.$nextTick(() => this.$refs.mobileMenuBtn?.focus());
                }
            }"
            @keydown.escape.window="closeMobile()"
            class="flex min-h-dvh w-full"
        >
            <aside
                aria-label="Primary navigation"
                data-sidebar-rail
                class="hidden lg:flex lg:w-64 lg:shrink-0 lg:flex-col lg:sticky lg:top-0 lg:h-dvh bg-[#141413] text-[#F6F5F1] border-r border-[#2A2927]"
            >
                <div class="flex h-16 items-center justify-between px-4 border-b border-white/10">
                    <a
                        href="{{ route('dashboard') }}"
                        aria-label="DOT-Track Dashboard"
                        data-sidebar-brand
                        class="flex items-center gap-3 min-w-0 rounded-lg focus-visible:outline-[#D95D39]"
                    >
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#D95D39] text-[#141413]" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none">
                                <rect x="4" y="4" width="7" height="7" rx="1.5" fill="currentColor" />
                                <rect x="13" y="4" width="7" height="7" rx="1.5" fill="currentColor" fill-opacity="0.45" />
                                <rect x="4" y="13" width="7" height="7" rx="1.5" fill="currentColor" fill-opacity="0.45" />
                                <rect x="13" y="13" width="7" height="7" rx="1.5" fill="currentColor" />
                            </svg>
                        </span>
                        <span
                            data-sidebar-label
                            class="font-display text-lg font-semibold tracking-[-0.025em] text-[#F6F5F1] truncate"
                        >
                            DOT-Track
                        </span>
                    </a>
                </div>

                <nav class="flex-1 overflow-y-auto px-3 py-5">
                    <p
                        data-sidebar-label
                        class="px-3 mb-2.5 text-[11px] font-medium tracking-[0.06em] uppercase text-[#B8B4AA]"
                    >
                        Workspace
                    </p>

                    <ul class="space-y-1.5" role="list">
                        @foreach ($navItems as $item)
                            <li>
                                <a
                                    href="{{ $item['href'] }}"
                                    title="{{ $item['label'] }}"
                                    aria-label="{{ $item['label'] }}"
                                    @if ($item['active']) aria-current="page" @endif
                                    data-sidebar-center
                                    class="group relative flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors duration-150 {{ $item['active'] ? 'bg-[#2A2927] text-white font-semibold' : 'text-[#B8B4AA] hover:bg-white/6 hover:text-[#F6F5F1]' }}"
                                >
                                    @if ($item['active'])
                                        <span
                                            aria-hidden="true"
                                            class="absolute left-0 top-2.5 bottom-2.5 w-[3px] rounded-r-full bg-[#D95D39]"
                                        ></span>
                                    @endif

                                    @if ($item['icon'] === 'dashboard')
                                        <svg class="h-5 w-5 shrink-0 {{ $item['active'] ? 'text-[#D95D39]' : 'text-[#B8B4AA] group-hover:text-[#F6F5F1]' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="3" y="3" width="7" height="9" rx="1.5" />
                                            <rect x="14" y="3" width="7" height="5" rx="1.5" />
                                            <rect x="14" y="12" width="7" height="9" rx="1.5" />
                                            <rect x="3" y="16" width="7" height="5" rx="1.5" />
                                        </svg>
                                    @elseif ($item['icon'] === 'clients')
                                        <svg class="h-5 w-5 shrink-0 {{ $item['active'] ? 'text-[#D95D39]' : 'text-[#B8B4AA] group-hover:text-[#F6F5F1]' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                            <circle cx="9" cy="7" r="4" />
                                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                        </svg>
                                    @else
                                        <svg class="h-5 w-5 shrink-0 {{ $item['active'] ? 'text-[#D95D39]' : 'text-[#B8B4AA] group-hover:text-[#F6F5F1]' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z" />
                                            <path d="M8 13h8" />
                                            <path d="M8 16h5" />
                                        </svg>
                                    @endif

                                    <span data-sidebar-label class="truncate">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <div class="border-t border-white/10 p-3 space-y-2.5">
                    <div data-sidebar-footer-row class="flex items-center justify-end">
                        <button
                            type="button"
                            @click="toggleCollapse()"
                            :aria-expanded="(!collapsed).toString()"
                            :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                            :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-[#B8B4AA] hover:bg-white/10 hover:text-[#F6F5F1] transition-colors duration-150"
                        >
                            <svg
                                data-sidebar-chevron
                                class="h-4 w-4 shrink-0"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M15 18l-6-6 6-6" />
                                <path d="M19 5v14" />
                            </svg>
                        </button>
                    </div>

                    <div
                        data-sidebar-profile
                        class="flex items-center justify-between gap-2.5 rounded-xl bg-white/[0.04] border border-white/10 p-2.5"
                    >
                        <div data-sidebar-center class="flex items-center gap-2.5 min-w-0 flex-1">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#2A2927] border border-white/10 text-xs font-semibold font-tabular text-[#F6F5F1]"
                                aria-hidden="true"
                            >
                                {{ $initials }}
                            </span>
                            <div data-sidebar-label class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-[#F6F5F1]">{{ $userName }}</p>
                                <p class="truncate text-[11px] font-medium text-[#B8B4AA]">{{ $userRoleLabel }}</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                            @csrf
                            <button
                                type="submit"
                                title="Sign out"
                                aria-label="Sign out"
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-white/10 text-[#B8B4AA] hover:border-white/20 hover:bg-white/10 hover:text-[#F6F5F1] active:bg-white/15 transition-colors duration-150"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                    <path d="M16 17l5-5-5-5" />
                                    <path d="M21 12H9" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            <div
                x-show="mobileOpen"
                x-cloak
                x-transition:enter="transition-opacity ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="closeMobile()"
                class="fixed inset-0 z-40 bg-[#141413]/55 lg:hidden"
                aria-hidden="true"
            ></div>

            <aside
                x-show="mobileOpen"
                x-cloak
                x-transition:enter="transition-transform ease-out duration-200"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition-transform ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                role="dialog"
                aria-modal="true"
                aria-label="Mobile navigation"
                class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col bg-[#141413] text-[#F6F5F1] border-r border-[#2A2927] shadow-xl lg:hidden motion-reduce:transition-none"
            >
                <div class="flex h-16 items-center justify-between px-4 border-b border-white/10">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#D95D39] text-[#141413]" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none">
                                <rect x="4" y="4" width="7" height="7" rx="1.5" fill="currentColor" />
                                <rect x="13" y="4" width="7" height="7" rx="1.5" fill="currentColor" fill-opacity="0.45" />
                                <rect x="4" y="13" width="7" height="7" rx="1.5" fill="currentColor" fill-opacity="0.45" />
                                <rect x="13" y="13" width="7" height="7" rx="1.5" fill="currentColor" />
                            </svg>
                        </span>
                        <span class="font-display text-lg font-semibold tracking-[-0.025em] text-[#F6F5F1]">DOT-Track</span>
                    </a>

                    <button
                        type="button"
                        x-ref="mobileCloseBtn"
                        @click="closeMobile()"
                        aria-label="Close navigation menu"
                        class="flex h-11 w-11 items-center justify-center rounded-lg text-[#B8B4AA] hover:bg-white/10 hover:text-white"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6L6 18" />
                            <path d="M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <nav class="flex-1 overflow-y-auto px-3 py-5">
                    <p class="px-3 mb-2.5 text-[11px] font-medium tracking-[0.06em] uppercase text-[#B8B4AA]">Workspace</p>
                    <ul class="space-y-1.5" role="list">
                        @foreach ($navItems as $item)
                            <li>
                                <a
                                    href="{{ $item['href'] }}"
                                    @if ($item['active']) aria-current="page" @endif
                                    class="relative flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium {{ $item['active'] ? 'bg-[#2A2927] text-white font-semibold' : 'text-[#B8B4AA] hover:bg-white/6 hover:text-[#F6F5F1]' }}"
                                >
                                    @if ($item['active'])
                                        <span aria-hidden="true" class="absolute left-0 top-2.5 bottom-2.5 w-[3px] rounded-r-full bg-[#D95D39]"></span>
                                    @endif

                                    @if ($item['icon'] === 'dashboard')
                                        <svg class="h-5 w-5 shrink-0 {{ $item['active'] ? 'text-[#D95D39]' : 'text-[#B8B4AA]' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="3" y="3" width="7" height="9" rx="1.5" />
                                            <rect x="14" y="3" width="7" height="5" rx="1.5" />
                                            <rect x="14" y="12" width="7" height="9" rx="1.5" />
                                            <rect x="3" y="16" width="7" height="5" rx="1.5" />
                                        </svg>
                                    @elseif ($item['icon'] === 'clients')
                                        <svg class="h-5 w-5 shrink-0 {{ $item['active'] ? 'text-[#D95D39]' : 'text-[#B8B4AA]' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                            <circle cx="9" cy="7" r="4" />
                                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                        </svg>
                                    @else
                                        <svg class="h-5 w-5 shrink-0 {{ $item['active'] ? 'text-[#D95D39]' : 'text-[#B8B4AA]' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z" />
                                            <path d="M8 13h8" />
                                            <path d="M8 16h5" />
                                        </svg>
                                    @endif

                                    <span>{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <div class="border-t border-white/10 p-3">
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-white/[0.04] border border-white/10 p-3">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#2A2927] border border-white/10 text-xs font-semibold font-tabular text-[#F6F5F1]" aria-hidden="true">
                                {{ $initials }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-[#F6F5F1]">{{ $userName }}</p>
                                <p class="truncate text-[11px] font-medium text-[#B8B4AA]">{{ $userRoleLabel }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                            @csrf
                            <button
                                type="submit"
                                title="Sign out"
                                aria-label="Sign out"
                                class="flex h-10 w-10 items-center justify-center rounded-lg border border-white/10 text-[#B8B4AA] hover:border-white/20 hover:bg-white/10 hover:text-[#F6F5F1]"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                    <path d="M16 17l5-5-5-5" />
                                    <path d="M21 12H9" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-30 border-b border-[#E6E3DC] bg-[#F6F5F1]/95 backdrop-blur-sm">
                    <div class="mx-auto flex w-full max-w-[1440px] flex-wrap items-center justify-between gap-4 px-5 sm:px-8 lg:px-10 xl:px-12 py-4 sm:py-5">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <button
                                type="button"
                                x-ref="mobileMenuBtn"
                                @click="openMobile()"
                                :aria-expanded="mobileOpen.toString()"
                                aria-label="Open navigation menu"
                                class="inline-flex lg:hidden h-11 w-11 items-center justify-center rounded-lg border border-[#C9C4B8] bg-white text-[#141413] hover:bg-[#EFECE5] shrink-0"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M4 6h16" />
                                    <path d="M4 12h16" />
                                    <path d="M4 18h16" />
                                </svg>
                            </button>

                            <div class="min-w-0">
                                @if (!empty($breadcrumbs))
                                    <nav aria-label="Breadcrumb" class="mb-0.5 flex flex-wrap items-center gap-1.5 text-[11px] font-medium uppercase tracking-[0.07em] text-[#57544D]">
                                        @foreach ($breadcrumbs as $crumb)
                                            @if (!empty($crumb['href']))
                                                <a href="{{ $crumb['href'] }}" class="hover:text-[#141413] underline-offset-2 hover:underline">
                                                    {{ $crumb['label'] }}
                                                </a>
                                            @else
                                                <span class="text-[#141413] font-semibold">{{ $crumb['label'] }}</span>
                                            @endif
                                            @if (!$loop->last)
                                                <span aria-hidden="true" class="text-[#C9C4B8]">/</span>
                                            @endif
                                        @endforeach
                                    </nav>
                                @endif

                                @isset($header)
                                    {{ $header }}
                                @else
                                    <h1 class="font-display text-xl sm:text-2xl font-bold tracking-[-0.025em] text-[#141413] leading-tight [text-wrap:balance] truncate">
                                        {{ $title }}
                                    </h1>
                                @endisset
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-2.5 sm:gap-3">
                            <button
                                type="button"
                                @click="$dispatch('open-command-palette')"
                                aria-label="Command palette"
                                title="Quick jump (Cmd+K)"
                                class="inline-flex h-11 sm:h-10 items-center gap-2 rounded-lg border border-[#C9C4B8] bg-white px-3 text-sm text-[#57544D] hover:border-[#141413] hover:text-[#141413] transition-colors duration-150"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7" />
                                    <path d="M21 21l-4.35-4.35" />
                                </svg>
                                <kbd class="hidden sm:inline-flex items-center rounded border border-[#E6E3DC] bg-[#F6F5F1] px-1.5 py-0.5 font-tabular text-[11px] font-medium text-[#57544D]">
                                    ⌘K
                                </kbd>
                            </button>

                            @isset($actions)
                                <div class="flex items-center gap-2.5">
                                    {{ $actions }}
                                </div>
                            @endisset
                        </div>
                    </div>
                </header>

                <main id="main-content" class="mx-auto w-full max-w-[1440px] flex-1 min-w-0 px-5 sm:px-8 lg:px-10 xl:px-12 py-7 sm:py-9 lg:py-10">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <x-toast />
        <x-command-palette />
        <x-confirm-modal />
        @stack('scripts')
    </body>
</html>
