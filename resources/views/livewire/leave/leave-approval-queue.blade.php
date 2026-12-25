<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">Leave Approvals</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Review pending leave requests assigned to your approval scope.
        </p>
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

    <section aria-label="Pending leave requests" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 class="text-base font-semibold text-base-content">Pending queue</h2>
        </div>

        <div wire:loading wire:target="approve,reject" role="status" class="border-b border-base-300 bg-surface-subtle px-5 py-2.5 text-xs font-medium text-primary">
            Processing decision...
        </div>

        @if ($requests->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-sm font-medium text-base-content">No pending leave requests waiting for review.</p>
                <p class="mt-1 text-xs text-ink-muted">New requests within your team or admin fallback scope will appear here.</p>
            </div>
        @else
            <div class="divide-y divide-base-300">
                @foreach ($requests as $leaveRequest)
                    <article wire:key="leave-approval-{{ $leaveRequest->id }}" class="space-y-4 p-5 sm:p-6">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-base font-semibold text-base-content">
                                    {{ $leaveRequest->employee?->full_name ?? '-' }}
                                    <span class="ml-1 text-xs font-normal tabular-nums text-ink-muted">
                                        {{ $leaveRequest->employee?->employee_code ?? '' }}
                                    </span>
                                </p>
                                <p class="mt-0.5 text-sm text-ink-muted">
                                    {{ $leaveRequest->leaveType?->name ?? '-' }}
                                    <span class="mx-1">|</span>
                                    <span class="tabular-nums">{{ $leaveRequest->start_date->format('Y-m-d') }} to {{ $leaveRequest->end_date->format('Y-m-d') }}</span>
                                    <span class="mx-1">|</span>
                                    <span class="font-medium tabular-nums text-base-content">{{ (int) $leaveRequest->total_days }} working day(s)</span>
                                </p>
                            </div>

                            @if ($leaveRequest->attachment_path)
                                <a
                                    href="{{ route('leave.attachment', $leaveRequest) }}"
                                    class="btn btn-sm btn-outline min-h-9 shrink-0 border-base-300 bg-base-100 text-base-content no-underline hover:border-primary hover:bg-base-100 hover:text-primary"
                                >
                                    Download attachment
                                </a>
                            @endif
                        </div>

                        <p class="text-sm text-base-content">
                            <span class="font-medium text-ink-muted">Reason:</span>
                            {{ $leaveRequest->reason }}
                        </p>

                        <div class="flex flex-col gap-3 pt-1 lg:flex-row lg:items-start">
                            <div class="flex-1">
                                <label for="reject-reason-{{ $leaveRequest->id }}" class="block text-xs font-medium text-ink-muted">
                                    Rejection reason (required if rejecting)
                                </label>
                                <input
                                    id="reject-reason-{{ $leaveRequest->id }}"
                                    type="text"
                                    wire:model="rejectReasons.{{ $leaveRequest->id }}"
                                    placeholder="Explain why this request cannot be approved"
                                    class="input input-bordered mt-1 min-h-11 w-full bg-surface-subtle @error('rejectReasons.'.$leaveRequest->id) input-error @enderror"
                                >
                                @error('rejectReasons.'.$leaveRequest->id)
                                    <p role="alert" class="mt-1 text-xs font-medium text-status-absent">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex shrink-0 items-center gap-2 lg:pt-5">
                                <button
                                    type="button"
                                    wire:click="approve({{ $leaveRequest->id }})"
                                    wire:loading.attr="disabled"
                                    class="btn btn-primary min-h-11"
                                >
                                    Approve
                                </button>
                                <button
                                    type="button"
                                    wire:click="reject({{ $leaveRequest->id }})"
                                    wire:loading.attr="disabled"
                                    class="btn btn-outline min-h-11 border-status-absent/30 text-status-absent hover:border-status-absent hover:bg-status-absent-bg"
                                >
                                    Reject
                                </button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($requests->hasPages())
                <div class="border-t border-base-300 px-5 py-4">
                    {{ $requests->links() }}
                </div>
            @endif
        @endif
    </section>
</div>
