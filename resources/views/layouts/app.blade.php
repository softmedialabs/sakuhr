@php
    $branding = app(\App\Contracts\BrandingResolverContract::class);
    $navigation = app(\App\Support\Extensions\NavigationRegistry::class);
    $slots = app(\App\Support\Extensions\ExtensionSlots::class);
    $appName = $branding->appName();
    $navGroups = $navigation->all();
    $visibleNavGroups = [];

    foreach ($navGroups as $groupName => $items) {
        $visibleItems = [];

        foreach ($items as $item) {
            $routeName = is_string($item['route'] ?? null) ? $item['route'] : null;

            if (! $routeName || ! Route::has($routeName)) {
                continue;
            }

            $ability = is_string($item['ability'] ?? null) ? $item['ability'] : null;
            $abilityTarget = $item['ability_target'] ?? null;

            if ($ability !== null) {
                $allowed = $abilityTarget !== null
                    ? Gate::allows($ability, $abilityTarget)
                    : Gate::allows($ability);

                if (! $allowed) {
                    continue;
                }
            }

            $visibleItems[] = $item;
        }

        if ($visibleItems !== []) {
            $visibleNavGroups[$groupName] = $visibleItems;
        }
    }

    $currentUser = auth()->user();
    $userName = $currentUser?->name ?? 'User';
    $userRole = $currentUser?->role ?? 'employee';
    $initials = collect(explode(' ', trim($userName)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $pageHeading = $title ?? trim((string) View::yieldContent('title', 'Dashboard'));
    $pageTitle = $pageHeading !== '' ? $pageHeading.' | '.$appName : $appName;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <div class="flex min-h-screen w-full">
        <aside class="hidden w-64 shrink-0 flex-col border-r border-sidebar-border bg-sidebar text-sidebar-ink lg:flex">
            <div class="flex h-16 items-center border-b border-sidebar-border px-5">
                <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex min-h-11 items-center gap-3 text-base font-bold tracking-tight text-sidebar-ink no-underline">
                    @if ($branding->logoUrl())
                        <img
                            src="{{ $branding->logoUrl() }}"
                            alt="{{ $appName }}"
                            width="32"
                            height="32"
                            class="h-8 w-8 rounded-lg object-contain"
                        >
                    @else
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-primary text-white" aria-hidden="true">
                            <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="4" y="4" width="16" height="16" rx="4"></rect>
                                <path d="M8.5 12h7"></path>
                                <path d="M8.5 15.5h4.5"></path>
                                <path d="M8.5 8.5h7"></path>
                            </svg>
                        </span>
                    @endif
                    <span>{{ $appName }}</span>
                </a>
            </div>

            <nav aria-label="Primary navigation" class="flex-1 overflow-y-auto px-3 py-5">
                @foreach ($visibleNavGroups as $groupName => $items)
                    <div class="{{ $loop->first ? '' : 'mt-6 pt-1' }}">
                        <p class="mb-2 px-3 text-xs font-medium text-ink-sidebar-muted">
                            {{ $groupName === 'primary' ? 'Workspace' : ucfirst($groupName) }}
                        </p>
                        <ul class="space-y-1">
                            @foreach ($items as $item)
                                @php
                                    $routeName = (string) $item['route'];
                                    $activePattern = is_string($item['active'] ?? null) ? $item['active'] : $routeName;
                                    $href = route($routeName);
                                    $isActive = request()->routeIs($activePattern);
                                    $icon = (string) ($item['icon'] ?? '');
                                @endphp
                                <li>
                                    <a
                                        href="{{ $href }}"
                                        wire:navigate
                                        @if ($isActive) aria-current="page" @endif
                                        class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium {{ $isActive ? 'bg-sidebar-surface text-sidebar-ink' : 'text-sidebar-link hover:bg-sidebar-hover hover:text-sidebar-ink' }}"
                                    >
                                        <span class="{{ $isActive ? 'text-sidebar-active' : 'text-ink-sidebar-muted' }}">
                                            @include('partials.nav-icon', ['name' => $icon])
                                        </span>
                                        <span class="truncate">{{ $item['label'] ?? $item['key'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-sidebar-border p-4">
                {{ $slots->render('app.sidebar.footer') }}

                <div class="rounded-xl bg-sidebar-hover p-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-teal-primary text-xs font-bold text-white" aria-hidden="true">
                            {{ $initials !== '' ? $initials : 'U' }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-sidebar-ink">{{ $userName }}</p>
                            <p class="truncate text-xs text-ink-sidebar-muted">{{ ucfirst($userRole) }}</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf
                        <button
                            type="submit"
                            class="flex min-h-10 w-full items-center justify-center gap-2 rounded-lg border border-sidebar-border bg-sidebar px-3 py-1.5 text-xs font-semibold text-sidebar-link hover:border-sidebar-active/50 hover:text-sidebar-ink"
                        >
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                <path d="M16 17l5-5-5-5"></path>
                                <path d="M21 12H9"></path>
                            </svg>
                            <span>Sign out</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-border-subtle bg-surface/95 px-4 backdrop-blur-sm sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        id="mobile-nav-open"
                        aria-expanded="false"
                        aria-controls="mobile-nav-dialog"
                        aria-label="Open navigation"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-border-subtle bg-surface text-ink hover:border-teal-primary hover:text-teal-primary lg:hidden"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>

                    <span class="truncate text-sm font-bold text-ink lg:hidden">{{ $appName }}</span>

                    <div class="hidden min-w-0 items-center gap-2 text-sm lg:flex">
                        <span class="text-ink-muted">{{ $appName }}</span>
                        <span class="text-border-subtle" aria-hidden="true">/</span>
                        <span class="truncate font-semibold text-ink">{{ $pageHeading }}</span>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-3">
                    {{ $slots->render('app.header.actions') }}

                    @if (Route::has('attendance.clock') && ! request()->routeIs('attendance.clock'))
                        <a
                            href="{{ route('attendance.clock') }}"
                            wire:navigate
                            class="hidden min-h-9 items-center gap-2 rounded-lg bg-teal-soft px-3 py-1.5 text-xs font-semibold text-teal-hover hover:bg-teal-border/40 sm:inline-flex"
                        >
                            @include('partials.nav-icon', ['name' => 'clock', 'class' => 'h-3.5 w-3.5'])
                            <span>Clock In / Out</span>
                        </a>
                    @endif

                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-border-subtle bg-surface-subtle px-2.5 py-1 text-xs font-semibold text-ink-muted">
                        <span class="h-1.5 w-1.5 rounded-full bg-teal-primary" aria-hidden="true"></span>
                        <span>{{ ucfirst($userRole) }}</span>
                    </span>
                </div>
            </header>

            <main id="main-content" tabindex="-1" class="min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div class="mx-auto w-full max-w-6xl">
                    @hasSection('content')
                        @yield('content')
                    @else
                        {{ $slot ?? '' }}
                    @endif
                </div>
            </main>

            <footer class="border-t border-border-subtle bg-surface px-4 py-4 text-xs text-ink-muted sm:px-6 lg:px-8">
                <div class="mx-auto flex max-w-6xl flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>{!! $branding->attributionHtml() !!}</div>
                    <div>{{ $slots->render('app.footer') }}</div>
                </div>
            </footer>
        </div>
    </div>

    <dialog
        id="mobile-nav-dialog"
        aria-label="Mobile navigation"
        class="mobile-nav-dialog m-0 h-full max-h-full w-72 max-w-[85vw] border-r border-sidebar-border bg-sidebar p-0 text-sidebar-ink shadow-xl"
    >
        <div class="flex h-full flex-col">
            <div class="flex h-16 items-center justify-between border-b border-sidebar-border px-4">
                <span class="inline-flex items-center gap-2.5 text-base font-bold text-sidebar-ink">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-primary text-white" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="4" width="16" height="16" rx="4"></rect>
                            <path d="M8.5 12h7M8.5 15.5h4.5M8.5 8.5h7"></path>
                        </svg>
                    </span>
                    <span>{{ $appName }}</span>
                </span>
                <button
                    type="button"
                    id="mobile-nav-close"
                    aria-label="Close navigation"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-sidebar-border bg-sidebar-hover text-sidebar-ink hover:border-sidebar-active/60"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="M6 6l12 12M18 6l-12 12"></path>
                    </svg>
                </button>
            </div>

            <nav aria-label="Mobile navigation links" class="flex-1 overflow-y-auto px-3 py-5">
                @foreach ($visibleNavGroups as $groupName => $items)
                    <div class="{{ $loop->first ? '' : 'mt-6 pt-1' }}">
                        <p class="mb-2 px-3 text-xs font-medium text-ink-sidebar-muted">
                            {{ $groupName === 'primary' ? 'Workspace' : ucfirst($groupName) }}
                        </p>
                        <ul class="space-y-1">
                            @foreach ($items as $item)
                                @php
                                    $routeName = (string) $item['route'];
                                    $activePattern = is_string($item['active'] ?? null) ? $item['active'] : $routeName;
                                    $href = route($routeName);
                                    $isActive = request()->routeIs($activePattern);
                                    $icon = (string) ($item['icon'] ?? '');
                                @endphp
                                <li>
                                    <a
                                        href="{{ $href }}"
                                        wire:navigate
                                        data-mobile-nav-link
                                        @if ($isActive) aria-current="page" @endif
                                        class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium {{ $isActive ? 'bg-sidebar-surface text-sidebar-ink' : 'text-sidebar-link hover:bg-sidebar-hover hover:text-sidebar-ink' }}"
                                    >
                                        <span class="{{ $isActive ? 'text-sidebar-active' : 'text-ink-sidebar-muted' }}">
                                            @include('partials.nav-icon', ['name' => $icon])
                                        </span>
                                        <span class="truncate">{{ $item['label'] ?? $item['key'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-sidebar-border p-4">
                <div class="rounded-xl bg-sidebar-hover p-3">
                    <p class="truncate text-sm font-semibold text-sidebar-ink">{{ $userName }}</p>
                    <p class="truncate text-xs text-ink-sidebar-muted">{{ ucfirst($userRole) }}</p>

                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf
                        <button
                            type="submit"
                            class="flex min-h-11 w-full items-center justify-center rounded-lg border border-sidebar-border bg-sidebar px-3 py-2 text-xs font-semibold text-sidebar-link hover:border-sidebar-active/50 hover:text-sidebar-ink"
                        >
                            Sign out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </dialog>

    @livewireScripts
    <script data-navigate-once>
        (function () {
            function bindMobileNav() {
                var dialog = document.getElementById('mobile-nav-dialog');
                var openButton = document.getElementById('mobile-nav-open');
                var closeButton = document.getElementById('mobile-nav-close');

                if (!dialog || !openButton || !closeButton || openButton.dataset.bound === 'true') {
                    return;
                }

                openButton.dataset.bound = 'true';

                openButton.addEventListener('click', function () {
                    if (typeof dialog.showModal === 'function' && !dialog.open) {
                        dialog.showModal();
                        openButton.setAttribute('aria-expanded', 'true');
                    }
                });

                closeButton.addEventListener('click', function () {
                    if (dialog.open) {
                        dialog.close();
                    }
                });

                dialog.addEventListener('click', function (event) {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });

                dialog.addEventListener('close', function () {
                    openButton.setAttribute('aria-expanded', 'false');
                });

                dialog.querySelectorAll('[data-mobile-nav-link]').forEach(function (link) {
                    link.addEventListener('click', function () {
                        if (dialog.open) {
                            dialog.close();
                        }
                    });
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', bindMobileNav);
            } else {
                bindMobileNav();
            }

            document.addEventListener('livewire:navigated', bindMobileNav);
        })();
    </script>
</body>
</html>
