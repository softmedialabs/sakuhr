<?php

use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\LeaveRequestController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(['auth:sanctum', EnsureUserIsActive::class, 'throttle:api'])
    ->group(function (): void {
        Route::get('/me', [MeController::class, 'show'])->name('api.v1.me');
        Route::get('/employees', [EmployeeController::class, 'index'])->name('api.v1.employees.index');
        Route::get('/attendances', [AttendanceController::class, 'index'])->name('api.v1.attendances.index');
        Route::get('/leave-requests', [LeaveRequestController::class, 'index'])->name('api.v1.leave-requests.index');
    });
