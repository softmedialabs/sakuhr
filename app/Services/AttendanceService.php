<?php

namespace App\Services;

use App\Contracts\AttendanceScheduleResolverContract;
use App\Events\AttendanceRecorded;
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Support\GeoDistance;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AttendanceService
{
    /**
     * @var list<string>
     */
    private const ALLOWED_PHOTO_EXTENSIONS = ['jpg', 'jpeg', 'png'];

    public function __construct(
        protected AttendanceScheduleResolverContract $scheduleResolver,
    ) {}

    /**
     * Record a daily clock-in for the employee with optional GPS/selfie verification.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ValidationException
     */
    public function clockIn(Employee $employee, array $payload): Attendance
    {
        $settings = CompanySetting::query()->first();
        $timezone = $this->resolveTimezone($settings);
        $timestamp = $this->resolveTimestamp($payload['at'] ?? null, $timezone);
        $dateString = $timestamp->toDateString();

        $existing = Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('date', $dateString)
            ->first();

        if ($existing instanceof Attendance) {
            throw ValidationException::withMessages([
                'attendance' => 'You have already recorded attendance for today.',
            ]);
        }

        $validated = $this->validatePayload($payload);
        $evaluation = $this->evaluateLocationAndPhoto(
            $validated['lat'],
            $validated['lng'],
            $validated['photo'],
            $settings
        );

        $photoPath = $this->storePhoto($employee, $validated['photo']);
        $status = $this->scheduleResolver->evaluateClockIn($employee, $timestamp);
        $notes = $this->combineNotes(null, $validated['notes'], $evaluation['reasons']);
        $storageTimestamp = $timestamp->setTimezone($this->storageTimezone());

        try {
            $attendance = Attendance::query()->create([
                'employee_id' => $employee->id,
                'date' => $dateString,
                'clock_in_at' => $storageTimestamp,
                'clock_in_lat' => $validated['lat'],
                'clock_in_lng' => $validated['lng'],
                'clock_in_photo_path' => $photoPath,
                'status' => $status,
                'is_flagged_location' => $evaluation['is_flagged'],
                'notes' => $notes,
            ]);
        } catch (UniqueConstraintViolationException) {
            $this->deleteQuietly($photoPath);

            throw ValidationException::withMessages([
                'attendance' => 'You have already clocked in today.',
            ]);
        } catch (Throwable $exception) {
            $this->deleteQuietly($photoPath);

            throw $exception;
        }

        AttendanceRecorded::dispatch($attendance, 'clock_in');

        return $attendance;
    }

    /**
     * Record a daily clock-out for the employee's existing clock-in entry.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ValidationException
     */
    public function clockOut(Employee $employee, array $payload): Attendance
    {
        $settings = CompanySetting::query()->first();
        $timezone = $this->resolveTimezone($settings);
        $timestamp = $this->resolveTimestamp($payload['at'] ?? null, $timezone);
        $dateString = $timestamp->toDateString();

        $attendance = Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('date', $dateString)
            ->first();

        if (! $attendance instanceof Attendance || $attendance->clock_in_at === null) {
            throw ValidationException::withMessages([
                'attendance' => 'You must clock in before clocking out.',
            ]);
        }

        if ($attendance->clock_out_at !== null) {
            throw ValidationException::withMessages([
                'attendance' => 'You have already clocked out today.',
            ]);
        }

        $validated = $this->validatePayload($payload);
        $evaluation = $this->evaluateLocationAndPhoto(
            $validated['lat'],
            $validated['lng'],
            $validated['photo'],
            $settings
        );

        $photoPath = $this->storePhoto($employee, $validated['photo']);
        $storageTimestamp = $timestamp->setTimezone($this->storageTimezone());

        try {
            $attendance = DB::transaction(function () use (
                $employee,
                $dateString,
                $storageTimestamp,
                $validated,
                $photoPath,
                $evaluation,
            ): Attendance {
                $record = Attendance::query()
                    ->where('employee_id', $employee->id)
                    ->whereDate('date', $dateString)
                    ->lockForUpdate()
                    ->first();

                if (! $record instanceof Attendance || $record->clock_in_at === null) {
                    throw ValidationException::withMessages([
                        'attendance' => 'You must clock in before clocking out.',
                    ]);
                }

                if ($record->clock_out_at !== null) {
                    throw ValidationException::withMessages([
                        'attendance' => 'You have already clocked out today.',
                    ]);
                }

                $notes = $this->combineNotes($record->notes, $validated['notes'], $evaluation['reasons']);

                $record->update([
                    'clock_out_at' => $storageTimestamp,
                    'clock_out_lat' => $validated['lat'],
                    'clock_out_lng' => $validated['lng'],
                    'clock_out_photo_path' => $photoPath,
                    'is_flagged_location' => (bool) $record->is_flagged_location || $evaluation['is_flagged'],
                    'notes' => $notes,
                ]);

                return $record;
            });
        } catch (Throwable $exception) {
            $this->deleteQuietly($photoPath);

            throw $exception;
        }

        AttendanceRecorded::dispatch($attendance, 'clock_out');

        return $attendance;
    }

    /**
     * Resolve the configured company timezone with a safe Jakarta fallback.
     */
    protected function resolveTimezone(?CompanySetting $settings): string
    {
        $timezone = $settings?->timezone;

        return is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Jakarta';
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
     * Convert an optional timestamp payload value into the company timezone.
     */
    protected function resolveTimestamp(mixed $at, string $timezone): CarbonImmutable
    {
        if ($at instanceof CarbonInterface) {
            return CarbonImmutable::instance($at)->setTimezone($timezone);
        }

        return CarbonImmutable::now($timezone);
    }

    /**
     * Validate GPS coordinates, optional selfie upload, and notes.
     *
     * @param  array<string, mixed>  $payload
     * @return array{lat: ?float, lng: ?float, photo: ?UploadedFile, notes: ?string}
     *
     * @throws ValidationException
     */
    protected function validatePayload(array $payload): array
    {
        $rawLat = $payload['lat'] ?? null;
        $rawLng = $payload['lng'] ?? null;
        $rawNotes = $payload['notes'] ?? null;

        $normalized = [
            'lat' => $rawLat === '' ? null : $rawLat,
            'lng' => $rawLng === '' ? null : $rawLng,
            'photo' => $payload['photo'] ?? null,
            'notes' => is_string($rawNotes) && trim($rawNotes) !== '' ? trim($rawNotes) : null,
        ];

        $validator = Validator::make($normalized, [
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validator->after(function ($validator) use ($normalized): void {
            $hasLat = $normalized['lat'] !== null;
            $hasLng = $normalized['lng'] !== null;

            if ($hasLat !== $hasLng) {
                $validator->errors()->add('location', 'Both latitude and longitude are required when GPS coordinates are provided.');
            }

            $photo = $normalized['photo'];

            if ($photo instanceof UploadedFile) {
                $extension = strtolower($photo->extension() ?: '');

                if (! in_array($extension, self::ALLOWED_PHOTO_EXTENSIONS, true)) {
                    $validator->errors()->add('photo', 'The selfie photo must be a valid JPG, JPEG, or PNG image.');
                }
            }
        });

        $data = $validator->validate();

        return [
            'lat' => isset($data['lat']) ? (float) $data['lat'] : null,
            'lng' => isset($data['lng']) ? (float) $data['lng'] : null,
            'photo' => $data['photo'] instanceof UploadedFile ? $data['photo'] : null,
            'notes' => isset($data['notes']) ? (string) $data['notes'] : null,
        ];
    }

    /**
     * Evaluate GPS coordinates and selfie presence against company location policy.
     *
     * @return array{is_flagged: bool, reasons: list<string>}
     *
     * @throws ValidationException
     */
    protected function evaluateLocationAndPhoto(
        ?float $lat,
        ?float $lng,
        ?UploadedFile $photo,
        ?CompanySetting $settings,
    ): array {
        $policy = $settings?->attendance_location_policy === 'strict' ? 'strict' : 'flag';
        $reasons = [];
        $errors = [];

        if ($lat === null || $lng === null) {
            $reasons[] = 'Missing GPS coordinates';
            $errors['location'][] = 'GPS coordinates are required under strict location policy.';
        }

        if (! $photo instanceof UploadedFile) {
            $reasons[] = 'Missing selfie photo';
            $errors['photo'][] = 'A selfie photo is required under strict location policy.';
        }

        if (
            $lat !== null
            && $lng !== null
            && $settings !== null
            && $settings->office_lat !== null
            && $settings->office_lng !== null
            && $settings->office_radius_meters !== null
        ) {
            $distance = GeoDistance::meters(
                $lat,
                $lng,
                (float) $settings->office_lat,
                (float) $settings->office_lng
            );

            if ($distance > $settings->office_radius_meters) {
                $roundedDistance = (int) round($distance);
                $radius = (int) $settings->office_radius_meters;
                $reasons[] = "Outside office radius ({$roundedDistance}m > {$radius}m)";
                $errors['location'][] = "Location is outside the allowed office radius ({$roundedDistance}m > {$radius}m).";
            }
        }

        if ($reasons !== [] && $policy === 'strict') {
            throw ValidationException::withMessages($errors);
        }

        return [
            'is_flagged' => $reasons !== [],
            'reasons' => $reasons,
        ];
    }

    /**
     * Persist an uploaded selfie on the default private disk using a UUID filename.
     *
     * @throws ValidationException
     */
    protected function storePhoto(Employee $employee, ?UploadedFile $photo): ?string
    {
        if (! $photo instanceof UploadedFile) {
            return null;
        }

        $extension = strtolower($photo->extension() ?: '');

        if (! in_array($extension, self::ALLOWED_PHOTO_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'photo' => 'The selfie photo must be a valid JPG, JPEG, or PNG image.',
            ]);
        }

        $disk = (string) config('filesystems.default', 'local');
        $filename = Str::uuid()->toString().'.'.$extension;
        $path = $photo->storeAs('attendance-photos/'.$employee->id, $filename, $disk);

        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages([
                'photo' => 'Unable to store the selfie photo. Please try again.',
            ]);
        }

        return $path;
    }

    /**
     * Combine existing, user-supplied, and flag notes into a single concise string.
     *
     * @param  list<string>  $reasons
     */
    protected function combineNotes(?string $existingNotes, ?string $userNotes, array $reasons): ?string
    {
        $parts = array_filter([
            $existingNotes !== null && trim($existingNotes) !== '' ? trim($existingNotes) : null,
            $userNotes !== null && trim($userNotes) !== '' ? trim($userNotes) : null,
            $reasons !== [] ? implode('; ', $reasons) : null,
        ]);

        if ($parts === []) {
            return null;
        }

        return implode(' | ', $parts);
    }

    /**
     * Remove a newly stored photo on failure without masking the primary exception.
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
