<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cache driver is configured to use the filesystem (CACHE_STORE=file).
 * Database cache tables are intentionally not created.
 * If you need database cache in the future, change CACHE_STORE=database
 * and restore the cache/cache_locks table definitions here.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Intentionally empty — cache is stored on the filesystem.
    }

    public function down(): void
    {
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
    }
};
