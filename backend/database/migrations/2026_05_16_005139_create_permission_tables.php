<?php

use Illuminate\Database\Migrations\Migration;

/**
 * RBAC tables are intentionally not created.
 *
 * Role-based access control is implemented via the `role` column on the `users`
 * table (values: ADMIN, EMPLOYEE). No external RBAC package is used.
 *
 * The spatie/laravel-permission package has been removed. If fine-grained
 * permissions are needed in the future, re-add the package and restore this
 * migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Intentionally empty — roles stored directly in users.role column.
    }

    public function down(): void
    {
        // Nothing to drop.
    }
};
