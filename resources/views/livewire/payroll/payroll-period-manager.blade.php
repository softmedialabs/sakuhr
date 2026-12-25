<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-base-content">Payroll Periods</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Generate flat monthly draft runs, adjust individual payslips, and finalize immutable snapshots.
            </p>
        </div>

        <a
            href="{{ route('payroll.components') }}"
            wire:navigate
            class="btn btn-outline min-h-11 border-base-300 bg-base-100 text-base-content no-underline hover:border-primary hover:bg-base-100 hover:text-primary"
        >
            Manage salary components
        </a>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="alert border border-status-present/25 bg-status-present-bg text-sm font-medium text-status-present">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage !== '')
        <div role="alert" class="alert border border-status-absent/25 bg-status-absent-bg text-sm font-medium text-status-absent">
            {{ $errorMessage }}
        </div>
    @endif

    <form wire:submit="generateDraft" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 class="text-base font-semibold text-base-content">Generate draft payroll</h2>
            <p class="mt-1 text-xs text-ink-muted">Regenerating a draft refreshes active salary components while keeping manual adjustments intact.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-3 sm:items-end sm:p-6">
            <div>
                <label for="payroll-year" class="block text-sm font-medium text-base-content">Year</label>
                <input
                    id="payroll-year"
                    type="number"
                    min="2000"
                    max="2100"
                    wire:model="year"
                    required
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('year') input-error @enderror"
                >
                @error('year')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="payroll-month" class="block text-sm font-medium text-base-content">Month</label>
                <select
                    id="payroll-month"
                    wire:model="month"
                    class="select select-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('month') select-error @enderror"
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
                    class="btn btn-primary min-h-11 w-full sm:w-auto"
                >
                    Generate draft
                </button>
                <span wire:loading wire:target="generateDraft,regeneratePeriod,finalizePeriod" class="text-xs font-medium text-primary">Processing...</span>
            </div>
        </div>
    </form>

    <section aria-labelledby="periods-list-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 id="periods-list-heading" class="text-base font-semibold text-base-content">Periods</h2>
        </div>

        @if ($periods->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-base-content">No payroll periods yet.</p>
                <p class="mt-1 text-xs text-ink-muted">Generate your first draft period using the form above.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table min-w-[44rem]">
                    <thead>
                        <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                            <th scope="col" class="px-5 py-3">Period</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Payslips</th>
                            <th scope="col" class="px-5 py-3 text-right">Total net salary</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($periods as $period)
                            @php
                                $periodLabel = \Carbon\CarbonImmutable::create((int) $period->year, (int) $period->month, 1)?->format('F Y')
                                    ?? sprintf('%04d-%02d', (int) $period->year, (int) $period->month);
                                $isSelected = $selectedPeriod?->id === $period->id;
                                $isFinalized = $period->status === 'finalized';
                            @endphp
                            <tr wire:key="payroll-period-{{ $period->id }}" class="{{ $isSelected ? 'bg-teal-soft/50' : 'hover:bg-base-200/50' }}">
                                <td class="px-5 py-3 font-medium text-base-content">{{ $periodLabel }}</td>
                                <td class="px-5 py-3">
                                    <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $isFinalized ? 'bg-status-present-bg text-status-present' : 'bg-status-pending-bg text-status-pending' }}">
                                        {{ ucfirst((string) $period->status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right tabular-nums text-base-content">{{ (int) $period->payslips_count }}</td>
                                <td class="px-5 py-3 text-right font-medium tabular-nums text-base-content">{{ \App\Support\Money::format($period->payslips_sum_net_salary ?? 0) }}</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="selectPeriod({{ $period->id }})"
                                            class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                                        >
                                            View
                                        </button>
                                        @if (! $isFinalized)
                                            <button
                                                type="button"
                                                wire:click="regeneratePeriod({{ $period->id }})"
                                                wire:loading.attr="disabled"
                                                class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                                            >
                                                Regenerate
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="finalizePeriod({{ $period->id }})"
                                                wire:confirm="Finalize this payroll period permanently? Once finalized, values cannot be edited or regenerated."
                                                wire:loading.attr="disabled"
                                                class="btn btn-primary btn-sm min-h-9"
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
        <section aria-labelledby="period-payslips-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
            <div class="flex flex-col gap-1 border-b border-base-300 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="period-payslips-heading" class="text-base font-semibold text-base-content">Payslips for {{ $selectedLabel }}</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">
                        {{ $selectedPeriod->status === 'finalized' ? 'Finalized and immutable snapshot values.' : 'Draft values. Open a payslip to add or remove manual adjustments.' }}
                    </p>
                </div>
                <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $selectedPeriod->status === 'finalized' ? 'bg-status-present-bg text-status-present' : 'bg-status-pending-bg text-status-pending' }}">
                    {{ ucfirst((string) $selectedPeriod->status) }}
                </span>
            </div>

            @if ($payslips->isEmpty())
                <div class="px-5 py-10 text-center">
                    <p class="text-sm font-medium text-base-content">No payslips in this period.</p>
                    <p class="mt-1 text-xs text-ink-muted">Ensure eligible employees exist with a join date on or before {{ $selectedPeriod->end_date->format('Y-m-d') }}.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="table min-w-[48rem]">
                        <thead>
                            <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                                <th scope="col" class="px-5 py-3">Employee</th>
                                <th scope="col" class="px-5 py-3">Department</th>
                                <th scope="col" class="px-5 py-3 text-right">Basic salary</th>
                                <th scope="col" class="px-5 py-3 text-right">Earnings</th>
                                <th scope="col" class="px-5 py-3 text-right">Deductions</th>
                                <th scope="col" class="px-5 py-3 text-right">Net salary</th>
                                <th scope="col" class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payslips as $payslip)
                                <tr wire:key="period-payslip-{{ $payslip->id }}" class="hover:bg-base-200/50">
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-base-content">{{ $payslip->employee?->full_name ?? '-' }}</p>
                                        <p class="text-xs tabular-nums text-ink-muted">{{ $payslip->employee?->employee_code ?? '-' }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-ink-muted">{{ $payslip->employee?->department?->name ?? '-' }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-base-content">{{ \App\Support\Money::format($payslip->basic_salary) }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-status-present">{{ \App\Support\Money::format($payslip->earnings_total) }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-amber-text">{{ \App\Support\Money::format($payslip->deductions_total) }}</td>
                                    <td class="px-5 py-3 text-right font-semibold tabular-nums text-base-content">{{ \App\Support\Money::format($payslip->net_salary) }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <a
                                                href="{{ route('payroll.payslips.show', $payslip) }}"
                                                wire:navigate
                                                class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content no-underline hover:border-primary hover:bg-base-100 hover:text-primary"
                                            >
                                                View
                                            </a>
                                            @if ($payslip->pdf_path)
                                                <a
                                                    href="{{ route('payroll.payslips.pdf', $payslip) }}"
                                                    class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-primary no-underline hover:border-primary hover:bg-base-100 hover:text-primary"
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
