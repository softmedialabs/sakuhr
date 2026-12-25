@extends('layouts.guest', ['title' => 'Sign in'])

@section('content')
    <div class="w-full max-w-md rounded-2xl border border-border-subtle bg-surface p-7 sm:p-9" style="box-shadow: var(--shadow-elevated);">
        <div class="mb-7">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Sign in to SakuHR</h1>
            <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                Use your company account to access HR records, attendance, leave, and payroll.
            </p>
        </div>

        @php
            $generalError = collect($errors->getMessages())
                ->except(['email', 'password'])
                ->flatten()
                ->first();
        @endphp

        @if ($generalError)
            <div
                role="alert"
                class="mb-5 rounded-xl border border-status-absent/25 bg-status-absent-bg px-4 py-3 text-sm text-status-absent"
            >
                {{ $generalError }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-5" novalidate>
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-ink">Email address</label>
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
                    class="mt-1.5 block min-h-11 w-full rounded-xl border {{ $errors->has('email') ? 'border-status-absent' : 'border-border-subtle' }} bg-surface-subtle px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-muted focus:bg-surface"
                >
                @error('email')
                    <p id="email-error" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-ink">Password</label>
                <div class="relative mt-1.5">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                        class="block min-h-11 w-full rounded-xl border {{ $errors->has('password') ? 'border-status-absent' : 'border-border-subtle' }} bg-surface-subtle py-2.5 pl-3.5 pr-16 text-sm text-ink focus:bg-surface"
                    >
                    <button
                        type="button"
                        id="toggle-password"
                        aria-label="Show password"
                        aria-pressed="false"
                        class="absolute inset-y-0 right-1.5 my-auto inline-flex h-8 items-center rounded-lg px-2.5 text-xs font-semibold text-ink-muted hover:bg-canvas hover:text-ink"
                    >
                        Show
                    </button>
                </div>
                @error('password')
                    <p id="password-error" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between">
                <label for="remember" class="inline-flex min-h-11 items-center gap-2.5 text-sm text-ink">
                    <input
                        id="remember"
                        name="remember"
                        type="checkbox"
                        class="h-4 w-4 rounded border-border-subtle text-teal-primary accent-teal-primary"
                    >
                    <span>Keep me signed in</span>
                </label>
            </div>

            <button
                type="submit"
                class="flex min-h-11 w-full items-center justify-center rounded-xl bg-teal-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-hover active:bg-teal-hover"
            >
                Sign in
            </button>
        </form>
    </div>

    <script>
        (function () {
            var input = document.getElementById('password');
            var toggle = document.getElementById('toggle-password');

            if (!input || !toggle) {
                return;
            }

            toggle.addEventListener('click', function () {
                var showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                toggle.textContent = showing ? 'Show' : 'Hide';
                toggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
                toggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
            });
        })();
    </script>
@endsection
