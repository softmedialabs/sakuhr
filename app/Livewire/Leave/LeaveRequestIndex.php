<?php

namespace App\Livewire\Leave;

use App\Contracts\VisibilityScopeContract;
use App\Models\CompanySetting;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\LeaveService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Leave Requests')]
class LeaveRequestIndex extends Component
{
    use WithPagination;

    /**
     * @var list<string>
     */
    private const ALLOWED_STATUSES = ['pending', 'approved', 'rejected', 'cancelled'];

    public string $statusFilter = '';

    public string $statusMessage = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', LeaveRequest::class);

        $flashStatus = session('leave_status');

        if (is_string($flashStatus) && $flashStatus !== '') {
            $this->statusMessage = $flashStatus;
        }
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->statusFilter = '';
        $this->resetPage();
    }

    /**
     * Cancel an authorized leave request and refund balance when applicable.
     */
    public function cancel(int $requestId, LeaveService $leaveService): void
    {
        Gate::authorize('viewAny', LeaveRequest::class);

        $this->statusMessage = '';
        $this->errorMessage = '';

        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $leaveRequest = LeaveRequest::query()->findOrFail($requestId);
        Gate::authorize('cancel', $leaveRequest);

        try {
            $leaveService->cancel($leaveRequest, $user);
            $this->statusMessage = 'Leave request cancelled.';
        } catch (ValidationException $exception) {
            $firstMessage = collect($exception->errors())->flatten()->first();
            $this->errorMessage = is_string($firstMessage) ? $firstMessage : 'Unable to cancel leave request.';
        }
    }

    public function render(VisibilityScopeContract $scope): View
    {
        Gate::authorize('viewAny', LeaveRequest::class);

        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $validStatus = in_array($this->statusFilter, self::ALLOWED_STATUSES, true)
            ? $this->statusFilter
            : null;

        /** @var Builder<Model> $baseQuery */
        $baseQuery = LeaveRequest::query();

        $query = $scope->apply($baseQuery, $user, 'leave_requests')
            ->with([
                'employee:id,employee_code,full_name,manager_id,department_id',
                'employee.department:id,name,manager_id',
                'leaveType:id,name,code',
                'approver:id,name',
            ]);

        if ($validStatus !== null) {
            $query->where('status', $validStatus);
        }

        $leaveRequests = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.leave.leave-request-index', [
            'leaveRequests' => $leaveRequests,
            'timezone' => $this->resolveTimezone(),
            'canCreate' => Gate::allows('create', LeaveRequest::class),
            'hasFilters' => $validStatus !== null,
        ]);
    }

    /**
     * Resolve the configured company timezone with a safe Jakarta fallback.
     */
    protected function resolveTimezone(): string
    {
        $configuredTimezone = CompanySetting::query()->value('timezone');

        return is_string($configuredTimezone) && $configuredTimezone !== ''
            ? $configuredTimezone
            : 'Asia/Jakarta';
    }
}
