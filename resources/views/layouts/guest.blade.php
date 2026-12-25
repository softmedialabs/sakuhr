@php
    $branding = app(\App\Contracts\BrandingResolverContract::class);
    $slots = app(\App\Support\Extensions\ExtensionSlots::class);
    $appName = $branding->appName();
    $pageTitle = isset($title) && is_string($title) && $title !== ''
        ? $title.' | '.$appName
        : 'Sign in | '.$appName;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <div class="grid min-h-screen lg:grid-cols-12">
        <aside class="sakuhr-auth-panel hidden flex-col justify-between p-10 text-sidebar-ink lg:col-span-5 lg:flex xl:p-14" aria-label="About SakuHR">
            <div>
                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center gap-3 text-lg font-bold tracking-tight text-sidebar-ink no-underline">
                    @if ($branding->logoUrl())
                        <img
                            src="{{ $branding->logoUrl() }}"
                            alt="{{ $appName }}"
                            width="36"
                            height="36"
                            class="h-9 w-9 rounded-xl object-contain"
                        >
                    @else
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-primary text-white shadow-sm" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="4" y="4" width="16" height="16" rx="4"></rect>
                                <path d="M8.5 12h7"></path>
                                <path d="M8.5 15.5h4.5"></path>
                                <path d="M8.5 8.5h7"></path>
                            </svg>
                        </span>
                    @endif
                    <span>{{ $appName }}</span>
                </a>

                <div class="mt-16 max-w-md">
                    <h2 class="text-3xl font-bold leading-tight tracking-tight text-sidebar-ink">
                        Calm, reliable HR operations for your team.
                    </h2>
                    <p class="mt-4 text-sm leading-relaxed text-sidebar-link">
                        Manage employee records, daily attendance, cross-year leave requests, and flat monthly payroll in one self-hosted workspace.
                    </p>
                </div>

                <ul class="mt-10 space-y-4 text-sm text-sidebar-link">
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-sidebar-surface text-sidebar-active" aria-hidden="true">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 3l7 4v5c0 5-3.5 8.5-7 9-3.5-.5-7-4-7-9V7l7-4z"></path>
                                <path d="M9.5 12.5l1.75 1.75 3.75-3.75"></path>
                            </svg>
                        </span>
                        <span>Encrypted identity and banking records with strict role-based document access.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-sidebar-surface text-sidebar-active" aria-hidden="true">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 7v5l3 2"></path>
                            </svg>
                        </span>
                        <span>GPS and selfie check-ins, daily cutoff jobs, and streaming CSV/XLSX reports.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-sidebar-surface text-sidebar-active" aria-hidden="true">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 3h12a1 1 0 0 1 1 1v17l-3.5-2-3.5 2-3.5-2-3.5 2V4a1 1 0 0 1 1-1z"></path>
                                <path d="M9 9h6M9 13h6"></path>
                            </svg>
                        </span>
                        <span>Immutable finalized payroll periods with private PDF payslip snapshots.</span>
                    </li>
                </ul>
            </div>

            <div class="border-t border-sidebar-border pt-6 text-xs text-ink-sidebar-muted">
                <div>{!! $branding->attributionHtml() !!}</div>
                <div class="mt-1">{{ $slots->render('app.footer') }}</div>
            </div>
        </aside>

        <div class="flex min-h-screen flex-col lg:col-span-7">
            <header class="border-b border-border-subtle bg-surface lg:hidden">
                <div class="mx-auto flex h-16 max-w-5xl items-center justify-between px-4 sm:px-6">
                    <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center gap-2.5 text-base font-bold tracking-tight text-ink no-underline">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-primary text-white" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="4" y="4" width="16" height="16" rx="4"></rect>
                                <path d="M8.5 12h7"></path>
                                <path d="M8.5 15.5h4.5"></path>
                                <path d="M8.5 8.5h7"></path>
                            </svg>
                        </span>
                        <span>{{ $appName }}</span>
                    </a>
                    <span class="text-xs font-medium text-ink-muted">Self-hosted HRIS</span>
                </div>
            </header>

            <main id="main-content" tabindex="-1" class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6 lg:px-12">
                @hasSection('content')
                    @yield('content')
                @else
                    {{ $slot ?? '' }}
                @endif
            </main>

            <footer class="border-t border-border-subtle bg-surface px-4 py-4 text-center text-xs text-ink-muted lg:hidden">
                <div>{!! $branding->attributionHtml() !!}</div>
                <div>{{ $slots->render('app.footer') }}</div>
            </footer>
        </div>
    </div>
</body>
</html>
