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

    <div class="flex min-h-screen flex-col">
        <header class="border-b border-border-subtle bg-surface">
            <div class="mx-auto flex h-16 max-w-5xl items-center justify-between px-4 sm:px-6">
                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center gap-2 text-base font-semibold tracking-tight text-ink no-underline">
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
                <span class="text-xs font-medium text-ink-muted">Single-company HRIS</span>
            </div>
        </header>

        <main id="main-content" tabindex="-1" class="flex flex-1 items-center justify-center px-4 py-12 sm:px-6">
            @hasSection('content')
                @yield('content')
            @else
                {{ $slot ?? '' }}
            @endif
        </main>

        <footer class="border-t border-border-subtle bg-surface px-4 py-4 text-center text-xs text-ink-muted">
            <div class="mx-auto flex max-w-5xl flex-col items-center justify-center gap-2 sm:flex-row sm:justify-between">
                <div>{!! $branding->attributionHtml() !!}</div>
                <div>{{ $slots->render('app.footer') }}</div>
            </div>
        </footer>
    </div>
</body>
</html>
