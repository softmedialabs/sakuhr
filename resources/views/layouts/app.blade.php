@php
    $branding = app(\App\Contracts\BrandingResolverContract::class);
    $navigation = app(\App\Support\Extensions\NavigationRegistry::class);
    $slots = app(\App\Support\Extensions\ExtensionSlots::class);
    $appName = $branding->appName();

    $resolvedNav = \App\Support\Extensions\NavigationTree::resolve($navigation->all());
    $primaryItems = $resolvedNav['groups']['primary'] ?? [];
    $systemItems = $resolvedNav['groups']['system'] ?? [];
    $extraGroups = array_diff_key($resolvedNav['groups'], ['primary' => true, 'system' => true]);
    $railTopItems = [...$primaryItems];

    foreach ($extraGroups as $extraItems) {
        foreach ($extraItems as $extraItem) {
            $railTopItems[] = $extraItem;
        }
    }

    $allRailItems = [...$railTopItems, ...$systemItems];
    $activeRailKey = $resolvedNav['activeRailKey'] ?? '';
    $activeRailItem = $resolvedNav['activeRailItem'];
    $searchableItems = $resolvedNav['searchable'];
    $railSubPanels = [];

    foreach ($allRailItems as $railItem) {
        if (($railItem['children'] ?? []) !== []) {
            $railSubPanels[(string) $railItem['key']] = $railItem;
        }
    }

    $initialHasPanel = is_array($activeRailItem) && ($activeRailItem['children'] ?? []) !== [];
    $currentUser = auth()->user();
    $userName = $currentUser?->name ?? 'User';
    $userRole = $currentUser?->role ?? 'employee';
    $initials = collect(explode(' ', trim($userName)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $settings = \App\Models\CompanySetting::query()->first();
    $timezone = is_string($settings?->timezone) && $settings->timezone !== ''
        ? $settings->timezone
        : (string) config('app.timezone', 'Asia/Jakarta');
    $pageHeading = $title ?? trim((string) View::yieldContent('title', 'Dashboard'));
    $pageTitle = $pageHeading !== '' ? $pageHeading.' | '.$appName : $appName;

    $topQuickItems = collect($primaryItems)->take(4)->all();
@endphp
<!DOCTYPE html>
<html lang="en" data-theme="sakuhr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-[#f5f7f9] text-base-content antialiased">
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <div
        class="flex min-h-screen w-full"
        x-data="{
            activePanel: @js($initialHasPanel ? $activeRailKey : null),
            togglePanel(key) {
                this.activePanel = this.activePanel === key ? null : key;
            },
            closePanel() {
                this.activePanel = null;
            },
            searchOpen: false,
            searchQuery: '',
            items: @js($searchableItems),
            get filteredItems() {
                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return this.items.slice(0, 8);
                return this.items.filter(i => i.label.toLowerCase().includes(q) || i.path.toLowerCase().includes(q)).slice(0, 8);
            },
            openSearch() {
                this.searchOpen = true;
                this.$nextTick(() => this.$refs.quickSearchInput?.focus());
            },
            closeSearch() {
                this.searchOpen = false;
                this.searchQuery = '';
            },
            goFirst() {
                if (this.filteredItems.length > 0) {
                    const href = this.filteredItems[0].href;
                    this.closeSearch();
                    if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                        window.Livewire.navigate(href);
                    } else {
                        window.location.href = href;
                    }
                }
            }
        }"
        @keydown.window.ctrl.k.prevent="openSearch()"
        @keydown.window.meta.k.prevent="openSearch()"
        @keydown.window.escape="closeSearch()"
    >
        <aside class="sticky top-0 hidden h-screen w-[92px] shrink-0 flex-col items-center justify-between border-r border-base-300 bg-base-100 py-4 lg:flex" aria-label="Main modules">
            <div class="flex w-full flex-col items-center gap-4">
                <a
                    href="{{ route('dashboard') }}"
                    wire:navigate
                    aria-label="{{ $appName }} Home"
                    class="flex h-11 w-11 items-center justify-center rounded-xl transition-transform hover:scale-105"
                >
                    @if ($branding->logoUrl())
                        <img src="{{ $branding->logoUrl() }}" alt="{{ $appName }}" width="40" height="40" class="h-10 w-10 rounded-xl object-contain">
                    @else
                        @include('partials.brand-logo', ['size' => 'h-10 w-10'])
                    @endif
                </a>

                <nav aria-label="Primary navigation" class="flex w-full flex-col items-center gap-1 px-1.5">
                    @foreach ($railTopItems as $item)
                        @php
                            $key = (string) $item['key'];
                            $hasChildren = ($item['children'] ?? []) !== [];
                            $isCurrent = $item['is_active'];
                            $icon = (string) ($item['icon'] ?? '');
                        @endphp
                        @if ($hasChildren)
                            <button
                                type="button"
                                @click="togglePanel(@js($key))"
                                :aria-expanded="(activePanel === @js($key)).toString()"
                                aria-controls="sub-sidebar"
                                class="flex w-full flex-col items-center justify-center gap-1.5 rounded-xl px-1 py-2.5 text-[11px] font-medium transition-colors"
                                :class="activePanel === @js($key) || @js($isCurrent) ? 'bg-teal-soft text-primary' : 'text-ink-muted hover:bg-base-200 hover:text-base-content'"
                            >
                                @include('partials.nav-icon', ['name' => $icon, 'class' => 'h-6 w-6'])
                                <span class="text-center leading-tight whitespace-nowrap">{{ $item['label'] }}</span>
                            </button>
                        @else
                            <a
                                href="{{ $item['href'] }}"
                                wire:navigate
                                @if ($isCurrent) aria-current="page" @endif
                                class="flex w-full flex-col items-center justify-center gap-1.5 rounded-xl px-1 py-2.5 text-[11px] font-medium no-underline transition-colors {{ $isCurrent ? 'bg-teal-soft text-primary' : 'text-ink-muted hover:bg-base-200 hover:text-base-content' }}"
                            >
                                @include('partials.nav-icon', ['name' => $icon, 'class' => 'h-6 w-6'])
                                <span class="text-center leading-tight whitespace-nowrap">{{ $item['label'] }}</span>
                            </a>
                        @endif
                    @endforeach
                </nav>
            </div>

            <div class="flex w-full flex-col items-center gap-1 border-t border-base-300/70 px-1.5 pt-3">
                @foreach ($systemItems as $item)
                    @php
                        $key = (string) $item['key'];
                        $hasChildren = ($item['children'] ?? []) !== [];
                        $isCurrent = $item['is_active'];
                        $icon = (string) ($item['icon'] ?? '');
                    @endphp
                    @if ($hasChildren)
                        <button
                            type="button"
                            @click="togglePanel(@js($key))"
                            :aria-expanded="(activePanel === @js($key)).toString()"
                            aria-controls="sub-sidebar"
                            class="flex w-full flex-col items-center justify-center gap-1.5 rounded-xl px-1 py-2.5 text-[11px] font-medium transition-colors"
                            :class="activePanel === @js($key) || @js($isCurrent) ? 'bg-teal-soft text-primary' : 'text-ink-muted hover:bg-base-200 hover:text-base-content'"
                        >
                            @include('partials.nav-icon', ['name' => $icon, 'class' => 'h-6 w-6'])
                            <span class="text-center leading-tight whitespace-nowrap">{{ $item['label'] }}</span>
                        </button>
                    @else
                        <a
                            href="{{ $item['href'] }}"
                            wire:navigate
                            @if ($isCurrent) aria-current="page" @endif
                            class="flex w-full flex-col items-center justify-center gap-1.5 rounded-xl px-1 py-2.5 text-[11px] font-medium no-underline transition-colors {{ $isCurrent ? 'bg-teal-soft text-primary' : 'text-ink-muted hover:bg-base-200 hover:text-base-content' }}"
                        >
                            @include('partials.nav-icon', ['name' => $icon, 'class' => 'h-6 w-6'])
                            <span class="text-center leading-tight whitespace-nowrap">{{ $item['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </aside>

        @if ($railSubPanels !== [])
            <aside
                id="sub-sidebar"
                x-show="activePanel !== null"
                x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 -translate-x-2"
                x-transition:enter-end="opacity-100 translate-x-0"
                aria-label="Section navigation"
                class="sticky top-0 hidden h-screen w-[228px] shrink-0 flex-col border-r border-base-300 bg-base-100 lg:flex"
            >
                @foreach ($railSubPanels as $panelKey => $panelItem)
                    <div x-show="activePanel === @js($panelKey)" class="flex h-full flex-col">
                        <div class="flex h-16 items-center justify-between border-b border-base-300 px-4">
                            <span class="text-sm font-bold tracking-tight text-base-content">{{ $panelItem['label'] }}</span>
                            <button
                                type="button"
                                @click="closePanel()"
                                aria-label="Collapse sub-menu"
                                class="btn btn-ghost btn-xs btn-square text-ink-muted hover:text-base-content"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M15 18l-6-6 6-6"></path>
                                </svg>
                            </button>
                        </div>

                        <nav aria-label="{{ $panelItem['label'] }} navigation" class="flex-1 space-y-1 overflow-y-auto p-3">
                            @foreach ($panelItem['children'] as $child)
                                @php
                                    $grandChildren = $child['children'] ?? [];
                                @endphp
                                @if ($grandChildren !== [])
                                    <details class="group rounded-xl" @if ($child['is_active']) open @endif>
                                        <summary class="flex min-h-10 list-none items-center justify-between gap-2 rounded-xl px-3 py-2 text-sm font-medium {{ $child['is_active'] ? 'text-primary' : 'text-base-content hover:bg-base-200' }}">
                                            <span class="flex min-w-0 items-center gap-2.5">
                                                @include('partials.nav-icon', ['name' => (string) ($child['icon'] ?? ''), 'class' => 'h-4 w-4 shrink-0 text-ink-muted'])
                                                <span class="truncate">{{ $child['label'] }}</span>
                                            </span>
                                            <svg class="h-4 w-4 shrink-0 text-ink-muted transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M6 9l6 6 6-6"></path>
                                            </svg>
                                        </summary>
                                        <ul class="mt-1 space-y-0.5 pl-6">
                                            @foreach ($grandChildren as $leaf)
                                                <li>
                                                    <a
                                                        href="{{ $leaf['href'] }}"
                                                        wire:navigate
                                                        @if ($leaf['is_active']) aria-current="page" @endif
                                                        class="flex min-h-9 items-center rounded-lg px-3 py-1.5 text-sm no-underline transition-colors {{ $leaf['is_active'] ? 'bg-teal-soft font-semibold text-primary' : 'font-medium text-ink-muted hover:bg-base-200 hover:text-base-content' }}"
                                                    >
                                                        <span class="truncate">{{ $leaf['label'] }}</span>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @else
                                    <a
                                        href="{{ $child['href'] }}"
                                        wire:navigate
                                        @if ($child['is_active']) aria-current="page" @endif
                                        class="flex min-h-10 items-center gap-2.5 rounded-xl px-3 py-2 text-sm no-underline transition-colors {{ $child['is_active'] ? 'bg-teal-soft font-semibold text-primary' : 'font-medium text-base-content hover:bg-base-200' }}"
                                    >
                                        <span class="{{ $child['is_active'] ? 'text-primary' : 'text-ink-muted' }}">
                                            @include('partials.nav-icon', ['name' => (string) ($child['icon'] ?? ''), 'class' => 'h-4 w-4'])
                                        </span>
                                        <span class="truncate">{{ $child['label'] }}</span>
                                    </a>
                                @endif
                            @endforeach
                        </nav>

                        <div class="border-t border-base-300 p-3">
                            {{ $slots->render('app.sidebar.footer') }}
                            <p class="truncate text-xs text-ink-muted">{{ $userName }} · {{ ucfirst($userRole) }}</p>
                        </div>
                    </div>
                @endforeach
            </aside>
        @endif

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="navbar sticky top-0 z-20 min-h-16 border-b border-base-300 bg-base-100/95 px-4 backdrop-blur-sm sm:px-6 lg:px-7">
                <div class="flex min-w-0 flex-1 items-center gap-2">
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

                    <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex items-center gap-2 no-underline lg:hidden">
                        @if ($branding->logoUrl())
                            <img src="{{ $branding->logoUrl() }}" alt="{{ $appName }}" width="32" height="32" class="h-8 w-8 rounded-lg object-contain">
                            <span class="truncate text-sm font-bold text-base-content">{{ $appName }}</span>
                        @else
                            @include('partials.brand-logo', ['size' => 'h-8 w-8', 'withText' => true, 'textClass' => 'text-base font-bold tracking-tight text-base-content'])
                        @endif
                    </a>

                    <a href="{{ route('dashboard') }}" wire:navigate class="mr-2 hidden items-center gap-2.5 border-r border-base-300 pr-4 no-underline lg:inline-flex">
                        @if ($branding->logoUrl())
                            <img src="{{ $branding->logoUrl() }}" alt="{{ $appName }}" width="32" height="32" class="h-8 w-8 rounded-lg object-contain">
                            <span class="text-base font-bold tracking-tight text-base-content">{{ $appName }}</span>
                        @else
                            @include('partials.brand-logo', ['size' => 'h-8 w-8', 'withText' => true, 'textClass' => 'text-base font-bold tracking-tight text-base-content'])
                        @endif
                    </a>

                    <nav aria-label="Quick module shortcuts" class="hidden items-center gap-1 lg:flex">
                        @foreach ($topQuickItems as $item)
                            @php
                                $qKey = (string) $item['key'];
                                $qHasChildren = ($item['children'] ?? []) !== [];
                                $qActive = $item['is_active'];
                            @endphp
                            @if ($qHasChildren)
                                <button
                                    type="button"
                                    @click="togglePanel(@js($qKey))"
                                    class="rounded-xl px-3.5 py-2 text-sm font-medium transition-colors"
                                    :class="activePanel === @js($qKey) || @js($qActive) ? 'bg-teal-soft font-semibold text-primary' : 'text-ink-muted hover:bg-base-200 hover:text-base-content'"
                                >
                                    {{ $item['label'] }}
                                </button>
                            @else
                                <a
                                    href="{{ $item['href'] }}"
                                    wire:navigate
                                    class="rounded-xl px-3.5 py-2 text-sm no-underline transition-colors {{ $qActive ? 'bg-teal-soft font-semibold text-primary' : 'font-medium text-ink-muted hover:bg-base-200 hover:text-base-content' }}"
                                >
                                    {{ $item['label'] }}
                                </a>
                            @endif
                        @endforeach
                    </nav>
                </div>

                <div class="flex shrink-0 items-center gap-3">
                    {{ $slots->render('app.header.actions') }}

                    <button
                        type="button"
                        @click="openSearch()"
                        aria-label="Quick jump search"
                        class="hidden h-10 w-56 items-center justify-between gap-2 rounded-xl border border-base-300 bg-base-200/70 px-3 text-xs text-ink-muted hover:border-primary/40 hover:text-base-content sm:inline-flex"
                    >
                        <span class="flex items-center gap-2">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <span>Jump to page...</span>
                        </span>
                        <kbd class="kbd kbd-xs border-base-300 bg-base-100 text-[10px] font-semibold text-ink-muted">Ctrl K</kbd>
                    </button>

                    <div class="relative" x-data="{ menuOpen: false }" @click.outside="menuOpen = false" @keydown.escape.window="menuOpen = false">
                        <button
                            type="button"
                            @click="menuOpen = !menuOpen"
                            :aria-expanded="menuOpen.toString()"
                            aria-label="Account menu"
                            class="inline-flex h-10 items-center gap-2 rounded-xl border border-transparent px-1.5 hover:bg-base-200"
                        >
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary text-xs font-bold text-primary-content" aria-hidden="true">
                                {{ $initials !== '' ? $initials : 'U' }}
                            </span>
                            <svg class="hidden h-4 w-4 text-ink-muted sm:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M6 9l6 6 6-6"></path>
                            </svg>
                        </button>

                        <div
                            x-show="menuOpen"
                            x-cloak
                            x-transition
                            class="absolute right-0 mt-2 w-56 rounded-2xl border border-base-300 bg-base-100 p-2 shadow-lg"
                        >
                            <div class="border-b border-base-300 px-3 py-2.5">
                                <p class="truncate text-sm font-semibold text-base-content">{{ $userName }}</p>
                                <p class="truncate text-xs text-ink-muted">{{ ucfirst($userRole) }} account</p>
                            </div>

                            <div class="mt-1 space-y-0.5">
                                @if (Route::has('profile.tokens'))
                                    <a href="{{ route('profile.tokens') }}" wire:navigate @click="menuOpen = false" class="flex min-h-9 items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-base-content no-underline hover:bg-base-200">
                                        @include('partials.nav-icon', ['name' => 'key', 'class' => 'h-4 w-4 text-ink-muted'])
                                        <span>API Tokens</span>
                                    </a>
                                @endif
                                @if (Route::has('about'))
                                    <a href="{{ route('about') }}" wire:navigate @click="menuOpen = false" class="flex min-h-9 items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-base-content no-underline hover:bg-base-200">
                                        @include('partials.nav-icon', ['name' => 'info', 'class' => 'h-4 w-4 text-ink-muted'])
                                        <span>About</span>
                                    </a>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-base-300 pt-1">
                                @csrf
                                <button type="submit" class="flex min-h-9 w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm font-medium text-status-absent hover:bg-status-absent-bg">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                        <path d="M16 17l5-5-5-5"></path>
                                        <path d="M21 12H9"></path>
                                    </svg>
                                    <span>Sign out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main id="main-content" tabindex="-1" class="min-w-0 flex-1 px-4 py-5 sm:px-6 lg:px-6 lg:py-6">
                <div class="w-full">
                    @hasSection('content')
                        @yield('content')
                    @else
                        {{ $slot ?? '' }}
                    @endif
                </div>
            </main>

            <footer class="border-t border-base-300/80 bg-base-100 px-4 py-4 text-xs text-ink-muted sm:px-6 lg:px-6">
                <div class="flex w-full flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>{!! $branding->attributionHtml() !!}</div>
                    <div>{{ $slots->render('app.footer') }}</div>
                </div>
            </footer>
        </div>

        <div
            x-show="searchOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-label="Quick jump search"
            class="fixed inset-0 z-50 flex items-start justify-center bg-slate-900/40 px-4 pt-20 backdrop-blur-[2px]"
            @click.self="closeSearch()"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-base-300 bg-base-100 shadow-2xl">
                <div class="flex items-center gap-3 border-b border-base-300 px-4 py-3">
                    <svg class="h-4 w-4 shrink-0 text-ink-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"></circle>
                        <path d="M20 20l-3.5-3.5"></path>
                    </svg>
                    <input
                        x-ref="quickSearchInput"
                        x-model="searchQuery"
                        @keydown.enter.prevent="goFirst()"
                        type="search"
                        placeholder="Type a page name (e.g. Leave, Payroll, Employees)..."
                        class="w-full border-0 bg-transparent text-sm text-base-content placeholder:text-ink-muted focus:outline-none"
                    >
                    <button type="button" @click="closeSearch()" class="btn btn-ghost btn-xs text-ink-muted">Esc</button>
                </div>

                <ul class="max-h-72 overflow-y-auto p-2">
                    <template x-for="item in filteredItems" :key="item.href">
                        <li>
                            <a
                                :href="item.href"
                                wire:navigate
                                @click="closeSearch()"
                                class="flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-sm no-underline hover:bg-teal-soft"
                            >
                                <span class="font-medium text-base-content" x-text="item.label"></span>
                                <span class="text-xs text-ink-muted" x-text="item.path"></span>
                            </a>
                        </li>
                    </template>
                    <li x-show="filteredItems.length === 0" class="px-3 py-6 text-center text-xs text-ink-muted">
                        No matching pages found.
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <dialog
        id="mobile-nav-dialog"
        aria-label="Mobile navigation"
        class="mobile-nav-dialog m-0 h-full max-h-full w-80 max-w-[88vw] border-r border-base-300 bg-base-100 p-0 text-base-content shadow-xl"
    >
        <div class="flex h-full flex-col">
            <div class="flex h-16 items-center justify-between border-b border-base-300 px-4">
                <span class="inline-flex items-center gap-2.5 text-base font-bold text-base-content">
                    @if ($branding->logoUrl())
                        <img src="{{ $branding->logoUrl() }}" alt="{{ $appName }}" width="32" height="32" class="h-8 w-8 rounded-lg object-contain">
                        <span>{{ $appName }}</span>
                    @else
                        @include('partials.brand-logo', ['size' => 'h-8 w-8', 'withText' => true, 'textClass' => 'text-base font-bold tracking-tight text-base-content'])
                    @endif
                </span>
                <button
                    type="button"
                    id="mobile-nav-close"
                    aria-label="Close navigation"
                    class="btn btn-square btn-ghost h-11 w-11 border border-base-300"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="M6 6l12 12M18 6l-12 12"></path>
                    </svg>
                </button>
            </div>

            <nav aria-label="Mobile navigation links" class="flex-1 space-y-1 overflow-y-auto p-3">
                @foreach ($allRailItems as $item)
                    @php
                        $children = $item['children'] ?? [];
                    @endphp
                    @if ($children !== [])
                        <details class="group rounded-xl" @if ($item['is_active']) open @endif>
                            <summary class="flex min-h-11 list-none items-center justify-between gap-2 rounded-xl px-3 py-2 text-sm font-semibold {{ $item['is_active'] ? 'bg-teal-soft text-primary' : 'text-base-content hover:bg-base-200' }}">
                                <span class="flex items-center gap-2.5">
                                    @include('partials.nav-icon', ['name' => (string) ($item['icon'] ?? ''), 'class' => 'h-4 w-4'])
                                    <span>{{ $item['label'] }}</span>
                                </span>
                                <svg class="h-4 w-4 text-ink-muted transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                    <path d="M6 9l6 6 6-6"></path>
                                </svg>
                            </summary>
                            <div class="mt-1 space-y-0.5 pl-5">
                                @foreach ($children as $child)
                                    @php
                                        $grandChildren = $child['children'] ?? [];
                                    @endphp
                                    @if ($grandChildren !== [])
                                        <details class="group/sub rounded-lg" @if ($child['is_active']) open @endif>
                                            <summary class="flex min-h-10 list-none items-center justify-between gap-2 rounded-lg px-3 py-1.5 text-sm font-medium {{ $child['is_active'] ? 'text-primary' : 'text-base-content hover:bg-base-200' }}">
                                                <span>{{ $child['label'] }}</span>
                                                <svg class="h-3.5 w-3.5 text-ink-muted transition-transform group-open/sub:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                                    <path d="M6 9l6 6 6-6"></path>
                                                </svg>
                                            </summary>
                                            <ul class="mt-0.5 space-y-0.5 pl-4">
                                                @foreach ($grandChildren as $leaf)
                                                    <li>
                                                        <a
                                                            href="{{ $leaf['href'] }}"
                                                            wire:navigate
                                                            data-mobile-nav-link
                                                            @if ($leaf['is_active']) aria-current="page" @endif
                                                            class="flex min-h-10 items-center rounded-lg px-3 py-1.5 text-sm no-underline {{ $leaf['is_active'] ? 'bg-teal-soft font-semibold text-primary' : 'text-ink-muted hover:bg-base-200 hover:text-base-content' }}"
                                                        >
                                                            {{ $leaf['label'] }}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    @else
                                        <a
                                            href="{{ $child['href'] }}"
                                            wire:navigate
                                            data-mobile-nav-link
                                            @if ($child['is_active']) aria-current="page" @endif
                                            class="flex min-h-10 items-center rounded-lg px-3 py-1.5 text-sm no-underline {{ $child['is_active'] ? 'bg-teal-soft font-semibold text-primary' : 'text-base-content hover:bg-base-200' }}"
                                        >
                                            {{ $child['label'] }}
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        </details>
                    @else
                        <a
                            href="{{ $item['href'] }}"
                            wire:navigate
                            data-mobile-nav-link
                            @if ($item['is_active']) aria-current="page" @endif
                            class="flex min-h-11 items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-semibold no-underline {{ $item['is_active'] ? 'bg-teal-soft text-primary' : 'text-base-content hover:bg-base-200' }}"
                        >
                            @include('partials.nav-icon', ['name' => (string) ($item['icon'] ?? ''), 'class' => 'h-4 w-4'])
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>

            <div class="border-t border-base-300 p-4">
                <p class="truncate text-sm font-semibold text-base-content">{{ $userName }}</p>
                <p class="truncate text-xs text-ink-muted">{{ ucfirst($userRole) }}</p>

                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="btn btn-outline min-h-11 w-full border-base-300 text-status-absent hover:border-status-absent hover:bg-status-absent-bg">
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
