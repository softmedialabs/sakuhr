<?php

namespace App\Http\Resources;

use App\Models\Department;
use App\Models\Employee;
use App\Models\JobPosition;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * @mixin Employee
 */
class EmployeeResource extends JsonResource
{
    /**
     * Transform the employee record while strictly omitting sensitive PII unless authorized.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $canViewSensitive = $user !== null
            && Gate::forUser($user)->allows('viewSensitive', $this->resource);

        return [
            'id' => $this->id,
            'employee_code' => $this->employee_code,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'department_id' => $this->department_id,
            'department' => $this->whenLoaded('department', function (): ?array {
                $department = $this->department;

                if (! $department instanceof Department) {
                    return null;
                }

                return [
                    'id' => $department->id,
                    'name' => $department->name,
                    'code' => $department->code,
                ];
            }),
            'job_position_id' => $this->job_position_id,
            'job_position' => $this->whenLoaded('jobPosition', function (): ?array {
                $position = $this->jobPosition;

                if (! $position instanceof JobPosition) {
                    return null;
                }

                return [
                    'id' => $position->id,
                    'name' => $position->name,
                    'code' => $position->code,
                ];
            }),
            'manager_id' => $this->manager_id,
            'join_date' => $this->formatDate($this->getAttribute('join_date')),
            'employment_status' => $this->employment_status,
            'resigned_at' => $this->formatDate($this->getAttribute('resigned_at')),
            // Use closures so encrypted PII columns are never decrypted when unauthorized.
            'basic_salary' => $this->when($canViewSensitive, function (): ?string {
                $salary = $this->getAttribute('basic_salary');

                return $salary !== null ? (string) $salary : null;
            }),
            'nik' => $this->when($canViewSensitive, fn (): ?string => $this->nik),
            'bank_name' => $this->when($canViewSensitive, fn (): ?string => $this->bank_name),
            'bank_account_number' => $this->when($canViewSensitive, fn (): ?string => $this->bank_account_number),
            'bank_account_holder' => $this->when($canViewSensitive, fn (): ?string => $this->bank_account_holder),
            'created_at' => $this->formatDateTime($this->getAttribute('created_at')),
            'updated_at' => $this->formatDateTime($this->getAttribute('updated_at')),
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
