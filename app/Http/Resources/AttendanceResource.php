<?php

namespace App\Http\Resources;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Attendance
 */
class AttendanceResource extends JsonResource
{
    /**
     * Transform the attendance record without exposing private disk paths.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hasClockInPhoto = is_string($this->clock_in_photo_path) && $this->clock_in_photo_path !== '';
        $hasClockOutPhoto = is_string($this->clock_out_photo_path) && $this->clock_out_photo_path !== '';

        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'employee' => $this->whenLoaded('employee', function (): ?array {
                $employee = $this->employee;

                if (! $employee instanceof Employee) {
                    return null;
                }

                return [
                    'id' => $employee->id,
                    'employee_code' => $employee->employee_code,
                    'full_name' => $employee->full_name,
                ];
            }),
            'date' => $this->formatDate($this->getAttribute('date')),
            'clock_in_at' => $this->formatDateTime($this->getAttribute('clock_in_at')),
            'clock_out_at' => $this->formatDateTime($this->getAttribute('clock_out_at')),
            'clock_in_lat' => $this->clock_in_lat !== null ? (string) $this->clock_in_lat : null,
            'clock_in_lng' => $this->clock_in_lng !== null ? (string) $this->clock_in_lng : null,
            'clock_out_lat' => $this->clock_out_lat !== null ? (string) $this->clock_out_lat : null,
            'clock_out_lng' => $this->clock_out_lng !== null ? (string) $this->clock_out_lng : null,
            'has_clock_in_photo' => $hasClockInPhoto,
            'clock_in_photo_url' => $hasClockInPhoto
                ? route('attendance.photo', ['attendance' => $this->id, 'type' => 'in'])
                : null,
            'has_clock_out_photo' => $hasClockOutPhoto,
            'clock_out_photo_url' => $hasClockOutPhoto
                ? route('attendance.photo', ['attendance' => $this->id, 'type' => 'out'])
                : null,
            'status' => $this->status,
            'is_flagged_location' => (bool) $this->is_flagged_location,
            'notes' => $this->notes,
        ];
    }

    /**
     * Format a date attribute as Y-m-d when present.
     */
    protected function formatDate(mixed $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Format a timestamp attribute as ISO 8601 when present.
     */
    protected function formatDateTime(mixed $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toIso8601String();
        }

        return is_string($value) && $value !== '' ? $value : null;
    }
}
