<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-base-content">Payslip {{ $periodLabel }}</h1>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-ink-muted">
                <span>{{ $payslip->employee?->full_name ?? '-' }}</span>
                <span aria-hidden="true"> / </span>
                <span class="tabular-nums">{{ $payslip->employee?->employee_code ?? '-' }}</span>
                <span aria-hidden="true"> / </span>
                <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $isDraft ? 'bg-status-pending-bg text-status-pending' : 'bg-status-present-bg text-status-present' }}">
                    {{ $isDraft ? 'Draft' : 'Finalized' }}
                </span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ $isAdmin ? route('payroll.periods') : route('payroll.my-payslips') }}"
                wire:navigate
                class="btn btn-outline min-h-11 border-base-300 bg-base-100 text-base-content no-underline hover:border-primary hover:bg-base-100 hover:text-primary"
            >
                {{ $isAdmin ? 'Back to periods' : 'Back to my payslips' }}
            </a>

            @if ($payslip->pdf_path)
                <a
                    href="{{ route('payroll.payslips.pdf', $payslip) }}"
                    class="btn btn-primary min-h-11 no-underline"
                >
                    Download PDF
                </a>
            @endif
        </div>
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

    @if (! $isDraft)
        <p class="alert border border-base-300 bg-surface-subtle text-xs text-ink-muted">
            <span>
                This payslip is finalized and immutable. All amounts reflect the snapshot captured when payroll was generated.
                @if ($formattedGeneratedAt !== null)
                    PDF generated at <span class="tabular-nums font-medium text-base-content">{{ $formattedGeneratedAt }}</span> ({{ $timezone }}).
                @endif
            </span>
        </p>
    @endif

    <section aria-labelledby="payslip-summary-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 id="payslip-summary-heading" class="text-base font-semibold text-base-content">Summary</h2>
        </div>

        <dl class="grid grid-cols-1 gap-x-6 gap-y-5 p-5 sm:grid-cols-2 lg:grid-cols-4 sm:p-6">
            <div>
                <dt class="text-xs font-medium text-ink-muted">Department</dt>
                <dd class="mt-1 text-sm font-medium text-base-content">{{ $payslip->employee?->department?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-ink-muted">Job position</dt>
                <dd class="mt-1 text-sm font-medium text-base-content">{{ $payslip->employee?->jobPosition?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-ink-muted">Period range</dt>
                <dd class="mt-1 text-sm tabular-nums text-base-content">
                    {{ $period?->start_date->format('Y-m-d') ?? '-' }} to {{ $period?->end_date->format('Y-m-d') ?? '-' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-ink-muted">Net salary</dt>
                <dd class="mt-1 text-lg font-semibold tabular-nums text-primary">{{ \App\Support\Money::format($payslip->net_salary) }}</dd>
            </div>
        </dl>
    </section>

    <section aria-labelledby="earnings-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 id="earnings-heading" class="text-base font-semibold text-base-content">Earnings</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="table min-w-[36rem]">
                <thead>
                    <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                        <th scope="col" class="px-5 py-3">Description</th>
                        <th scope="col" class="px-5 py-3">Source</th>
                        <th scope="col" class="px-5 py-3 text-right">Amount</th>
                        @if ($isAdmin && $isDraft)
                            <th scope="col" class="px-5 py-3 text-right">Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    <tr class="hover:bg-base-200/50">
                        <td class="px-5 py-3 font-medium text-base-content">Basic salary</td>
                        <td class="px-5 py-3 text-ink-muted">Snapshot</td>
                        <td class="px-5 py-3 text-right tabular-nums text-base-content">{{ \App\Support\Money::format($payslip->basic_salary) }}</td>
                        @if ($isAdmin && $isDraft)
                            <td class="px-5 py-3 text-right text-xs text-ink-muted">-</td>
                        @endif
                    </tr>
                    @foreach ($earnings as $item)
                        @php
                            $itemId = (string) ($item['id'] ?? $loop->index);
                            $isManual = ($item['source'] ?? 'component') === 'manual';
                        @endphp
                        <tr wire:key="earning-{{ $itemId }}" class="hover:bg-base-200/50">
                            <td class="px-5 py-3 font-medium text-base-content">{{ $item['name'] ?? '-' }}</td>
                            <td class="px-5 py-3 text-ink-muted">{{ $isManual ? 'Manual' : 'Component' }}</td>
                            <td class="px-5 py-3 text-right tabular-nums text-status-present">{{ \App\Support\Money::format($item['amount'] ?? 0) }}</td>
                            @if ($isAdmin && $isDraft)
                                <td class="px-5 py-3 text-right">
                                    @if ($isManual && is_string($item['id'] ?? null))
                                        <button
                                            type="button"
                                            wire:click="removeAdjustment({{ \Illuminate\Support\Js::from($item['id']) }})"
                                            wire:confirm="Remove this manual adjustment?"
                                            wire:loading.attr="disabled"
                                            class="btn btn-sm btn-outline min-h-9 border-status-absent/30 text-status-absent hover:border-status-absent hover:bg-status-absent-bg"
                                        >
                                            Remove
                                        </button>
                                    @else
                                        <span class="text-xs text-ink-muted">-</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    <tr class="bg-surface-subtle font-semibold">
                        <td colspan="2" class="px-5 py-3 text-base-content">Total additional earnings</td>
                        <td class="px-5 py-3 text-right tabular-nums text-base-content">{{ \App\Support\Money::format($payslip->earnings_total) }}</td>
                        @if ($isAdmin && $isDraft)
                            <td class="px-5 py-3"></td>
                        @endif
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section aria-labelledby="deductions-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 id="deductions-heading" class="text-base font-semibold text-base-content">Deductions</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="table min-w-[36rem]">
                <thead>
                    <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                        <th scope="col" class="px-5 py-3">Description</th>
                        <th scope="col" class="px-5 py-3">Source</th>
                        <th scope="col" class="px-5 py-3 text-right">Amount</th>
                        @if ($isAdmin && $isDraft)
                            <th scope="col" class="px-5 py-3 text-right">Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @if ($deductions === [])
                        <tr>
                            <td colspan="{{ $isAdmin && $isDraft ? 4 : 3 }}" class="px-5 py-6 text-center text-sm text-ink-muted">No deductions recorded.</td>
                        </tr>
                    @else
                        @foreach ($deductions as $item)
                            @php
                                $itemId = (string) ($item['id'] ?? $loop->index);
                                $isManual = ($item['source'] ?? 'component') === 'manual';
                            @endphp
                            <tr wire:key="deduction-{{ $itemId }}" class="hover:bg-base-200/50">
                                <td class="px-5 py-3 font-medium text-base-content">{{ $item['name'] ?? '-' }}</td>
                                <td class="px-5 py-3 text-ink-muted">{{ $isManual ? 'Manual' : 'Component' }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-amber-text">{{ \App\Support\Money::format($item['amount'] ?? 0) }}</td>
                                @if ($isAdmin && $isDraft)
                                    <td class="px-5 py-3 text-right">
                                        @if ($isManual && is_string($item['id'] ?? null))
                                            <button
                                                type="button"
                                                wire:click="removeAdjustment({{ \Illuminate\Support\Js::from($item['id']) }})"
                                                wire:confirm="Remove this manual adjustment?"
                                                wire:loading.attr="disabled"
                                                class="btn btn-sm btn-outline min-h-9 border-status-absent/30 text-status-absent hover:border-status-absent hover:bg-status-absent-bg"
                                            >
                                                Remove
                                            </button>
                                        @else
                                            <span class="text-xs text-ink-muted">-</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    @endif
                    <tr class="bg-surface-subtle font-semibold">
                        <td colspan="2" class="px-5 py-3 text-base-content">Total deductions</td>
                        <td class="px-5 py-3 text-right tabular-nums text-base-content">{{ \App\Support\Money::format($payslip->deductions_total) }}</td>
                        @if ($isAdmin && $isDraft)
                            <td class="px-5 py-3"></td>
                        @endif
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    @if ($isAdmin && $isDraft)
        <form wire:submit="addAdjustment" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
            <div class="border-b border-base-300 px-5 py-4">
                <h2 class="text-base font-semibold text-base-content">Add manual adjustment</h2>
                <p class="mt-1 text-xs text-ink-muted">Manual items persist when this draft period is regenerated.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-4 sm:items-end sm:p-6">
                <div class="sm:col-span-2">
                    <label for="adjustment-name" class="block text-sm font-medium text-base-content">Description</label>
                    <input
                        id="adjustment-name"
                        type="text"
                        wire:model="adjustmentName"
                        required
                        placeholder="Overtime or reimbursement"
                        class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('adjustmentName') input-error @enderror"
                    >
                    @error('adjustmentName')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="adjustment-type" class="block text-sm font-medium text-base-content">Type</label>
                    <select
                        id="adjustment-type"
                        wire:model="adjustmentType"
                        class="select select-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('adjustmentType') select-error @enderror"
                    >
                        <option value="earning">Earning</option>
                        <option value="deduction">Deduction</option>
                    </select>
                    @error('adjustmentType')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="adjustment-amount" class="block text-sm font-medium text-base-content">Amount</label>
                    <input
                        id="adjustment-amount"
                        type="number"
                        min="0.01"
                        step="0.01"
                        wire:model="adjustmentAmount"
                        required
                        class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('adjustmentAmount') input-error @enderror"
                    >
                    @error('adjustmentAmount')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-base-300 bg-surface-subtle px-5 py-4 sm:px-6">
                <span wire:loading wire:target="addAdjustment,removeAdjustment" class="mr-auto text-xs font-medium text-primary">Updating payslip...</span>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="btn btn-primary min-h-11"
                >
                    Add adjustment
                </button>
            </div>
        </form>
    @endif

    <section aria-labelledby="attendance-summary-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 id="attendance-summary-heading" class="text-base font-semibold text-base-content">Attendance summary (informational)</h2>
            <p class="mt-1 text-xs text-ink-muted">Attendance and unpaid leave counts are displayed for reference only and do not reduce flat monthly pay.</p>
        </div>

        <dl class="grid grid-cols-2 gap-5 p-5 sm:grid-cols-5 sm:p-6">
            <div>
                <dt class="text-xs font-medium text-ink-muted">Present</dt>
                <dd class="mt-1 text-lg font-semibold tabular-nums text-status-present">{{ (int) ($attendanceSummary['present'] ?? 0) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-ink-muted">Late</dt>
                <dd class="mt-1 text-lg font-semibold tabular-nums text-amber-text">{{ (int) ($attendanceSummary['late'] ?? 0) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-ink-muted">Leave</dt>
                <dd class="mt-1 text-lg font-semibold tabular-nums text-status-leave">{{ (int) ($attendanceSummary['leave'] ?? 0) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-ink-muted">Absent</dt>
                <dd class="mt-1 text-lg font-semibold tabular-nums text-status-absent">{{ (int) ($attendanceSummary['absent'] ?? 0) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-ink-muted">Unpaid leave days</dt>
                <dd class="mt-1 text-lg font-semibold tabular-nums text-base-content">{{ (int) ($attendanceSummary['unpaid_leave_days'] ?? 0) }}</dd>
            </div>
        </dl>
    </section>
</div>
