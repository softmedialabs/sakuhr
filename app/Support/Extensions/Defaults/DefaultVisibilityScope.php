<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\VisibilityScopeContract;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

class DefaultVisibilityScope implements VisibilityScopeContract
{
    /**
     * Restrict a query builder according to the authenticated user's role and PII boundaries.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public function apply(Builder $query, User $user, string $resource): Builder
    {
        if (! $user->is_active) {
            return $query->whereKey(-1);
        }

        if (! in_array($resource, ['employees', 'attendances', 'leave_requests', 'payslips'], true)) {
            return $query->whereKey(-1);
        }

        if ($user->isAdmin()) {
            return $query;
        }

        $employeeId = $user->employee_id;

        if ($employeeId === null) {
            return $query->whereKey(-1);
        }

        if ($resource === 'payslips') {
            return $query->where($query->getModel()->qualifyColumn('employee_id'), $employeeId);
        }

        if ($user->isManager()) {
            return $this->applyManagerScope($query, $employeeId, $resource);
        }

        $column = $resource === 'employees' ? 'id' : 'employee_id';

        return $query->where($query->getModel()->qualifyColumn($column), $employeeId);
    }

    /**
     * Scope manager queries to self, direct reports, and members of managed departments.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    protected function applyManagerScope(Builder $query, int $employeeId, string $resource): Builder
    {
        if ($resource === 'employees') {
            return $query->where(function (Builder $builder) use ($employeeId): void {
                $model = $builder->getModel();

                $builder->where($model->qualifyColumn('id'), $employeeId)
                    ->orWhere($model->qualifyColumn('manager_id'), $employeeId)
                    ->orWhereIn($model->qualifyColumn('department_id'), function (QueryBuilder $sub) use ($employeeId): void {
                        $sub->select('id')
                            ->from('departments')
                            ->where('manager_id', $employeeId);
                    });
            });
        }

        return $query->whereIn($query->getModel()->qualifyColumn('employee_id'), function (QueryBuilder $sub) use ($employeeId): void {
            $sub->select('id')
                ->from('employees')
                ->where(function (QueryBuilder $nested) use ($employeeId): void {
                    $nested->where('id', $employeeId)
                        ->orWhere('manager_id', $employeeId)
                        ->orWhereIn('department_id', function (QueryBuilder $deptSub) use ($employeeId): void {
                            $deptSub->select('id')
                                ->from('departments')
                                ->where('manager_id', $employeeId);
                        });
                });
        });
    }
}
