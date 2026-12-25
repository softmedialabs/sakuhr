<?php

namespace App\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

interface AttendanceScheduleResolverContract
{
    public function evaluateClockIn(Model $employee, CarbonInterface $at): string;
}
