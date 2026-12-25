<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\VisibilityScopeContract;
use App\Http\Controllers\Controller;
use App\Http\Resources\LeaveRequestResource;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class LeaveRequestController extends Controller
{
    /**
     * Return paginated leave requests scoped to the authenticated user's visibility.
     */
    public function index(Request $request, VisibilityScopeContract $visibility): AnonymousResourceCollection
    {
        /** @var array{status?: string|null, per_page?: int|string|null} $validated */
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'cancelled'])],
            'per_page' => ['nullable', 'integer'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $perPage = max(1, min(100, (int) ($validated['per_page'] ?? 25)));

        /** @var Builder<Model> $query */
        $query = LeaveRequest::query()->with([
            'employee:id,employee_code,full_name',
            'leaveType:id,name,code,is_paid',
        ]);

        $scoped = $visibility->apply($query, $user, 'leave_requests');

        if (isset($validated['status'])) {
            $scoped->where('status', $validated['status']);
        }

        $leaveRequests = $scoped
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return LeaveRequestResource::collection($leaveRequests);
    }
}
