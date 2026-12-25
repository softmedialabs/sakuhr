<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Payroll Periods</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Generate flat monthly draft runs, adjust individual payslips, and finalize immutable snapshots.
            </p>
        </div>

        <a
            href="{{ route('payroll.components') }}"
            wire:navigate
            class="inline-flex min-h-11 items-center justify-center rounded-md border border-border-subtle bg-surface px-4 py-2 text-sm font-medium text-ink no-underline hover:border-teal-primary hover:text-teal-primary"
        >
            Manage salary components
        </a>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="rounded-lg border border-teal-primary/30 bg-teal-soft px-4 py-3 text-sm font-medium text-teal-hover">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage !== '')
        <div role="alert" class="rounded-lg border border-status-absent/30 bg-surface px-4 py-3 text-sm font-medium text-status-absent">
            {{ $errorMessage }}
        </div>
    @endif

    <form wire:submit="generateDraft" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 class="text-base font-semibold text-ink">Generate draft payroll</h2>
            <p class="mt-1 text-xs text-ink-muted">Regenerating a draft refreshes active salary components while keeping manual adjustments intact.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-3 sm:items-end sm:p-6">
            <div>
                <label for="payroll-year" class="block text-sm font-medium text-ink">Year</label>
                <input
                    id="payroll-year"
                    type="number"
                    min="2000"
                    max="2100"
                    wire:model="year"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                >
                @error('year')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="payroll-month" class="block text-sm font-medium text-ink">Month</label>
                <select
                    id="payroll-month"
                    wire:model="month"
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                >
                    @foreach ($months as $monthNumber => $monthLabel)
                        <option value="{{ $monthNumber }}">{{ $monthLabel }}</option>
                    @endforeach
                </select>
                @error('month')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-teal-primary px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-teal-hover disabled:opacity-60 sm:w-auto"
                >
                    Generate draft
                </button>
                <span wire:loading wire:target="generateDraft,regeneratePeriod,finalizePeriod" class="text-xs font-medium text-teal-primary">Processing...</span>
            </div>
        </div>
    </form>

    <section aria-labelledby="periods-list-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 id="periods-list-heading" class="text-base font-semibold text-ink">Periods</h2>
        </div>

        @if ($periods->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-ink">No payroll periods yet.</p>
                <p class="mt-1 text-xs text-ink-muted">Generate your first draft period using the form above.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[44rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                            <th scope="col" class="px-5 py-3">Period</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Payslips</th>
                            <th scope="col" class="px-5 py-3 text-right">Total net salary</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($periods as $period)
                            @php
                                $periodLabel = \Carbon\CarbonImmutable::create((int) $period->year, (int) $period->month, 1)?->format('F Y')
                                    ?? sprintf('%04d-%02d', (int) $period->year, (int) $period->month);
                                $isSelected = $selectedPeriod?->id === $period->id;
                                $isFinalized = $period->status === 'finalized';
                            @endphp
                            <tr wire:key="payroll-period-{{ $period->id }}" class="{{ $isSelected ? 'bg-teal-soft/50' : '' }}">
                                <td class="px-5 py-3 font-medium text-ink">{{ $periodLabel }}</td>
                                <td class="px-5 py-3 text-xs font-semibold {{ $isFinalized ? 'text-status-present' : 'text-amber-text' }}">
                                    {{ ucfirst((string) $period->status) }}
                                </td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink">{{ (int) $period->payslips_count }}</td>
                                <td class="px-5 py-3 text-right font-medium tabular-nums text-ink">{{ \App\Support\Money::format($period->payslips_sum_net_salary ?? 0) }}</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="selectPeriod({{ $period->id }})"
                                            class="inline-flex min-h-9 items-center rounded-md border border-border-subtle bg-surface px-3 py-1.5 text-xs font-medium text-ink hover:border-teal-primary hover:text-teal-primary"
                                        >
                                            View
                                        </button>
                                        @if (! $isFinalized)
                                            <button
                                                type="button"
                                                wire:click="regeneratePeriod({{ $period->id }})"
                                                wire:loading.attr="disabled"
                                                class="inline-flex min-h-9 items-center rounded-md border border-border-subtle bg-surface px-3 py-1.5 text-xs font-medium text-ink hover:border-teal-primary hover:text-teal-primary disabled:opacity-60"
                                            >
                                                Regenerate
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="finalizePeriod({{ $period->id }})"
                                                wire:confirm="Finalize this payroll period permanently? Once finalized, values cannot be edited or regenerated."
                                                wire:loading.attr="disabled"
                                                class="inline-flex min-h-9 items-center rounded-md bg-teal-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-teal-hover disabled:opacity-60"
                                            >
                                                Finalize
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($selectedPeriod !== null)
        @php
            $selectedLabel = \Carbon\CarbonImmutable::create((int) $selectedPeriod->year, (int) $selectedPeriod->month, 1)?->format('F Y')
                ?? sprintf('%04d-%02d', (int) $selectedPeriod->year, (int) $selectedPeriod->month);
        @endphp
        <section aria-labelledby="period-payslips-heading" class="rounded-lg border border-border-subtle bg-surface">
            <div class="flex flex-col gap-1 border-b border-border-subtle px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="period-payslips-heading" class="text-base font-semibold text-ink">Payslips for {{ $selectedLabel }}</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">
                        {{ $selectedPeriod->status === 'finalized' ? 'Finalized and immutable snapshot values.' : 'Draft values. Open a payslip to add or remove manual adjustments.' }}
                    </p>
                </div>
                <span class="text-xs font-semibold {{ $selectedPeriod->status === 'finalized' ? 'text-status-present' : 'text-amber-text' }}">
                    {{ ucfirst((string) $selectedPeriod->status) }}
                </span>
            </div>

            @if ($payslips->isEmpty())
                <div class="px-5 py-10 text-center">
                    <p class="text-sm font-medium text-ink">No payslips in this period.</p>
                    <p class="mt-1 text-xs text-ink-muted">Ensure eligible employees exist with a join date on or before {{ $selectedPeriod->end_date->format('Y-m-d') }}.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                                <th scope="col" class="px-5 py-3">Employee</th>
                                <th scope="col" class="px-5 py-3">Department</th>
                                <th scope="col" class="px-5 py-3 text-right">Basic salary</th>
                                <th scope="col" class="px-5 py-3 text-right">Earnings</th>
                                <th scope="col" class="px-5 py-3 text-right">Deductions</th>
                                <th scope="col" class="px-5 py-3 text-right">Net salary</th>
                                <th scope="col" class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($payslips as $payslip)
                                <tr wire:key="period-payslip-{{ $payslip->id }}">
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-ink">{{ $payslip->employee?->full_name ?? '-' }}</p>
                                        <p class="text-xs tabular-nums text-ink-muted">{{ $payslip->employee?->employee_code ?? '-' }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-ink-muted">{{ $payslip->employee?->department?->name ?? '-' }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-ink">{{ \App\Support\Money::format($payslip->basic_salary) }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-status-present">{{ \App\Support\Money::format($payslip->earnings_total) }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-amber-text">{{ \App\Support\Money::format($payslip->deductions_total) }}</td>
                                    <td class="px-5 py-3 text-right font-semibold tabular-nums text-ink">{{ \App\Support\Money::format($payslip->net_salary) }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <a
                                                href="{{ route('payroll.payslips.show', $payslip) }}"
                                                wire:navigate
                                                class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-ink no-underline hover:border-teal-primary hover:text-teal-primary"
                                            >
                                                View
                                            </a>
                                            @if ($payslip->pdf_path)
                                                <a
                                                    href="{{ route('payroll.payslips.pdf', $payslip) }}"
                                                    class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-teal-primary no-underline hover:border-teal-primary"
                                                >
                                                    PDF
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
</div>
