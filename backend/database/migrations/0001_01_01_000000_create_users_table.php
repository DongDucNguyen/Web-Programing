<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role', 50)->default('EMPLOYEE');         // ADMIN | EMPLOYEE
            $table->string('status', 50)->default('ACTIVE');         // ACTIVE | INACTIVE | LOCKED
            $table->string('employee_code', 50)->unique();
            $table->string('full_name', 150);
            $table->string('phone', 25)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();                // MALE | FEMALE | OTHER
            $table->string('department', 100)->nullable();
            $table->string('position', 100)->nullable();
            $table->string('employment_type', 50)->default('FULL_TIME'); // FULL_TIME | PART_TIME | CONTRACT
            $table->decimal('base_salary', 14, 2)->default(0);
            $table->decimal('hourly_rate', 14, 2)->default(0);
            $table->date('start_date')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        // Note: password_reset_tokens and sessions tables are intentionally omitted.
        // - Authentication uses Laravel Sanctum API tokens (personal_access_tokens).
        // - Sessions use the filesystem driver (SESSION_DRIVER=file).
        // - Password reset functionality is not implemented in this application.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
