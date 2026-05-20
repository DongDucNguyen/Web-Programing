<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with default accounts.
     *
     * Run: php artisan migrate:fresh --seed
     *
     * Default accounts:
     *   Admin    → admin@company.com    / password
     *   Employee → employee@company.com / password
     *
     * Role is stored directly in users.role column (no RBAC pivot tables needed).
     */
    public function run(): void
    {
        // ── Default Admin account ─────────────────────────────────────────
        User::firstOrCreate(
            ['email' => 'admin@company.com'],
            [
                'password'        => Hash::make('password'),
                'employee_code'   => 'EMP-001',
                'full_name'       => 'System Administrator',
                'role'            => User::ROLE_ADMIN,
                'status'          => User::STATUS_ACTIVE,
                'employment_type' => User::EMPLOYMENT_TYPE_FULL_TIME,
                'base_salary'     => 50_000_000,
            ]
        );

        // ── Default Employee account ──────────────────────────────────────
        User::firstOrCreate(
            ['email' => 'employee@company.com'],
            [
                'password'        => Hash::make('password'),
                'employee_code'   => 'EMP-002',
                'full_name'       => 'Default Employee',
                'role'            => User::ROLE_EMPLOYEE,
                'status'          => User::STATUS_ACTIVE,
                'employment_type' => User::EMPLOYMENT_TYPE_FULL_TIME,
                'base_salary'     => 15_000_000,
                'department'      => 'Engineering',
                'position'        => 'Software Developer',
            ]
        );

        $this->command->info('✅ Seeded: admin@company.com / password');
        $this->command->info('✅ Seeded: employee@company.com / password');
    }
}
