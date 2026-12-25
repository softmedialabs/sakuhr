<?php

namespace App\Models;

use App\Support\Extensions\SakuHr;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** @phpstan-consistent-constructor */
class CompanySetting extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'address',
        'logo_path',
        'timezone',
        'office_lat',
        'office_lng',
        'office_radius_meters',
        'attendance_location_policy',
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
            'office_lat' => 'decimal:7',
            'office_lng' => 'decimal:7',
            'office_radius_meters' => 'integer',
        ];
    }
}
