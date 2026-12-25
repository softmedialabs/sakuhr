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
        <aside class="hidden w-64 shrink-0 flex-col border-r border-border-subtle bg-sidebar lg:flex">
            <div class="flex h-16 items-center border-b border-border-subtle px-5">
                <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2.5 text-base font-semibold tracking-tight text-ink no-underline">
                    @if ($branding->logoUrl())
                        <img
                            src="{{ $branding->logoUrl() }}"
                            alt="{{ $appName }}"
                            width="28"
                            height="28"
                            class="h-7 w-7 rounded object-contain"
                        >
                    @endif
                    <span>{{ $appName }}</span>
                </a>
            </div>

            <nav aria-label="Primary navigation" class="flex-1 overflow-y-auto px-3 py-5">
                @foreach ($visibleNavGroups as $groupName => $items)
                    <div class="{{ $loop->first ? '' : 'mt-6 border-t border-border-subtle pt-5' }}">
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
                                        class="flex min-h-11 items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors {{ $isActive ? 'bg-teal-soft text-teal-primary' : 'text-ink hover:bg-surface hover:text-teal-primary' }}"
                                    >
                                        @if ($icon === 'dashboard')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                                                <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                                                <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                                                <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                                            </svg>
                                        @elseif ($icon === 'clock')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9"></circle>
                                                <path d="M12 7v5l3 2"></path>
                                            </svg>
                                        @elseif ($icon === 'attendance')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                                                <path d="M8 10h8M8 14h5"></path>
                                            </svg>
                                        @elseif ($icon === 'employees')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <circle cx="9" cy="8" r="3"></circle>
                                                <path d="M3 19a6 6 0 0 1 12 0"></path>
                                                <path d="M16 11a3 3 0 1 0 0-6"></path>
                                                <path d="M18 19a5 5 0 0 0-3-4.5"></path>
                                            </svg>
                                        @elseif ($icon === 'departments')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <rect x="9" y="3" width="6" height="5" rx="1"></rect>
                                                <rect x="3" y="16" width="6" height="5" rx="1"></rect>
                                                <rect x="15" y="16" width="6" height="5" rx="1"></rect>
                                                <path d="M12 8v4M6 16v-4h12v4"></path>
                                            </svg>
                                        @elseif ($icon === 'positions')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <rect x="3" y="7" width="18" height="13" rx="2"></rect>
                                                <path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                                            </svg>
                                        @elseif ($icon === 'settings')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <path d="M4 21V7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v14"></path>
                                                <path d="M2 21h20"></path>
                                                <path d="M9 9h2M13 9h2M9 13h2M13 13h2M10 21v-4h4v4"></path>
                                            </svg>
                                        @elseif ($icon === 'schedule')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9"></circle>
                                                <path d="M12 7v5l3 2"></path>
                                            </svg>
                                        @elseif ($icon === 'calendar')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <rect x="3" y="5" width="18" height="16" rx="2"></rect>
                                                <path d="M3 10h18M8 3v4M16 3v4"></path>
                                            </svg>
                                        @elseif ($icon === 'leave')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <rect x="3" y="5" width="18" height="16" rx="2"></rect>
                                                <path d="M3 10h18M8 3v4M16 3v4M9 15l2 2 4-4"></path>
                                            </svg>
                                        @elseif ($icon === 'approvals')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9"></circle>
                                                <path d="M8.5 12.5l2.5 2.5 4.5-5"></path>
                                            </svg>
                                        @elseif ($icon === 'payslip')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <path d="M6 3h12a1 1 0 0 1 1 1v17l-3.5-2-3.5 2-3.5-2-3.5 2V4a1 1 0 0 1 1-1z"></path>
                                                <path d="M9 8h6M9 12h6M9 16h3"></path>
                                            </svg>
                                        @elseif ($icon === 'payroll')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                                <circle cx="12" cy="12" r="3"></circle>
                                                <path d="M6 12h.01M18 12h.01"></path>
                                            </svg>
                                        @elseif ($icon === 'components')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <path d="M12 3l8 4.5-8 4.5-8-4.5L12 3z"></path>
                                                <path d="M4 12l8 4.5 8-4.5"></path>
                                                <path d="M4 16.5L12 21l8-4.5"></path>
                                            </svg>
                                        @elseif ($icon === 'key')
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <circle cx="8" cy="12" r="4"></circle>
                                                <path d="M12 12h9"></path>
                                                <path d="M18 12v3"></path>
                                                <path d="M21 12v2"></path>
                                            </svg>
                                        @else
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9"></circle>
                                                <path d="M12 10v6"></path>
                                                <path d="M12 7h.01"></path>
                                            </svg>
                                        @endif
                                        <span>{{ $item['label'] ?? $item['key'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-border-subtle p-4">
                {{ $slots->render('app.sidebar.footer') }}

                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-teal-primary text-xs font-semibold text-white" aria-hidden="true">
                        {{ $initials !== '' ? $initials : 'U' }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-ink">{{ $userName }}</p>
                        <p class="truncate text-xs text-ink-sidebar-muted">{{ ucfirst($userRole) }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button
                        type="submit"
                        class="flex min-h-10 w-full items-center justify-center rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm font-medium text-ink transition-colors hover:border-teal-primary hover:text-teal-primary active:bg-teal-soft"
                    >
                        Sign out
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-border-subtle bg-surface px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        id="mobile-nav-open"
                        aria-expanded="false"
                        aria-controls="mobile-nav-dialog"
                        aria-label="Open navigation"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-md border border-border-subtle bg-surface text-ink hover:border-teal-primary hover:text-teal-primary lg:hidden"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path d="M4 6h16"></path>
                            <path d="M4 12h16"></path>
                            <path d="M4 18h16"></path>
                        </svg>
                    </button>

                    <span class="truncate text-sm font-semibold text-ink lg:hidden">{{ $appName }}</span>
                </div>

                <div class="flex shrink-0 items-center gap-3">
                    {{ $slots->render('app.header.actions') }}
                    <span class="hidden text-xs font-medium text-ink-muted sm:inline">{{ ucfirst($userRole) }} account</span>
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
        class="mobile-nav-dialog m-0 h-full max-h-full w-72 max-w-[85vw] bg-sidebar p-0 text-ink shadow-xl"
    >
        <div class="flex h-full flex-col">
            <div class="flex h-16 items-center justify-between border-b border-border-subtle px-4">
                <span class="text-base font-semibold text-ink">{{ $appName }}</span>
                <button
                    type="button"
                    id="mobile-nav-close"
                    aria-label="Close navigation"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-md border border-border-subtle bg-surface text-ink hover:border-teal-primary hover:text-teal-primary"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path d="M6 6l12 12"></path>
                        <path d="M18 6l-12 12"></path>
                    </svg>
                </button>
            </div>

            <nav aria-label="Mobile navigation links" class="flex-1 overflow-y-auto px-3 py-5">
                @foreach ($visibleNavGroups as $groupName => $items)
                    <div class="{{ $loop->first ? '' : 'mt-6 border-t border-border-subtle pt-5' }}">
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
                                @endphp
                                <li>
                                    <a
                                        href="{{ $href }}"
                                        wire:navigate
                                        data-mobile-nav-link
                                        @if ($isActive) aria-current="page" @endif
                                        class="flex min-h-11 items-center gap-3 rounded-md px-3 py-2 text-sm font-medium {{ $isActive ? 'bg-teal-soft text-teal-primary' : 'text-ink hover:bg-surface hover:text-teal-primary' }}"
                                    >
                                        <span>{{ $item['label'] ?? $item['key'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-border-subtle p-4">
                <p class="truncate text-sm font-medium text-ink">{{ $userName }}</p>
                <p class="truncate text-xs text-ink-sidebar-muted">{{ ucfirst($userRole) }}</p>

                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button
                        type="submit"
                        class="flex min-h-11 w-full items-center justify-center rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm font-medium text-ink hover:border-teal-primary hover:text-teal-primary"
                    >
                        Sign out
                    </button>
                </form>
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
