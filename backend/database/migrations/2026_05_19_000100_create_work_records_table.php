<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('work_records')) {
            return;
        }

        Schema::create('work_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('work_records')->restrictOnDelete();
            $table->string('record_type', 50);
            $table->foreignId('employee_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->date('week_start_date')->nullable();
            $table->date('week_end_date')->nullable();
            $table->date('work_date')->nullable();
            $table->string('shift_name', 120)->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedInteger('break_minutes')->default(0);
            $table->unsignedInteger('required_headcount')->nullable();
            $table->unsignedSmallInteger('preference_level')->nullable();
            $table->string('record_status', 50);
            $table->timestamp('check_in_at')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->unsignedInteger('worked_minutes')->nullable();
            $table->unsignedInteger('late_minutes')->nullable();
            $table->unsignedInteger('overtime_minutes')->nullable();
            $table->boolean('is_night_shift')->default(false);
            $table->string('source', 50)->nullable();
            $table->text('note')->nullable();
            $table->json('meta_json')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['record_type', 'work_date']);
            $table->index(['record_type', 'employee_id', 'work_date']);
            $table->index(['parent_id', 'record_type']);
            $table->index(['record_status']);
            $table->unique(['record_type', 'parent_id', 'employee_id'], 'uq_work_records_type_parent_employee');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_records');
    }
};
