<?php

namespace App\Livewire\Payroll;

use App\Contracts\VisibilityScopeContract;
use App\Models\CompanySetting;
use App\Models\Payslip;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('My Payslips')]
class MyPayslips extends Component
{
    use WithPagination;

    public function mount(): void
    {
        abort_unless(Auth::check(), 403);
    }

    public function render(VisibilityScopeContract $visibility): View
    {
        /** @var User $user */
        $user = Auth::user();
        $timezone = CompanySetting::query()->value('timezone') ?: (string) config('app.timezone', 'UTC');

        /** @var Builder<Model> $query */
        $query = Payslip::query()
            ->select('payslips.*')
            ->join('payroll_periods', 'payroll_periods.id', '=', 'payslips.payroll_period_id')
            ->with('payrollPeriod:id,year,month,start_date,end_date,status')
            ->where('payroll_periods.status', 'finalized');

        $scoped = $visibility->apply($query, $user, 'payslips');

        // Self-service view strictly shows the authenticated user's own finalized payslips.
        if ($user->isAdmin()) {
            $scoped->where('payslips.employee_id', $user->employee_id ?? -1);
        }

        $payslips = $scoped
            ->orderByDesc('payroll_periods.year')
            ->orderByDesc('payroll_periods.month')
            ->paginate(12);

        return view('livewire.payroll.my-payslips', [
            'payslips' => $payslips,
            'timezone' => (string) $timezone,
            'isAdmin' => $user->isAdmin(),
            'hasEmployeeProfile' => $user->employee_id !== null,
        ]);
    }
}
