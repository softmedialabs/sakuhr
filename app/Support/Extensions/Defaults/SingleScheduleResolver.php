<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\AttendanceScheduleResolverContract;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class SingleScheduleResolver implements AttendanceScheduleResolverContract
{
    public function evaluateClockIn(Model $employee, CarbonInterface $at): string
    {
        return 'present';
    }
}
