@extends('layouts.guest', ['title' => 'Sign in'])

@section('content')
    <div class="card w-full max-w-md border border-base-300 bg-base-100" style="box-shadow: var(--shadow-elevated);">
        <div class="card-body gap-6 p-7 sm:p-9">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-base-content">Sign in to SakuHR</h1>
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
                <div role="alert" class="alert border border-status-absent/25 bg-status-absent-bg text-sm text-status-absent">
                    <span>{{ $generalError }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-4" novalidate>
                @csrf

                <div class="form-control">
                    <label for="email" class="label pb-1.5">
                        <span class="label-text text-sm font-medium text-base-content">Email address</span>
                    </label>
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
                        class="input input-bordered min-h-11 w-full bg-surface-subtle {{ $errors->has('email') ? 'input-error' : '' }}"
                    >
                    @error('email')
                        <p id="email-error" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-control">
                    <label for="password" class="label pb-1.5">
                        <span class="label-text text-sm font-medium text-base-content">Password</span>
                    </label>
                    <div class="relative">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                            class="input input-bordered min-h-11 w-full bg-surface-subtle pr-16 {{ $errors->has('password') ? 'input-error' : '' }}"
                        >
                        <button
                            type="button"
                            id="toggle-password"
                            aria-label="Show password"
                            aria-pressed="false"
                            class="btn btn-ghost btn-xs absolute inset-y-0 right-1.5 my-auto font-semibold text-ink-muted hover:text-base-content"
                        >
                            Show
                        </button>
                    </div>
                    @error('password')
                        <p id="password-error" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <label for="remember" class="label inline-flex min-h-11 cursor-pointer justify-start gap-2.5 px-0">
                    <input
                        id="remember"
                        name="remember"
                        type="checkbox"
                        class="checkbox checkbox-primary checkbox-sm"
                    >
                    <span class="label-text text-sm text-base-content">Keep me signed in</span>
                </label>

                <button type="submit" class="btn btn-primary min-h-11 w-full text-sm font-semibold">
                    Sign in
                </button>
            </form>
        </div>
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
