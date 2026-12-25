@extends('layouts.guest', ['title' => 'Sign in'])

@section('content')
    @php
        $branding = app(\App\Contracts\BrandingResolverContract::class);
        $appName = $branding->appName();
        $generalError = collect($errors->getMessages())
            ->except(['email', 'password'])
            ->flatten()
            ->first();
    @endphp

    <div class="mx-auto w-full max-w-[360px]">
        <div class="mb-7 flex flex-col items-center text-center">
            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center gap-2.5 text-lg font-bold tracking-tight text-base-content no-underline">
                @if ($branding->logoUrl())
                    <img
                        src="{{ $branding->logoUrl() }}"
                        alt="{{ $appName }}"
                        width="40"
                        height="40"
                        class="h-10 w-10 rounded-full object-contain"
                    >
                @else
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-primary text-primary-content" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="4" width="16" height="16" rx="4"></rect>
                            <path d="M8.5 12h7M8.5 15.5h4.5M8.5 8.5h7"></path>
                        </svg>
                    </span>
                @endif
                <span>{{ $appName }}</span>
            </a>

            <h1 class="mt-5 text-[1.75rem] font-bold tracking-[-0.02em] text-base-content">Welcome Back</h1>
            <p class="mt-1.5 text-sm text-ink-muted">Please sign in to your account</p>
        </div>

        @if ($generalError)
            <div role="alert" class="alert mb-5 border border-status-absent/25 bg-status-absent-bg text-sm text-status-absent">
                <span>{{ $generalError }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4" novalidate>
            @csrf

            <div>
                <label for="email" class="mb-1.5 block text-xs font-medium text-[#475569]">Email address</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $email ?? '') }}"
                    autocomplete="email"
                    placeholder="name@company.com"
                    required
                    autofocus
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    class="block h-12 w-full rounded-xl border {{ $errors->has('email') ? 'border-status-absent bg-status-absent-bg/40' : 'border-transparent bg-[#f3f4f6]' }} px-4 text-sm text-base-content placeholder:text-ink-muted transition-colors focus:border-primary focus:bg-base-100 focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
                @error('email')
                    <p id="email-error" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-xs font-medium text-[#475569]">Password</label>
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        placeholder="Enter your password"
                        required
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                        class="block h-12 w-full rounded-xl border {{ $errors->has('password') ? 'border-status-absent bg-status-absent-bg/40' : 'border-transparent bg-[#f3f4f6]' }} py-2 pl-4 pr-12 text-sm text-base-content placeholder:text-ink-muted transition-colors focus:border-primary focus:bg-base-100 focus:outline-none focus:ring-2 focus:ring-primary/20"
                    >
                    <button
                        type="button"
                        id="toggle-password"
                        aria-label="Show password"
                        aria-pressed="false"
                        class="absolute inset-y-0 right-1.5 my-auto inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-base-100 hover:text-base-content"
                    >
                        <svg data-eye-open class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg data-eye-off class="hidden h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 3l18 18"></path>
                            <path d="M10.58 10.58a2 2 0 1 0 2.83 2.83"></path>
                            <path d="M9.88 4.24A10.94 10.94 0 0 1 12 4c6.5 0 10 8 10 8a17.6 17.6 0 0 1-3.17 4.26"></path>
                            <path d="M6.61 6.61A17.7 17.7 0 0 0 2 12s3.5 8 10 8a10.9 10.9 0 0 0 4.12-.8"></path>
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p id="password-error" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between pt-0.5">
                <label for="remember" class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-xs font-medium text-ink-muted">
                    <input
                        id="remember"
                        name="remember"
                        type="checkbox"
                        class="checkbox checkbox-primary checkbox-xs rounded"
                    >
                    <span>Keep me signed in</span>
                </label>
            </div>

            <button
                type="submit"
                class="mt-2 flex h-12 w-full items-center justify-center rounded-xl bg-primary px-4 text-sm font-semibold text-primary-content shadow-[0_10px_24px_-10px_rgba(15,118,110,0.6)] hover:bg-secondary active:bg-secondary"
            >
                Sign in
            </button>
        </form>

        <p class="mt-7 text-center text-xs text-ink-muted">
            Accounts are provisioned by your HR administrator.
        </p>
    </div>

    <script>
        (function () {
            var input = document.getElementById('password');
            var toggle = document.getElementById('toggle-password');

            if (!input || !toggle) {
                return;
            }

            var eyeOpen = toggle.querySelector('[data-eye-open]');
            var eyeOff = toggle.querySelector('[data-eye-off]');

            toggle.addEventListener('click', function () {
                var showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                toggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
                toggle.setAttribute('aria-pressed', showing ? 'false' : 'true');

                if (eyeOpen && eyeOff) {
                    eyeOpen.classList.toggle('hidden', !showing);
                    eyeOff.classList.toggle('hidden', showing);
                }
            });
        })();
    </script>
@endsection
