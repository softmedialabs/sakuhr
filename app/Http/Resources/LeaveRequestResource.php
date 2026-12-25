<?php

namespace App\Http\Resources;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LeaveRequest
 */
class LeaveRequestResource extends JsonResource
{
    /**
     * Transform the leave request record without exposing private disk paths.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hasAttachment = is_string($this->attachment_path) && $this->attachment_path !== '';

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
            'leave_type_id' => $this->leave_type_id,
            'leave_type' => $this->whenLoaded('leaveType', function (): ?array {
                $leaveType = $this->leaveType;

                if (! $leaveType instanceof LeaveType) {
                    return null;
                }

                return [
                    'id' => $leaveType->id,
                    'name' => $leaveType->name,
                    'code' => $leaveType->code,
                    'is_paid' => (bool) $leaveType->is_paid,
                ];
            }),
            'start_date' => $this->formatDate($this->getAttribute('start_date')),
            'end_date' => $this->formatDate($this->getAttribute('end_date')),
            'total_days' => (int) $this->total_days,
            'reason' => $this->reason,
            'has_attachment' => $hasAttachment,
            'attachment_url' => $hasAttachment
                ? route('leave.attachment', ['leaveRequest' => $this->id])
                : null,
            'status' => $this->status,
            'approver_id' => $this->approver_id,
            'decided_at' => $this->formatDateTime($this->getAttribute('decided_at')),
            'rejection_reason' => $this->rejection_reason,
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
