<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Payslip {{ $periodLabel }}</h1>
            <p class="mt-1 text-sm text-ink-muted">
                {{ $payslip->employee?->full_name ?? '-' }}
                <span aria-hidden="true"> / </span>
                <span class="tabular-nums">{{ $payslip->employee?->employee_code ?? '-' }}</span>
                <span aria-hidden="true"> / </span>
                <span class="font-semibold {{ $isDraft ? 'text-amber-text' : 'text-status-present' }}">
                    {{ $isDraft ? 'Draft' : 'Finalized' }}
                </span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ $isAdmin ? route('payroll.periods') : route('payroll.my-payslips') }}"
                wire:navigate
                class="inline-flex min-h-11 items-center justify-center rounded-md border border-border-subtle bg-surface px-4 py-2 text-sm font-medium text-ink no-underline hover:border-teal-primary hover:text-teal-primary"
            >
                {{ $isAdmin ? 'Back to periods' : 'Back to my payslips' }}
            </a>

            @if ($payslip->pdf_path)
                <a
                    href="{{ route('payroll.payslips.pdf', $payslip) }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-md bg-teal-primary px-4 py-2 text-sm font-medium text-white no-underline hover:bg-teal-hover"
                >
                    Download PDF
                </a>
            @endif
        </div>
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

    @if (! $isDraft)
        <p class="rounded-lg border border-border-subtle bg-surface px-4 py-3 text-xs text-ink-muted">
            This payslip is finalized and immutable. All amounts reflect the snapshot captured when payroll was generated.
            @if ($formattedGeneratedAt !== null)
                PDF generated at <span class="tabular-nums font-medium text-ink">{{ $formattedGeneratedAt }}</span> ({{ $timezone }}).
            @endif
        </p>
    @endif

    <section aria-labelledby="payslip-summary-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 id="payslip-summary-heading" class="text-base font-semibold text-ink">Summary</h2>
        </div>

        <dl class="grid grid-cols-1 gap-x-6 gap-y-5 p-5 sm:grid-cols-2 lg:grid-cols-4 sm:p-6">
            <div>
                <dt class="text-xs font-medium text-ink-muted">Department</dt>
                <dd class="mt-1 text-sm font-medium text-ink">{{ $payslip->employee?->department?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-ink-muted">Job position</dt>
                <dd class="mt-1 text-sm font-medium text-ink">{{ $payslip->employee?->jobPosition?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-ink-muted">Period range</dt>
                <dd class="mt-1 text-sm tabular-nums text-ink">
                    {{ $period?->start_date->format('Y-m-d') ?? '-' }} to {{ $period?->end_date->format('Y-m-d') ?? '-' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-ink-muted">Net salary</dt>
                <dd class="mt-1 text-lg font-semibold tabular-nums text-teal-primary">{{ \App\Support\Money::format($payslip->net_salary) }}</dd>
            </div>
        </dl>
    </section>

    <section aria-labelledby="earnings-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 id="earnings-heading" class="text-base font-semibold text-ink">Earnings</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[36rem] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                        <th scope="col" class="px-5 py-3">Description</th>
                        <th scope="col" class="px-5 py-3">Source</th>
                        <th scope="col" class="px-5 py-3 text-right">Amount</th>
                        @if ($isAdmin && $isDraft)
                            <th scope="col" class="px-5 py-3 text-right">Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    <tr>
                        <td class="px-5 py-3 font-medium text-ink">Basic salary</td>
                        <td class="px-5 py-3 text-ink-muted">Snapshot</td>
                        <td class="px-5 py-3 text-right tabular-nums text-ink">{{ \App\Support\Money::format($payslip->basic_salary) }}</td>
                        @if ($isAdmin && $isDraft)
                            <td class="px-5 py-3 text-right text-xs text-ink-muted">-</td>
                        @endif
                    </tr>
                    @foreach ($earnings as $item)
                        @php
                            $itemId = (string) ($item['id'] ?? $loop->index);
                            $isManual = ($item['source'] ?? 'component') === 'manual';
                        @endphp
                        <tr wire:key="earning-{{ $itemId }}">
                            <td class="px-5 py-3 font-medium text-ink">{{ $item['name'] ?? '-' }}</td>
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
                                            class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-status-absent hover:border-status-absent disabled:opacity-60"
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
                    <tr class="bg-canvas font-semibold">
                        <td colspan="2" class="px-5 py-3 text-ink">Total additional earnings</td>
                        <td class="px-5 py-3 text-right tabular-nums text-ink">{{ \App\Support\Money::format($payslip->earnings_total) }}</td>
                        @if ($isAdmin && $isDraft)
                            <td class="px-5 py-3"></td>
                        @endif
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section aria-labelledby="deductions-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 id="deductions-heading" class="text-base font-semibold text-ink">Deductions</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[36rem] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                        <th scope="col" class="px-5 py-3">Description</th>
                        <th scope="col" class="px-5 py-3">Source</th>
                        <th scope="col" class="px-5 py-3 text-right">Amount</th>
                        @if ($isAdmin && $isDraft)
                            <th scope="col" class="px-5 py-3 text-right">Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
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
                            <tr wire:key="deduction-{{ $itemId }}">
                                <td class="px-5 py-3 font-medium text-ink">{{ $item['name'] ?? '-' }}</td>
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
                                                class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-status-absent hover:border-status-absent disabled:opacity-60"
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
                    <tr class="bg-canvas font-semibold">
                        <td colspan="2" class="px-5 py-3 text-ink">Total deductions</td>
                        <td class="px-5 py-3 text-right tabular-nums text-ink">{{ \App\Support\Money::format($payslip->deductions_total) }}</td>
                        @if ($isAdmin && $isDraft)
                            <td class="px-5 py-3"></td>
                        @endif
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    @if ($isAdmin && $isDraft)
        <form wire:submit="addAdjustment" class="rounded-lg border border-border-subtle bg-surface">
            <div class="border-b border-border-subtle px-5 py-4">
                <h2 class="text-base font-semibold text-ink">Add manual adjustment</h2>
                <p class="mt-1 text-xs text-ink-muted">Manual items persist when this draft period is regenerated.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-4 sm:items-end sm:p-6">
                <div class="sm:col-span-2">
                    <label for="adjustment-name" class="block text-sm font-medium text-ink">Description</label>
                    <input
                        id="adjustment-name"
                        type="text"
                        wire:model="adjustmentName"
                        required
                        placeholder="Overtime or reimbursement"
                        class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                    >
                    @error('adjustmentName')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="adjustment-type" class="block text-sm font-medium text-ink">Type</label>
                    <select
                        id="adjustment-type"
                        wire:model="adjustmentType"
                        class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                    >
                        <option value="earning">Earning</option>
                        <option value="deduction">Deduction</option>
                    </select>
                    @error('adjustmentType')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="adjustment-amount" class="block text-sm font-medium text-ink">Amount</label>
                    <input
                        id="adjustment-amount"
                        type="number"
                        min="0.01"
                        step="0.01"
                        wire:model="adjustmentAmount"
                        required
                        class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                    >
                    @error('adjustmentAmount')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-border-subtle bg-canvas px-5 py-4 sm:px-6">
                <span wire:loading wire:target="addAdjustment,removeAdjustment" class="mr-auto text-xs font-medium text-teal-primary">Updating payslip...</span>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="inline-flex min-h-11 items-center justify-center rounded-md bg-teal-primary px-5 py-2.5 text-sm font-medium text-white hover:bg-teal-hover disabled:opacity-60"
                >
                    Add adjustment
                </button>
            </div>
        </form>
    @endif

    <section aria-labelledby="attendance-summary-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 id="attendance-summary-heading" class="text-base font-semibold text-ink">Attendance summary (informational)</h2>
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
                <dd class="mt-1 text-lg font-semibold tabular-nums text-ink">{{ (int) ($attendanceSummary['unpaid_leave_days'] ?? 0) }}</dd>
            </div>
        </dl>
    </section>
</div>
