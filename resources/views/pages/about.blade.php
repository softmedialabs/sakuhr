@extends('layouts.app', ['title' => 'About'])

@section('content')
    @php
        $branding = app(\App\Contracts\BrandingResolverContract::class);
        $version = (string) config('sakuhr.version', '1.0.0');
        $hideEnterpriseHints = (bool) config('sakuhr.hide_enterprise_hints', false);
    @endphp

    <div class="max-w-3xl space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-base-content">About {{ $branding->appName() }}</h1>
            <p class="mt-1.5 text-sm text-ink-muted">
                Open-source, single-company self-hosted HRIS for employee records, attendance, leave, and simple payroll.
            </p>
        </div>

        <section aria-labelledby="edition-details-heading" class="card border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
            <div class="card-body p-6">
                <h2 id="edition-details-heading" class="text-base font-bold text-base-content">Edition details</h2>

                <dl class="mt-3 grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
                    <div class="rounded-xl bg-base-200 p-4">
                        <dt class="text-xs font-medium text-ink-muted">Application</dt>
                        <dd class="mt-1.5 font-semibold text-base-content">{{ $branding->appName() }}</dd>
                    </div>
                    <div class="rounded-xl bg-base-200 p-4">
                        <dt class="text-xs font-medium text-ink-muted">Version</dt>
                        <dd class="mt-1.5 font-semibold tabular-nums text-base-content">{{ $version }}</dd>
                    </div>
                    <div class="rounded-xl bg-base-200 p-4">
                        <dt class="text-xs font-medium text-ink-muted">License</dt>
                        <dd class="mt-1.5 font-semibold text-base-content">GNU AGPLv3</dd>
                    </div>
                </dl>
            </div>
        </section>

        <section aria-labelledby="attribution-heading" class="card border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
            <div class="card-body p-6">
                <h2 id="attribution-heading" class="text-base font-bold text-base-content">Attribution and source</h2>
                <p class="mt-1 text-sm leading-relaxed text-ink-muted">
                    {!! $branding->attributionHtml() !!}. Released under the GNU Affero General Public License v3.0. Brand names and logos remain protected under the repository trademark policy.
                </p>
            </div>
        </section>

        @if (! $hideEnterpriseHints)
            <section aria-labelledby="enterprise-edition-heading" class="alert alert-vertical items-start border border-amber-indicator/40 bg-amber-soft p-6 sm:alert-vertical">
                <h2 id="enterprise-edition-heading" class="text-base font-bold text-amber-text">
                    Need larger scope or compliance automation?
                </h2>
                <p class="text-sm leading-relaxed text-base-content">
                    If your organization requires multi-company management, dynamic multi-level approvals, audit trails, shift scheduling, or automated tax and social security compliance, contact Softmedia Labs regarding its commercial Enterprise edition.
                </p>
            </section>
        @endif
    </div>
@endsection
