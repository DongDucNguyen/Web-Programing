<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuditServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('system_records')) {
            Schema::create('system_records', function (Blueprint $table) {
                $table->id();
                $table->string('record_type', 50);
                $table->unsignedBigInteger('employee_id')->nullable();
                $table->unsignedBigInteger('actor_user_id')->nullable();
                $table->string('related_entity_type', 50)->nullable();
                $table->unsignedBigInteger('related_entity_id')->nullable();
                $table->string('status', 50);
                $table->string('title')->nullable();
                $table->text('description')->nullable();
                $table->string('action', 100)->nullable();
                $table->json('input_snapshot_json')->nullable();
                $table->json('output_json')->nullable();
                $table->json('old_value_json')->nullable();
                $table->json('new_value_json')->nullable();
                $table->string('model_name')->nullable();
                $table->unsignedBigInteger('handled_by')->nullable();
                $table->timestamp('handled_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function test_it_records_audit_entries_in_system_records(): void
    {
        $user = User::factory()->create();

        $record = app(AuditService::class)->record('users.created', [
            'actor' => $user,
            'related_entity_type' => 'users',
            'related_entity_id' => $user->id,
            'title' => 'User created',
            'description' => 'A user record was created for audit coverage.',
            'input' => ['source' => 'test'],
            'output' => ['ok' => true],
            'old_values' => ['status' => 'PENDING'],
            'new_values' => ['status' => 'ACTIVE'],
            'model_name' => User::class,
        ]);

        $this->assertNotNull($record);
        $this->assertDatabaseHas('system_records', [
            'record_type' => 'AUDIT',
            'actor_user_id' => $user->id,
            'related_entity_type' => 'users',
            'related_entity_id' => $user->id,
            'status' => 'RECORDED',
            'action' => 'users.created',
        ]);
        $this->assertSame(['status' => 'ACTIVE'], $record->new_value_json);
    }
}
