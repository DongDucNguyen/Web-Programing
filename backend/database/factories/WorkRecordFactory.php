<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WorkRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkRecord>
 */
class WorkRecordFactory extends Factory
{
    protected $model = WorkRecord::class;

    public function definition(): array
    {
        return [
            'record_type' => WorkRecord::TYPE_SHIFT_TEMPLATE,
            'shift_name' => fake()->randomElement(['Morning Shift', 'Afternoon Shift', 'Night Shift']),
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'break_minutes' => 15,
            'record_status' => WorkRecord::STATUS_DRAFT,
            'is_night_shift' => false,
            'source' => 'FACTORY',
            'meta_json' => [],
            'created_by' => User::factory(),
        ];
    }

    public function schedulePeriod(): static
    {
        return $this->state(fn (): array => [
            'record_type' => WorkRecord::TYPE_SCHEDULE_PERIOD,
            'week_start_date' => now()->startOfWeek(),
            'week_end_date' => now()->startOfWeek()->addDays(6),
            'record_status' => WorkRecord::STATUS_DRAFT,
            'shift_name' => null,
            'start_time' => null,
            'end_time' => null,
            'break_minutes' => 0,
            'required_headcount' => null,
            'is_night_shift' => false,
        ]);
    }

    public function shiftTemplate(): static
    {
        return $this->state(fn (): array => [
            'record_type' => WorkRecord::TYPE_SHIFT_TEMPLATE,
            'record_status' => WorkRecord::STATUS_DRAFT,
        ]);
    }

    public function shiftSlot(): static
    {
        return $this->state(fn (): array => [
            'record_type' => WorkRecord::TYPE_SHIFT_SLOT,
            'record_status' => WorkRecord::STATUS_OPEN,
            'work_date' => now()->toDateString(),
            'required_headcount' => 1,
        ]);
    }
}
