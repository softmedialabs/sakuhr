<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-base-content">Leave Requests</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Track submitted leave requests, statuses, attachments, and decision notes within your access scope ({{ $timezone }}).
            </p>
        </div>

        @if ($canCreate)
            <a
                href="{{ route('leave.create') }}"
                wire:navigate
                class="btn btn-primary min-h-11 no-underline"
            >
                Request leave
            </a>
        @endif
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

    <section aria-label="Leave requests" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="flex flex-col gap-3 border-b border-base-300 p-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="w-full sm:max-w-xs">
                <label for="leave-status-filter" class="block text-xs font-medium text-ink-muted">Status</label>
                <select
                    id="leave-status-filter"
                    wire:model.live="statusFilter"
                    class="select select-bordered mt-1 min-h-11 w-full bg-surface-subtle"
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
                    class="btn btn-sm btn-outline min-h-10 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                >
                    Reset filter
                </button>
            @endif
        </div>

        <div wire:loading role="status" class="border-b border-base-300 bg-surface-subtle px-5 py-2.5 text-xs font-medium text-primary">
            Loading leave requests...
        </div>

        @if ($leaveRequests->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-sm font-medium text-base-content">
                    {{ $hasFilters ? 'No leave requests match this status filter.' : 'No leave requests recorded yet.' }}
                </p>
                <p class="mt-1 text-xs text-ink-muted">
                    {{ $canCreate ? 'Use Request leave to submit a new leave request.' : 'Submitted leave requests will appear here.' }}
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table min-w-[52rem]">
                    <thead>
                        <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                            <th scope="col" class="px-5 py-3">Employee</th>
                            <th scope="col" class="px-5 py-3">Type</th>
                            <th scope="col" class="px-5 py-3">Dates</th>
                            <th scope="col" class="px-5 py-3 text-right">Days</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3">Attachment</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($leaveRequests as $leaveRequest)
                            @php
                                $statusClasses = match ((string) $leaveRequest->status) {
                                    'approved' => 'bg-status-present-bg text-status-present',
                                    'pending' => 'bg-status-pending-bg text-status-pending',
                                    'rejected' => 'bg-status-absent-bg text-status-absent',
                                    default => 'bg-surface-subtle text-ink-muted',
                                };
                            @endphp
                            <tr wire:key="leave-request-{{ $leaveRequest->id }}" class="hover:bg-base-200/50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-base-content">{{ $leaveRequest->employee?->full_name ?? '-' }}</p>
                                    <p class="text-xs tabular-nums text-ink-muted">{{ $leaveRequest->employee?->employee_code ?? '' }}</p>
                                </td>
                                <td class="px-5 py-3 text-base-content">{{ $leaveRequest->leaveType?->name ?? '-' }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">
                                    {{ $leaveRequest->start_date->format('Y-m-d') }} to {{ $leaveRequest->end_date->format('Y-m-d') }}
                                </td>
                                <td class="px-5 py-3 text-right tabular-nums text-base-content">{{ (int) $leaveRequest->total_days }}</td>
                                <td class="px-5 py-3">
                                    <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $statusClasses }}">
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
                                            class="font-medium text-primary hover:text-secondary"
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
                                            class="btn btn-sm btn-outline min-h-9 border-status-absent/30 text-status-absent hover:border-status-absent hover:bg-status-absent-bg"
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
                <div class="border-t border-base-300 px-5 py-4">
                    {{ $leaveRequests->links() }}
                </div>
            @endif
        @endif
    </section>
</div>
