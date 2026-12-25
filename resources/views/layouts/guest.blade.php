@php
    $branding = app(\App\Contracts\BrandingResolverContract::class);
    $slots = app(\App\Support\Extensions\ExtensionSlots::class);
    $appName = $branding->appName();
    $pageTitle = isset($title) && is_string($title) && $title !== ''
        ? $title.' | '.$appName
        : 'Sign in | '.$appName;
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
</head>
<body class="min-h-screen bg-[#eef2f5] text-base-content antialiased">
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-8 sm:px-6 lg:px-8">
        <main id="main-content" tabindex="-1" class="w-full max-w-[1040px]">
            <div class="grid overflow-hidden rounded-[28px] bg-base-100 shadow-[0_24px_64px_-24px_rgba(15,23,42,0.14)] lg:min-h-[640px] lg:grid-cols-2">
                <div class="hidden p-4 lg:flex lg:p-5">
                    <div class="relative flex w-full flex-col overflow-hidden rounded-[24px] bg-[#0f766e]">
                        <img
                            src="{{ asset('images/login-team.jpg') }}"
                            alt=""
                            width="864"
                            height="1152"
                            fetchpriority="high"
                            class="absolute inset-0 h-full w-full object-cover object-bottom"
                        >

                        <div class="relative z-10 px-9 pt-10 xl:px-11 xl:pt-12">
                            <p class="text-[2.15rem] font-bold leading-[1.12] tracking-[-0.025em] text-white xl:text-[2.5rem]">
                                Simplify team<br>
                                ops with
                                <span class="relative inline-block whitespace-nowrap">
                                    SakuHR.
                                    <svg
                                        class="mt-0.5 block h-2.5 w-full text-white/90"
                                        viewBox="0 0 180 12"
                                        fill="none"
                                        aria-hidden="true"
                                        preserveAspectRatio="none"
                                    >
                                        <path
                                            d="M2 9.5C52 2.5 128 1.5 178 7"
                                            stroke="currentColor"
                                            stroke-width="3"
                                            stroke-linecap="round"
                                        ></path>
                                    </svg>
                                </span>
                            </p>

                            <p class="mt-4 max-w-[32ch] text-sm leading-relaxed text-[#f0fdfa]">
                                Manage employee records, attendance, leave, and simple payroll in one calm workspace.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col justify-center px-7 py-10 sm:px-12 lg:px-14 lg:py-12">
                    @hasSection('content')
                        @yield('content')
                    @else
                        {{ $slot ?? '' }}
                    @endif
                </div>
            </div>
        </main>

        <footer class="mt-5 text-center text-xs text-ink-muted">
            <div>{!! $branding->attributionHtml() !!}</div>
            @if ((string) $slots->render('app.footer') !== '')
                <div class="mt-1">{{ $slots->render('app.footer') }}</div>
            @endif
        </footer>
    </div>
</body>
</html>
