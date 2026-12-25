@extends('layouts.app', ['title' => 'About'])

@section('content')
    <div class="space-y-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">About SakuHR</h1>
            <p class="mt-1 text-sm text-ink-muted">Open-source single-company HRIS core licensed under AGPL-3.0.</p>
        </div>

        <section aria-labelledby="edition-details-heading" class="rounded-lg border border-border-subtle bg-surface">
            <div class="border-b border-border-subtle px-5 py-4">
                <h2 id="edition-details-heading" class="text-base font-semibold text-ink">Community core details</h2>
            </div>

            <dl class="divide-y divide-border-subtle text-sm">
                <div class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-3 sm:gap-4">
                    <dt class="font-medium text-ink-muted">Version</dt>
                    <dd class="tabular-nums text-ink sm:col-span-2">{{ config('sakuhr.version') }}</dd>
                </div>

                <div class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-3 sm:gap-4">
                    <dt class="font-medium text-ink-muted">License</dt>
                    <dd class="text-ink sm:col-span-2">AGPL-3.0-only</dd>
                </div>

                <div class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-3 sm:gap-4">
                    <dt class="font-medium text-ink-muted">Scope</dt>
                    <dd class="text-ink sm:col-span-2">Single-company employees, attendance, leave management, and flat payroll with no artificial employee limits.</dd>
                </div>

                <div class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-3 sm:gap-4">
                    <dt class="font-medium text-ink-muted">Source code</dt>
                    <dd class="text-ink sm:col-span-2">
                        <a
                            href="https://github.com/softmedialabs/sakuhr"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="font-medium text-teal-primary underline underline-offset-2 hover:text-teal-hover"
                        >
                            github.com/softmedialabs/sakuhr
                        </a>
                    </dd>
                </div>
            </dl>
        </section>

        @if (! config('sakuhr.hide_enterprise_hints'))
            <section aria-labelledby="enterprise-note-heading" class="rounded-lg border border-amber-indicator/40 bg-surface px-5 py-5">
                <h2 id="enterprise-note-heading" class="text-base font-semibold text-ink">Additional operational needs</h2>
                <p class="mt-2 text-sm text-ink-muted">
                    Organizations requiring multi-company isolation, statutory tax/social-security calculation engines, multi-level approvals, or audit compliance modules can contact Softmedia Labs regarding its commercial Enterprise edition.
                </p>
            </section>
        @endif
    </div>
@endsection
