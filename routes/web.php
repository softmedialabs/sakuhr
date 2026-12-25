<?php

use App\Http\Controllers\AttendanceExportController;
use App\Http\Controllers\AttendancePhotoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeeDocumentController;
use App\Livewire\Attendance\AttendanceIndex;
use App\Livewire\Attendance\ClockInOut;
use App\Livewire\Dashboard;
use App\Livewire\Employees\EmployeeDetail;
use App\Livewire\Employees\EmployeeForm;
use App\Livewire\Employees\EmployeeIndex;
use App\Livewire\Organization\DepartmentManager;
use App\Livewire\Organization\JobPositionManager;
use App\Livewire\Settings\CompanySettingsForm;
use App\Livewire\Settings\HolidayManager;
use App\Livewire\Settings\WorkScheduleManager;
use App\Support\Extensions\SakuHr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store']);
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::view('/about', 'pages.about')->name('about');

    Route::get('/settings/company', SakuHr::resolveLivewire('settings.company', CompanySettingsForm::class))
        ->name('settings.company');
    Route::get('/settings/schedules', SakuHr::resolveLivewire('settings.schedules', WorkScheduleManager::class))
        ->name('settings.schedules');
    Route::get('/settings/holidays', SakuHr::resolveLivewire('settings.holidays', HolidayManager::class))
        ->name('settings.holidays');

    Route::get('/organization/departments', SakuHr::resolveLivewire('organization.departments', DepartmentManager::class))
        ->name('organization.departments');
    Route::get('/organization/positions', SakuHr::resolveLivewire('organization.positions', JobPositionManager::class))
        ->name('organization.positions');

    Route::get('/employees', SakuHr::resolveLivewire('employees.index', EmployeeIndex::class))
        ->name('employees.index');
    Route::get('/employees/create', SakuHr::resolveLivewire('employees.create', EmployeeForm::class))
        ->name('employees.create');
    Route::get('/employees/{employee}/edit', SakuHr::resolveLivewire('employees.edit', EmployeeForm::class))
        ->name('employees.edit');
    Route::get('/employees/{employee}', SakuHr::resolveLivewire('employees.show', EmployeeDetail::class))
        ->name('employees.show');
    Route::get('/employees/{employee}/documents/{document}/download', [EmployeeDocumentController::class, 'download'])
        ->name('employees.documents.download');

    Route::get('/attendance/clock', SakuHr::resolveLivewire('attendance.clock', ClockInOut::class))
        ->name('attendance.clock');
    Route::get('/attendance', SakuHr::resolveLivewire('attendance.index', AttendanceIndex::class))
        ->name('attendance.index');
    Route::get('/attendance/export', [AttendanceExportController::class, 'download'])
        ->name('attendance.export');
    Route::get('/attendances/{attendance}/photo/{type}', [AttendancePhotoController::class, 'show'])
        ->whereIn('type', ['in', 'out'])
        ->name('attendance.photo');
});
