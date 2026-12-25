@extends('layouts.guest', ['title' => 'Sign in'])

@section('content')
    <div class="w-full max-w-md rounded-lg border border-border-subtle bg-surface p-6 shadow-sm sm:p-8">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Sign in to SakuHR</h1>
            <p class="mt-2 text-sm text-ink-muted">Use your company account to access HR records, attendance, leave, and payroll.</p>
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
                class="mb-5 rounded-md border border-status-absent/30 bg-red-50 px-4 py-3 text-sm text-status-absent"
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
                    required
                    autofocus
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    class="mt-1.5 block min-h-11 w-full rounded-md border {{ $errors->has('email') ? 'border-status-absent' : 'border-border-subtle' }} bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted"
                >
                @error('email')
                    <p id="email-error" class="mt-1.5 text-xs text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-ink">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    class="mt-1.5 block min-h-11 w-full rounded-md border {{ $errors->has('password') ? 'border-status-absent' : 'border-border-subtle' }} bg-surface px-3 py-2 text-sm text-ink"
                >
                @error('password')
                    <p id="password-error" class="mt-1.5 text-xs text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between">
                <label for="remember" class="inline-flex min-h-11 items-center gap-2 text-sm text-ink">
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
                class="flex min-h-11 w-full items-center justify-center rounded-md bg-teal-primary px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-teal-hover active:bg-teal-hover"
            >
                Sign in
            </button>
        </form>
    </div>
@endsection
