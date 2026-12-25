<?php

namespace Database\Factories;

use App\Models\WorkSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkSchedule>
 */
class WorkScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Regular Office Hours',
            'work_days' => [1, 2, 3, 4, 5],
            'clock_in_time' => '09:00:00',
            'clock_out_time' => '17:00:00',
            'late_tolerance_minutes' => 15,
            'is_active' => true,
        ];
    }
}
