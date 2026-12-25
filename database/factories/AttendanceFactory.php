<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $date = fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d');

        return [
            'employee_id' => Employee::factory(),
            'date' => $date,
            'clock_in_at' => $date.' 08:55:00',
            'clock_out_at' => $date.' 17:05:00',
            'clock_in_lat' => null,
            'clock_in_lng' => null,
            'clock_in_photo_path' => null,
            'clock_out_lat' => null,
            'clock_out_lng' => null,
            'clock_out_photo_path' => null,
            'status' => 'present',
            'is_flagged_location' => false,
            'notes' => null,
        ];
    }
}
