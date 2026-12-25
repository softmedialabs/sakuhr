<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\VisibilityScopeContract;
use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    /**
     * Return paginated attendance records scoped to the authenticated user's visibility.
     */
    public function index(Request $request, VisibilityScopeContract $visibility): AnonymousResourceCollection
    {
        /** @var array{start_date?: string|null, end_date?: string|null, status?: string|null, per_page?: int|string|null} $validated */
        $validated = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when($request->filled('start_date'), ['after_or_equal:start_date']),
            ],
            'status' => ['nullable', Rule::in(['present', 'late', 'absent', 'leave'])],
            'per_page' => ['nullable', 'integer'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $perPage = max(1, min(100, (int) ($validated['per_page'] ?? 25)));

        /** @var Builder<Model> $query */
        $query = Attendance::query()->with([
            'employee:id,employee_code,full_name',
        ]);

        $scoped = $visibility->apply($query, $user, 'attendances');

        if (isset($validated['start_date'])) {
            $scoped->whereDate('date', '>=', $validated['start_date']);
        }

        if (isset($validated['end_date'])) {
            $scoped->whereDate('date', '<=', $validated['end_date']);
        }

        if (isset($validated['status'])) {
            $scoped->where('status', $validated['status']);
        }

        $attendances = $scoped
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate($perPage);

        return AttendanceResource::collection($attendances);
    }
}
