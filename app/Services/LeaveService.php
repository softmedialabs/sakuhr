<?php

namespace App\Services;

use App\Events\LeaveApproved;
use App\Events\LeaveRejected;
use App\Events\LeaveSubmitted;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Support\LeaveDayCalculator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class LeaveService
{
    /**
     * @var list<string>
     */
    private const ALLOWED_ATTACHMENT_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

    /**
     * Validate and submit a pending leave request with atomic cross-year balance checks.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ValidationException
     */
    public function submit(Employee $employee, array $payload): LeaveRequest
    {
        $validated = $this->validateSubmission($payload);

        /** @var LeaveType $leaveType */
        $leaveType = LeaveType::query()->findOrFail($validated['leave_type_id']);

        if ($leaveType->requires_attachment && ! $validated['attachment'] instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'attachment' => 'A supporting attachment is required for this leave type.',
            ]);
        }

        $schedule = $this->activeWorkSchedule();
        $start = CarbonImmutable::parse($validated['start_date']);
        $end = CarbonImmutable::parse($validated['end_date']);
        $holidays = $this->holidayDatesBetween($start, $end);
        $daysByYear = LeaveDayCalculator::splitByYear($start, $end, $schedule, $holidays);
        $totalDays = array_sum($daysByYear);

        if ($totalDays <= 0) {
            throw ValidationException::withMessages([
                'start_date' => 'The selected date range contains no working days.',
            ]);
        }

        $attachmentPath = $this->storeAttachment($employee, $validated['attachment']);

        try {
            $leaveRequest = DB::transaction(function () use (
                $employee,
                $leaveType,
                $validated,
                $schedule,
                $daysByYear,
                $totalDays,
                $attachmentPath,
            ): LeaveRequest {
                // Lock the parent row so concurrent submits serialize when zero leave rows match.
                Employee::query()
                    ->whereKey($employee->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->guardNoOverlap($employee->id, $validated['start_date'], $validated['end_date']);

                $targetYears = array_keys($daysByYear);
                sort($targetYears);

                $pendingByYear = $this->pendingDaysByYear(
                    $employee->id,
                    $leaveType->id,
                    $schedule,
                    $targetYears,
                    true
                );

                $balances = $this->lockBalancesForYears($employee->id, $leaveType->id, $targetYears);

                foreach ($targetYears as $year) {
                    $daysNeeded = $daysByYear[$year];
                    $balance = $balances[$year];
                    $available = (int) $balance->quota - (int) $balance->used - ($pendingByYear[$year] ?? 0);

                    if ($available < $daysNeeded) {
                        throw ValidationException::withMessages([
                            'leave_type_id' => "Insufficient leave balance for year {$year} ({$available} day(s) remaining, {$daysNeeded} requested).",
                        ]);
                    }
                }

                return LeaveRequest::query()->create([
                    'employee_id' => $employee->id,
                    'leave_type_id' => $leaveType->id,
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                    'total_days' => $totalDays,
                    'reason' => $validated['reason'],
                    'attachment_path' => $attachmentPath,
                    'status' => 'pending',
                ]);
            });
        } catch (Throwable $exception) {
            $this->deleteQuietly($attachmentPath);

            throw $exception;
        }

        LeaveSubmitted::dispatch($leaveRequest);

        return $leaveRequest;
    }

    /**
     * Approve a pending leave request and deduct balances per year atomically.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function approve(LeaveRequest $request, User $approver): LeaveRequest
    {
        $approved = DB::transaction(function () use ($request, $approver): LeaveRequest {
            $locked = $this->lockPendingForApproval($request, $approver);

            $daysByYear = $this->calculateDaysByYear($locked);
            $targetYears = array_keys($daysByYear);
            sort($targetYears);

            $balances = $this->lockBalancesForYears($locked->employee_id, $locked->leave_type_id, $targetYears);

            foreach ($targetYears as $year) {
                $daysNeeded = $daysByYear[$year];
                $balance = $balances[$year];
                $remaining = (int) $balance->quota - (int) $balance->used;

                if ($remaining < $daysNeeded) {
                    throw ValidationException::withMessages([
                        'leave_type_id' => "Insufficient leave balance for year {$year} ({$remaining} day(s) remaining, {$daysNeeded} required).",
                    ]);
                }
            }

            foreach ($targetYears as $year) {
                $balance = $balances[$year];
                $balance->used = max(0, (int) $balance->used + $daysByYear[$year]);
                $balance->save();
            }

            // Persist recalculated total_days so requests stay consistent with deducted days; per-year snapshotting would need a schema migration.
            $locked->update([
                'total_days' => array_sum($daysByYear),
                'status' => 'approved',
                'approver_id' => $approver->id,
                'decided_at' => now()->setTimezone($this->storageTimezone()),
                'rejection_reason' => null,
            ]);

            return $locked;
        });

        LeaveApproved::dispatch($approved, $approver);

        return $approved;
    }

    /**
     * Reject a pending leave request with a mandatory reason while leaving balances untouched.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function reject(LeaveRequest $request, User $approver, string $reason): LeaveRequest
    {
        $trimmedReason = trim($reason);

        if ($trimmedReason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => 'A rejection reason is required.',
            ]);
        }

        if (mb_strlen($trimmedReason) > 1000) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Rejection reason must not exceed 1000 characters.',
            ]);
        }

        $rejected = DB::transaction(function () use ($request, $approver, $trimmedReason): LeaveRequest {
            $locked = $this->lockPendingForApproval($request, $approver);

            $locked->update([
                'status' => 'rejected',
                'approver_id' => $approver->id,
                'decided_at' => now()->setTimezone($this->storageTimezone()),
                'rejection_reason' => $trimmedReason,
            ]);

            return $locked;
        });

        LeaveRejected::dispatch($rejected, $approver, $trimmedReason);

        return $rejected;
    }

    /**
     * Cancel a pending or admin-cancelled approved leave request and refund used balance per year.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function cancel(LeaveRequest $request, User $actor): LeaveRequest
    {
        return DB::transaction(function () use ($request, $actor): LeaveRequest {
            /** @var LeaveRequest $locked */
            $locked = LeaveRequest::query()
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($locked->status, ['rejected', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This leave request can no longer be cancelled.',
                ]);
            }

            if ($locked->status === 'approved') {
                if (! $actor->is_active || ! $actor->isAdmin()) {
                    throw new AuthorizationException('Only HR admins can cancel approved leave requests.');
                }

                $daysByYear = $this->calculateDaysByYear($locked);
                $targetYears = array_keys($daysByYear);
                sort($targetYears);

                $balances = $this->lockBalancesByYear($locked->employee_id, $locked->leave_type_id, $targetYears);

                foreach ($targetYears as $year) {
                    $balance = $balances->get($year);

                    if (! $balance instanceof LeaveBalance) {
                        continue;
                    }

                    $balance->used = max(0, (int) $balance->used - $daysByYear[$year]);
                    $balance->save();
                }
            } elseif (! $actor->is_active || (! $actor->isAdmin() && $actor->employee_id !== $locked->employee_id)) {
                throw new AuthorizationException('You are not authorized to cancel this leave request.');
            }

            $locked->update([
                'status' => 'cancelled',
            ]);

            return $locked;
        });
    }

    /**
     * Validate a leave submission payload and verify MIME-derived attachment extensions.
     *
     * @param  array<string, mixed>  $payload
     * @return array{leave_type_id: int, start_date: string, end_date: string, reason: string, attachment: ?UploadedFile}
     *
     * @throws ValidationException
     */
    protected function validateSubmission(array $payload): array
    {
        $rawStart = $payload['start_date'] ?? '';
        $rawEnd = $payload['end_date'] ?? '';
        $rawReason = $payload['reason'] ?? '';

        $normalized = [
            'leave_type_id' => $payload['leave_type_id'] ?? null,
            'start_date' => is_string($rawStart) ? trim($rawStart) : $rawStart,
            'end_date' => is_string($rawEnd) ? trim($rawEnd) : $rawEnd,
            'reason' => is_string($rawReason) ? trim($rawReason) : '',
            'attachment' => $payload['attachment'] ?? null,
        ];

        $validator = Validator::make($normalized, [
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
            'attachment' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'extensions:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ]);

        $validator->after(function ($validator) use ($normalized): void {
            $attachment = $normalized['attachment'];

            if (! $attachment instanceof UploadedFile) {
                return;
            }

            if ($this->resolveAttachmentExtension($attachment) === null) {
                $validator->errors()->add('attachment', 'The attachment must be a valid PDF, JPG, JPEG, or PNG file.');
            }
        });

        $data = $validator->validate();

        return [
            'leave_type_id' => (int) $data['leave_type_id'],
            'start_date' => (string) $data['start_date'],
            'end_date' => (string) $data['end_date'],
            'reason' => (string) $data['reason'],
            'attachment' => $data['attachment'] instanceof UploadedFile ? $data['attachment'] : null,
        ];
    }

    /**
     * Resolve the active work schedule used for working-day calculation.
     *
     * @throws ValidationException
     */
    protected function activeWorkSchedule(): WorkSchedule
    {
        $schedule = WorkSchedule::query()
            ->where('is_active', true)
            ->first();

        if (! $schedule instanceof WorkSchedule) {
            throw ValidationException::withMessages([
                'schedule' => 'No active work schedule is configured.',
            ]);
        }

        return $schedule;
    }

    /**
     * Lock a pending leave request and verify the user is authorized to decide it.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    protected function lockPendingForApproval(LeaveRequest $request, User $approver): LeaveRequest
    {
        /** @var LeaveRequest $locked */
        $locked = LeaveRequest::query()
            ->whereKey($request->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($locked->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => 'Only pending leave requests can be decided.',
            ]);
        }

        if (Gate::forUser($approver)->denies('approve', $locked)) {
            throw new AuthorizationException('You are not authorized to decide this leave request.');
        }

        return $locked;
    }

    /**
     * Return normalized Y-m-d holiday date strings within an inclusive range.
     *
     * @return list<string>
     */
    public function holidayDatesBetween(CarbonInterface $start, CarbonInterface $end): array
    {
        return array_values(
            Holiday::query()
                ->whereDate('date', '>=', $start->toDateString())
                ->whereDate('date', '<=', $end->toDateString())
                ->get(['date'])
                ->map(fn (Holiday $holiday): string => Carbon::parse($holiday->date)->format('Y-m-d'))
                ->all()
        );
    }

    /**
     * Calculate working leave days split by year for an existing leave request.
     *
     * @return array<int, int>
     *
     * @throws ValidationException
     */
    protected function calculateDaysByYear(LeaveRequest $request): array
    {
        $schedule = $this->activeWorkSchedule();
        $start = CarbonImmutable::parse(Carbon::parse($request->start_date)->format('Y-m-d'));
        $end = CarbonImmutable::parse(Carbon::parse($request->end_date)->format('Y-m-d'));
        $holidays = $this->holidayDatesBetween($start, $end);

        return LeaveDayCalculator::splitByYear($start, $end, $schedule, $holidays);
    }

    /**
     * Reject submission when the employee already has an overlapping pending or approved request.
     *
     * @throws ValidationException
     */
    protected function guardNoOverlap(int $employeeId, string $startDate, string $endDate): void
    {
        $hasOverlap = LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->lockForUpdate()
            ->exists();

        if ($hasOverlap) {
            throw ValidationException::withMessages([
                'start_date' => 'You already have a pending or approved leave request overlapping these dates.',
            ]);
        }
    }

    /**
     * Calculate pending leave days reserved per target year using the working-day calculator.
     *
     * @param  list<int>  $targetYears
     * @return array<int, int>
     */
    public function pendingDaysByYear(
        int $employeeId,
        int $leaveTypeId,
        WorkSchedule $schedule,
        array $targetYears,
        bool $lockForUpdate = false,
    ): array {
        if ($targetYears === []) {
            return [];
        }

        $minYear = min($targetYears);
        $maxYear = max($targetYears);

        $query = LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('status', 'pending')
            ->whereDate('start_date', '<=', $maxYear.'-12-31')
            ->whereDate('end_date', '>=', $minYear.'-01-01');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $pendingRequests = $query->get(['id', 'start_date', 'end_date']);

        if ($pendingRequests->isEmpty()) {
            return [];
        }

        $earliest = $pendingRequests
            ->map(fn (LeaveRequest $item): string => Carbon::parse($item->start_date)->format('Y-m-d'))
            ->min();
        $latest = $pendingRequests
            ->map(fn (LeaveRequest $item): string => Carbon::parse($item->end_date)->format('Y-m-d'))
            ->max();

        $holidays = is_string($earliest) && is_string($latest)
            ? $this->holidayDatesBetween(CarbonImmutable::parse($earliest), CarbonImmutable::parse($latest))
            : [];

        $targetLookup = array_fill_keys($targetYears, true);
        $pending = [];

        foreach ($pendingRequests as $pendingRequest) {
            $split = LeaveDayCalculator::splitByYear(
                CarbonImmutable::parse(Carbon::parse($pendingRequest->start_date)->format('Y-m-d')),
                CarbonImmutable::parse(Carbon::parse($pendingRequest->end_date)->format('Y-m-d')),
                $schedule,
                $holidays,
            );

            foreach ($split as $year => $days) {
                if (isset($targetLookup[$year])) {
                    $pending[$year] = ($pending[$year] ?? 0) + $days;
                }
            }
        }

        return $pending;
    }

    /**
     * Lock leave balances in ascending year order and fail if any required year row is missing.
     *
     * @param  list<int>  $years
     * @return array<int, LeaveBalance>
     *
     * @throws ValidationException
     */
    protected function lockBalancesForYears(int $employeeId, int $leaveTypeId, array $years): array
    {
        sort($years);

        $locked = $this->lockBalancesByYear($employeeId, $leaveTypeId, $years);
        $balances = [];

        foreach ($years as $year) {
            $balance = $locked->get($year);

            if (! $balance instanceof LeaveBalance) {
                throw ValidationException::withMessages([
                    'leave_type_id' => "No leave balance is configured for year {$year}.",
                ]);
            }

            $balances[$year] = $balance;
        }

        ksort($balances);

        return $balances;
    }

    /**
     * Lock leave balance rows in ascending year order to prevent cross-year deadlocks.
     *
     * @param  list<int>  $years
     * @return Collection<int, LeaveBalance>
     */
    protected function lockBalancesByYear(int $employeeId, int $leaveTypeId, array $years): Collection
    {
        sort($years);

        /** @var Collection<int, LeaveBalance> $balances */
        $balances = LeaveBalance::query()
            ->where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->whereIn('year', $years)
            ->orderBy('year')
            ->lockForUpdate()
            ->get()
            ->keyBy('year');

        return $balances;
    }

    /**
     * Resolve a MIME-derived attachment extension when it belongs to the allowlist.
     */
    protected function resolveAttachmentExtension(UploadedFile $attachment): ?string
    {
        $extension = strtolower($attachment->extension() ?: '');

        return in_array($extension, self::ALLOWED_ATTACHMENT_EXTENSIONS, true)
            ? $extension
            : null;
    }

    /**
     * Persist an uploaded leave attachment on the default private disk using a UUID filename.
     *
     * @throws ValidationException
     */
    protected function storeAttachment(Employee $employee, ?UploadedFile $attachment): ?string
    {
        if (! $attachment instanceof UploadedFile) {
            return null;
        }

        $extension = $this->resolveAttachmentExtension($attachment);

        if ($extension === null) {
            throw ValidationException::withMessages([
                'attachment' => 'The attachment must be a valid PDF, JPG, JPEG, or PNG file.',
            ]);
        }

        $disk = (string) config('filesystems.default', 'local');
        $filename = Str::uuid()->toString().'.'.$extension;
        $path = $attachment->storeAs('leave-attachments/'.$employee->id, $filename, $disk);

        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages([
                'attachment' => 'Unable to store the attachment. Please try again.',
            ]);
        }

        return $path;
    }

    /**
     * Resolve the application storage timezone so persisted timestamps round-trip accurately.
     */
    protected function storageTimezone(): string
    {
        $timezone = config('app.timezone', 'UTC');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'UTC';
    }

    /**
     * Remove a newly stored attachment on failure without masking the primary exception.
     */
    protected function deleteQuietly(?string $path): void
    {
        if ($path === null) {
            return;
        }

        try {
            $disk = (string) config('filesystems.default', 'local');
            Storage::disk($disk)->delete($path);
        } catch (Throwable) {
            // Preserve the original failure.
        }
    }
}
