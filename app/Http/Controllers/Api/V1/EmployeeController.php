<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\VisibilityScopeContract;
use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    /**
     * Return paginated employee records scoped to the authenticated user's visibility.
     */
    public function index(Request $request, VisibilityScopeContract $visibility): AnonymousResourceCollection
    {
        /** @var array{status?: string|null, department_id?: int|string|null, per_page?: int|string|null} $validated */
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['active', 'probation', 'resigned'])],
            'department_id' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $perPage = max(1, min(100, (int) ($validated['per_page'] ?? 25)));

        /** @var Builder<Model> $query */
        $query = Employee::query()->with([
            'department:id,name,code,manager_id',
            'jobPosition:id,name,code',
        ]);

        $scoped = $visibility->apply($query, $user, 'employees');

        if (isset($validated['status'])) {
            $scoped->where('employment_status', $validated['status']);
        }

        if (isset($validated['department_id'])) {
            $scoped->where('department_id', (int) $validated['department_id']);
        }

        $employees = $scoped
            ->orderBy('full_name')
            ->orderBy('id')
            ->paginate($perPage);

        return EmployeeResource::collection($employees);
    }
}
