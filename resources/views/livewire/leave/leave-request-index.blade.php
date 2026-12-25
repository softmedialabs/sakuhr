<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Leave Requests</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Track submitted leave requests, statuses, attachments, and decision notes within your access scope ({{ $timezone }}).
            </p>
        </div>

        @if ($canCreate)
            <a
                href="{{ route('leave.create') }}"
                wire:navigate
                class="inline-flex min-h-11 items-center justify-center rounded-md bg-teal-primary px-4 py-2 text-sm font-medium text-white no-underline transition-colors hover:bg-teal-hover"
            >
                Request leave
            </a>
        @endif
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

    <section aria-label="Leave requests" class="rounded-lg border border-border-subtle bg-surface">
        <div class="flex flex-col gap-3 border-b border-border-subtle p-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="w-full sm:max-w-xs">
                <label for="leave-status-filter" class="block text-xs font-medium text-ink-muted">Status</label>
                <select
                    id="leave-status-filter"
                    wire:model.live="statusFilter"
                    class="mt-1 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                >
                    <option value="">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>

            @if ($hasFilters)
                <button
                    type="button"
                    wire:click="clearFilters"
                    class="inline-flex min-h-10 items-center justify-center rounded-md border border-border-subtle bg-surface px-3 py-2 text-xs font-medium text-teal-primary hover:bg-teal-soft"
                >
                    Reset filter
                </button>
            @endif
        </div>

        <div wire:loading role="status" class="border-b border-border-subtle bg-canvas px-5 py-2.5 text-xs font-medium text-teal-primary">
            Loading leave requests...
        </div>

        @if ($leaveRequests->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-sm font-medium text-ink">
                    {{ $hasFilters ? 'No leave requests match this status filter.' : 'No leave requests recorded yet.' }}
                </p>
                <p class="mt-1 text-xs text-ink-muted">
                    {{ $canCreate ? 'Use Request leave to submit a new leave request.' : 'Submitted leave requests will appear here.' }}
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[52rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                            <th scope="col" class="px-5 py-3">Employee</th>
                            <th scope="col" class="px-5 py-3">Type</th>
                            <th scope="col" class="px-5 py-3">Dates</th>
                            <th scope="col" class="px-5 py-3 text-right">Days</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3">Attachment</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($leaveRequests as $leaveRequest)
                            @php
                                $statusClasses = match ((string) $leaveRequest->status) {
                                    'approved' => 'text-status-present',
                                    'pending' => 'text-amber-text',
                                    'rejected' => 'text-status-absent',
                                    default => 'text-ink-muted',
                                };
                            @endphp
                            <tr wire:key="leave-request-{{ $leaveRequest->id }}">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-ink">{{ $leaveRequest->employee?->full_name ?? '-' }}</p>
                                    <p class="text-xs tabular-nums text-ink-muted">{{ $leaveRequest->employee?->employee_code ?? '' }}</p>
                                </td>
                                <td class="px-5 py-3 text-ink">{{ $leaveRequest->leaveType?->name ?? '-' }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">
                                    {{ $leaveRequest->start_date->format('Y-m-d') }} to {{ $leaveRequest->end_date->format('Y-m-d') }}
                                </td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink">{{ (int) $leaveRequest->total_days }}</td>
                                <td class="px-5 py-3">
                                    <span class="text-xs font-semibold {{ $statusClasses }}">
                                        {{ ucfirst((string) $leaveRequest->status) }}
                                    </span>
                                    @if ($leaveRequest->rejection_reason)
                                        <p class="mt-0.5 max-w-xs text-xs text-ink-muted">{{ $leaveRequest->rejection_reason }}</p>
                                    @elseif ($leaveRequest->decided_at)
                                        <p class="mt-0.5 text-xs tabular-nums text-ink-muted">
                                            {{ $leaveRequest->decided_at->setTimezone($timezone)->format('Y-m-d H:i') }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs">
                                    @if ($leaveRequest->attachment_path)
                                        <a
                                            href="{{ route('leave.attachment', $leaveRequest) }}"
                                            class="font-medium text-teal-primary hover:text-teal-hover"
                                        >
                                            Download
                                        </a>
                                    @else
                                        <span class="text-ink-muted">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    @if (\Illuminate\Support\Facades\Gate::allows('cancel', $leaveRequest))
                                        <button
                                            type="button"
                                            wire:click="cancel({{ $leaveRequest->id }})"
                                            wire:loading.attr="disabled"
                                            wire:confirm="Cancel this leave request?"
                                            class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-status-absent hover:border-status-absent disabled:opacity-60"
                                        >
                                            Cancel
                                        </button>
                                    @else
                                        <span class="text-xs text-ink-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($leaveRequests->hasPages())
                <div class="border-t border-border-subtle px-5 py-4">
                    {{ $leaveRequests->links() }}
                </div>
            @endif
        @endif
    </section>
</div>
