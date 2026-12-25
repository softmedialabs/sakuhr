<?php

namespace App\Models;

use App\Support\Extensions\SakuHr;
use Database\Factories\SalaryComponentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @phpstan-consistent-constructor */
class SalaryComponent extends Model
{
    /** @use HasFactory<SalaryComponentFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'code',
        'type',
        'default_amount',
        'is_active',
    ];

    /**
     * Register model lifecycle hooks.
     */
    protected static function booted(): void
    {
        SakuHr::applyModelHooks(new static);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get employee assignments for this salary component.
     *
     * @return HasMany<EmployeeSalaryComponent, $this>
     */
    public function employeeSalaryComponents(): HasMany
    {
        return $this->hasMany(EmployeeSalaryComponent::class);
    }
}
