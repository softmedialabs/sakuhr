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
<html lang="en" data-theme="sakuhr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-base-200 text-base-content antialiased">
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <div class="flex min-h-screen w-full">
        <aside class="hidden w-64 shrink-0 flex-col border-r border-sidebar-border bg-neutral text-neutral-content lg:flex">
            <div class="flex h-16 items-center border-b border-sidebar-border px-5">
                <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex min-h-11 items-center gap-3 text-base font-bold tracking-tight text-neutral-content no-underline">
                    @if ($branding->logoUrl())
                        <img
                            src="{{ $branding->logoUrl() }}"
                            alt="{{ $appName }}"
                            width="32"
                            height="32"
                            class="h-8 w-8 rounded-lg object-contain"
                        >
                    @else
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary text-primary-content" aria-hidden="true">
                            <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="4" y="4" width="16" height="16" rx="4"></rect>
                                <path d="M8.5 12h7M8.5 15.5h4.5M8.5 8.5h7"></path>
                            </svg>
                        </span>
                    @endif
                    <span>{{ $appName }}</span>
                </a>
            </div>

            <nav aria-label="Primary navigation" class="flex-1 overflow-y-auto px-3 py-4">
                @foreach ($visibleNavGroups as $groupName => $items)
                    <div class="{{ $loop->first ? '' : 'mt-5' }}">
                        <p class="mb-1.5 px-3 text-xs font-medium text-ink-sidebar-muted">
                            {{ $groupName === 'primary' ? 'Workspace' : ucfirst($groupName) }}
                        </p>
                        <ul class="menu menu-md w-full gap-0.5 p-0">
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
                                        class="min-h-11 rounded-xl px-3 font-medium {{ $isActive ? 'bg-sidebar-surface text-sidebar-ink' : 'text-sidebar-link hover:bg-sidebar-hover hover:text-sidebar-ink' }}"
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
                        <div class="avatar avatar-placeholder shrink-0" aria-hidden="true">
                            <div class="w-9 rounded-lg bg-primary text-xs font-bold text-primary-content">
                                <span>{{ $initials !== '' ? $initials : 'U' }}</span>
                            </div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-sidebar-ink">{{ $userName }}</p>
                            <p class="truncate text-xs text-ink-sidebar-muted">{{ ucfirst($userRole) }}</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf
                        <button
                            type="submit"
                            class="btn btn-sm btn-outline min-h-10 w-full border-sidebar-border bg-neutral text-sidebar-link hover:border-sidebar-active/60 hover:bg-sidebar-surface hover:text-sidebar-ink"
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
            <header class="navbar sticky top-0 z-20 min-h-16 border-b border-base-300 bg-base-100/95 px-4 backdrop-blur-sm sm:px-6 lg:px-8">
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <button
                        type="button"
                        id="mobile-nav-open"
                        aria-expanded="false"
                        aria-controls="mobile-nav-dialog"
                        aria-label="Open navigation"
                        class="btn btn-square btn-ghost h-11 w-11 border border-base-300 lg:hidden"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>

                    <span class="truncate text-sm font-bold text-base-content lg:hidden">{{ $appName }}</span>

                    <div class="breadcrumbs hidden p-0 text-sm lg:block">
                        <ul>
                            <li class="text-ink-muted">{{ $appName }}</li>
                            <li class="font-semibold text-base-content">{{ $pageHeading }}</li>
                        </ul>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2.5">
                    {{ $slots->render('app.header.actions') }}

                    @if (Route::has('attendance.clock') && ! request()->routeIs('attendance.clock'))
                        <a
                            href="{{ route('attendance.clock') }}"
                            wire:navigate
                            class="btn btn-sm hidden min-h-9 border-teal-border bg-teal-soft font-semibold text-teal-hover hover:bg-teal-border/40 sm:inline-flex"
                        >
                            @include('partials.nav-icon', ['name' => 'clock', 'class' => 'h-3.5 w-3.5'])
                            <span>Clock In / Out</span>
                        </a>
                    @endif

                    <span class="badge badge-outline border-base-300 bg-base-100 px-3 py-2.5 text-xs font-semibold text-ink-muted">
                        <span class="h-1.5 w-1.5 rounded-full bg-primary" aria-hidden="true"></span>
                        {{ ucfirst($userRole) }}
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

            <footer class="border-t border-base-300 bg-base-100 px-4 py-4 text-xs text-ink-muted sm:px-6 lg:px-8">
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
        class="mobile-nav-dialog m-0 h-full max-h-full w-72 max-w-[85vw] border-r border-sidebar-border bg-neutral p-0 text-neutral-content shadow-xl"
    >
        <div class="flex h-full flex-col">
            <div class="flex h-16 items-center justify-between border-b border-sidebar-border px-4">
                <span class="inline-flex items-center gap-2.5 text-base font-bold text-sidebar-ink">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary text-primary-content" aria-hidden="true">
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
                    class="btn btn-square btn-ghost h-11 w-11 border border-sidebar-border bg-sidebar-hover text-sidebar-ink hover:border-sidebar-active/60"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="M6 6l12 12M18 6l-12 12"></path>
                    </svg>
                </button>
            </div>

            <nav aria-label="Mobile navigation links" class="flex-1 overflow-y-auto px-3 py-4">
                @foreach ($visibleNavGroups as $groupName => $items)
                    <div class="{{ $loop->first ? '' : 'mt-5' }}">
                        <p class="mb-1.5 px-3 text-xs font-medium text-ink-sidebar-muted">
                            {{ $groupName === 'primary' ? 'Workspace' : ucfirst($groupName) }}
                        </p>
                        <ul class="menu menu-md w-full gap-0.5 p-0">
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
                                        class="min-h-11 rounded-xl px-3 font-medium {{ $isActive ? 'bg-sidebar-surface text-sidebar-ink' : 'text-sidebar-link hover:bg-sidebar-hover hover:text-sidebar-ink' }}"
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
                            class="btn btn-sm btn-outline min-h-11 w-full border-sidebar-border bg-neutral text-sidebar-link hover:border-sidebar-active/60 hover:bg-sidebar-surface hover:text-sidebar-ink"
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
