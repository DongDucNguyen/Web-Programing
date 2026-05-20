<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'employee_code' => strtoupper(fake()->unique()->bothify('EMP###')),
            'full_name' => fake()->name(),
            'phone' => fake()->optional()->phoneNumber(),
            'date_of_birth' => fake()->optional()->date(),
            'gender' => fake()->randomElement(User::genders()),
            'department' => fake()->optional()->randomElement(['Operations', 'HR', 'Finance', 'IT']),
            'position' => fake()->optional()->jobTitle(),
            'employment_type' => fake()->randomElement(User::employmentTypes()),
            'base_salary' => fake()->numberBetween(0, 50000000),
            'hourly_rate' => fake()->numberBetween(0, 500000),
            'start_date' => fake()->optional()->date(),
            'role' => User::ROLE_EMPLOYEE,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
