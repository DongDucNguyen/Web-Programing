<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Queue driver is configured to run synchronously (QUEUE_CONNECTION=sync).
 * Database queue tables (jobs, job_batches, failed_jobs) are intentionally
 * not created — all jobs execute inline during the request.
 *
 * To enable async queues in the future:
 *   1. Set QUEUE_CONNECTION=database in .env
 *   2. Restore the table definitions below
 *   3. Run: php artisan queue:work
 */
return new class extends Migration
{
    public function up(): void
    {
        // Intentionally empty — queue runs synchronously, no DB tables needed.
    }

    public function down(): void
    {
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('jobs');
    }
};
