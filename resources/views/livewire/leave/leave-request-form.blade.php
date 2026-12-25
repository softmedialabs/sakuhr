<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Request Leave</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Submit a leave request. Working days exclude non-working schedule days and registered holidays.
            </p>
        </div>

        <a
            href="{{ route('leave.index') }}"
            wire:navigate
            class="inline-flex min-h-11 items-center justify-center rounded-md border border-border-subtle bg-surface px-4 py-2 text-sm font-medium text-ink no-underline hover:border-teal-primary hover:text-teal-primary"
        >
            Back to leave requests
        </a>
    </div>

    <section aria-labelledby="my-balances-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 id="my-balances-heading" class="text-base font-semibold text-ink">Your {{ $currentYear }} balances</h2>
        </div>

        @if ($balances->isEmpty())
            <div class="px-5 py-6 text-sm text-ink-muted">
                No leave balances are assigned to your account for {{ $currentYear }} yet. Contact HR admin if you need a quota configured.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[32rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                            <th scope="col" class="px-5 py-3">Leave type</th>
                            <th scope="col" class="px-5 py-3 text-right">Quota</th>
                            <th scope="col" class="px-5 py-3 text-right">Used</th>
                            <th scope="col" class="px-5 py-3 text-right">Pending</th>
                            <th scope="col" class="px-5 py-3 text-right">Available</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($balances as $row)
                            <tr wire:key="my-balance-{{ $row['id'] }}">
                                <td class="px-5 py-3 font-medium text-ink">{{ $row['leave_type'] }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink">{{ $row['quota'] }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink-muted">{{ $row['used'] }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-amber-text">{{ $row['pending'] }}</td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums {{ $row['available'] > 0 ? 'text-status-present' : 'text-status-absent' }}">
                                    {{ $row['available'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <form wire:submit="submit" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 class="text-base font-semibold text-ink">Leave details</h2>
        </div>

        <div class="space-y-5 p-5 sm:p-6">
            @error('schedule')
                <div role="alert" class="rounded-md border border-status-absent/30 bg-surface px-4 py-3 text-sm font-medium text-status-absent">
                    {{ $message }}
                </div>
            @enderror

            <div>
                <label for="leave-type-select" class="block text-sm font-medium text-ink">Leave type</label>
                <select
                    id="leave-type-select"
                    wire:model.live="leave_type_id"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                >
                    <option value="">Select leave type</option>
                    @foreach ($leaveTypes as $leaveType)
                        <option value="{{ $leaveType->id }}">
                            {{ $leaveType->name }} ({{ $leaveType->is_paid ? 'Paid' : 'Unpaid' }})
                        </option>
                    @endforeach
                </select>
                @if ($selectedLeaveType && $selectedLeaveType->requires_attachment)
                    <p class="mt-1.5 text-xs font-medium text-amber-text">
                        This leave type requires a supporting attachment (PDF, JPG, or PNG).
                    </p>
                @endif
                @error('leave_type_id')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="leave-start-date" class="block text-sm font-medium text-ink">Start date</label>
                    <input
                        id="leave-start-date"
                        type="date"
                        wire:model.live="start_date"
                        required
                        class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                    >
                    @error('start_date')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="leave-end-date" class="block text-sm font-medium text-ink">End date</label>
                    <input
                        id="leave-end-date"
                        type="date"
                        wire:model.live="end_date"
                        required
                        class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                    >
                    @error('end_date')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if ($preview['error'] !== '')
                <p role="alert" class="text-xs font-medium text-status-absent">{{ $preview['error'] }}</p>
            @elseif ($start_date !== '' && $end_date !== '')
                <div role="status" class="rounded-md border border-border-subtle bg-canvas px-4 py-3 text-sm text-ink">
                    <span class="font-semibold tabular-nums">{{ $preview['total'] }} working day(s)</span>
                    @if ($preview['byYear'] !== [])
                        <span class="ml-2 text-xs text-ink-muted tabular-nums">
                            (@foreach ($preview['byYear'] as $year => $days){{ $year }}: {{ $days }} day(s)@if (! $loop->last), @endif @endforeach)
                        </span>
                    @else
                        <span class="ml-2 text-xs font-medium text-amber-text">No working days fall in this range.</span>
                    @endif
                </div>
            @endif

            <div>
                <label for="leave-reason" class="block text-sm font-medium text-ink">Reason</label>
                <textarea
                    id="leave-reason"
                    rows="3"
                    wire:model="reason"
                    required
                    placeholder="Provide brief context for your request"
                    class="mt-1.5 block w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-teal-primary"
                ></textarea>
                @error('reason')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2">
                <label for="leave-attachment" class="block text-sm font-medium text-ink">
                    Supporting attachment
                    <span class="text-xs font-normal text-ink-muted">
                        ({{ $selectedLeaveType && $selectedLeaveType->requires_attachment ? 'required' : 'optional' }}, PDF, JPG, or PNG, max 5 MB)
                    </span>
                </label>
                <input
                    id="leave-attachment"
                    type="file"
                    accept="application/pdf,image/jpeg,image/png"
                    wire:model="attachment"
                    class="block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink file:mr-3 file:rounded file:border-0 file:bg-teal-soft file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-teal-primary"
                >

                <div wire:loading wire:target="attachment" role="status" class="text-xs font-medium text-teal-primary">
                    Uploading attachment...
                </div>

                @if ($attachment instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile)
                    <div class="flex items-center justify-between gap-3 pt-1 text-xs text-ink-muted">
                        <span class="truncate">Selected: {{ $attachment->getClientOriginalName() }}</span>
                        <button
                            type="button"
                            wire:click="clearAttachment"
                            class="min-h-8 shrink-0 rounded px-2 py-1 font-medium text-status-absent hover:bg-canvas"
                        >
                            Remove
                        </button>
                    </div>
                @endif

                @error('attachment')
                    <p role="alert" class="text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-subtle bg-canvas px-5 py-4 sm:px-6">
            <span wire:loading wire:target="submit" class="mr-auto text-xs font-medium text-teal-primary">Submitting leave request...</span>

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="submit,attachment"
                @disabled(! $hasActiveSchedule)
                class="inline-flex min-h-11 items-center justify-center rounded-md bg-teal-primary px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-teal-hover disabled:opacity-60"
            >
                Submit leave request
            </button>
        </div>
    </form>
</div>
