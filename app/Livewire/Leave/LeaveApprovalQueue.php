<?php

namespace App\Livewire\Leave;

use App\Contracts\VisibilityScopeContract;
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
#[Title('Leave Approvals')]
class LeaveApprovalQueue extends Component
{
    use WithPagination;

    /**
     * @var array<int, string>
     */
    public array $rejectReasons = [];

    public string $statusMessage = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        $this->authorizeQueueAccess();
    }

    /**
     * Approve a pending leave request from the queue.
     */
    public function approve(int $requestId, LeaveService $leaveService): void
    {
        $approver = $this->authorizeQueueAccess();

        $this->statusMessage = '';
        $this->errorMessage = '';
        $this->resetValidation();

        $leaveRequest = LeaveRequest::query()->findOrFail($requestId);
        Gate::authorize('approve', $leaveRequest);

        try {
            $leaveService->approve($leaveRequest, $approver);
            unset($this->rejectReasons[$requestId]);
            $this->statusMessage = 'Leave request approved.';
        } catch (ValidationException $exception) {
            $firstMessage = collect($exception->errors())->flatten()->first();
            $this->errorMessage = is_string($firstMessage) ? $firstMessage : 'Unable to approve leave request.';
        }
    }

    /**
     * Reject a pending leave request with the inline reason entered for that row.
     */
    public function reject(int $requestId, LeaveService $leaveService): void
    {
        $approver = $this->authorizeQueueAccess();

        $this->statusMessage = '';
        $this->errorMessage = '';
        $this->resetValidation('rejectReasons.'.$requestId);

        $leaveRequest = LeaveRequest::query()->findOrFail($requestId);
        Gate::authorize('approve', $leaveRequest);

        $reason = (string) ($this->rejectReasons[$requestId] ?? '');

        try {
            $leaveService->reject($leaveRequest, $approver, $reason);
            unset($this->rejectReasons[$requestId]);
            $this->statusMessage = 'Leave request rejected.';
        } catch (ValidationException $exception) {
            $errors = $exception->errors();

            if (isset($errors['rejection_reason'][0])) {
                $this->addError('rejectReasons.'.$requestId, $errors['rejection_reason'][0]);

                return;
            }

            $firstMessage = collect($errors)->flatten()->first();
            $this->errorMessage = is_string($firstMessage) ? $firstMessage : 'Unable to reject leave request.';
        }
    }

    public function render(VisibilityScopeContract $scope): View
    {
        $user = $this->authorizeQueueAccess();

        /** @var Builder<Model> $baseQuery */
        $baseQuery = LeaveRequest::query()
            ->where('status', 'pending');

        $query = $scope->apply($baseQuery, $user, 'leave_requests')
            ->with([
                'employee:id,employee_code,full_name,manager_id,department_id',
                'employee.department:id,name,manager_id',
                'leaveType:id,name,code',
            ]);

        if (! $user->isAdmin() && $user->employee_id !== null) {
            $query->where('employee_id', '!=', $user->employee_id);
        }

        $requests = $query
            ->orderBy('start_date')
            ->orderBy('id')
            ->paginate(15);

        return view('livewire.leave.leave-approval-queue', [
            'requests' => $requests,
        ]);
    }

    /**
     * Restrict the approval queue to active HR admins and managers.
     */
    protected function authorizeQueueAccess(): User
    {
        $user = Auth::user();
        abort_unless(
            $user instanceof User && $user->is_active && ($user->isAdmin() || $user->isManager()),
            403
        );

        return $user;
    }
}
