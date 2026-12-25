<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-ink">My Payslips</h1>
        <p class="mt-1 text-sm text-ink-muted">
            View and download your finalized monthly payslips. Draft payroll runs remain hidden until finalized by HR.
        </p>
    </div>

    <section aria-labelledby="my-payslips-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 id="my-payslips-heading" class="text-base font-semibold text-ink">Finalized payslips</h2>
        </div>

        @if ($payslips->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-ink">No finalized payslips available yet.</p>
                <p class="mt-1 text-xs text-ink-muted">
                    @if ($isAdmin && ! $hasEmployeeProfile)
                        This account is not linked to an employee profile. Use Payroll Periods to manage all employees.
                    @else
                        Once HR finalizes a payroll period, your payslip will appear here for viewing and PDF download.
                    @endif
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[40rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                            <th scope="col" class="px-5 py-3">Period</th>
                            <th scope="col" class="px-5 py-3 text-right">Basic salary</th>
                            <th scope="col" class="px-5 py-3 text-right">Earnings</th>
                            <th scope="col" class="px-5 py-3 text-right">Deductions</th>
                            <th scope="col" class="px-5 py-3 text-right">Net salary</th>
                            <th scope="col" class="px-5 py-3">PDF generated</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($payslips as $payslip)
                            @php
                                $period = $payslip->payrollPeriod;
                                $periodLabel = $period !== null
                                    ? (\Carbon\CarbonImmutable::create((int) $period->year, (int) $period->month, 1)?->format('F Y') ?? sprintf('%04d-%02d', (int) $period->year, (int) $period->month))
                                    : '-';
                                $generatedLabel = $payslip->generated_at !== null
                                    ? $payslip->generated_at->copy()->setTimezone($timezone)->format('Y-m-d H:i')
                                    : 'Pending';
                            @endphp
                            <tr wire:key="my-payslip-{{ $payslip->id }}">
                                <td class="px-5 py-3 font-medium text-ink">{{ $periodLabel }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink">{{ \App\Support\Money::format($payslip->basic_salary) }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-status-present">{{ \App\Support\Money::format($payslip->earnings_total) }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-amber-text">{{ \App\Support\Money::format($payslip->deductions_total) }}</td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-ink">{{ \App\Support\Money::format($payslip->net_salary) }}</td>
                                <td class="px-5 py-3 tabular-nums text-xs text-ink-muted">{{ $generatedLabel }}</td>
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
                                                class="inline-flex min-h-9 items-center rounded-md bg-teal-primary px-3 py-1.5 text-xs font-medium text-white no-underline hover:bg-teal-hover"
                                            >
                                                Download PDF
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($payslips->hasPages())
                <div class="border-t border-border-subtle px-5 py-4">
                    {{ $payslips->links() }}
                </div>
            @endif
        @endif
    </section>
</div>
