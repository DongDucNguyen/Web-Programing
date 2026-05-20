<?php

namespace Tests\Feature;

use App\Exceptions\BusinessException;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/api/testing/business-error', function () {
            throw new BusinessException(
                'Cannot publish payroll while tickets are still open.',
                'OPEN_TICKETS_BLOCKING',
            );
        });

        Route::post('/api/testing/validation', function (Request $request) {
            Validator::make($request->all(), [
                'name' => ['required', 'string'],
            ])->validate();

            return ApiResponse::success([
                'name' => $request->string('name')->toString(),
            ]);
        });
    }

    public function test_health_endpoint_returns_standardized_success_payload(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Service is healthy.')
            ->assertJsonPath('data.service', 'backend')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['service', 'timestamp'],
                'meta' => ['timestamp'],
            ]);
    }

    public function test_protected_route_returns_standardized_unauthorized_payload(): void
    {
        $this->getJson('/api/user')
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'UNAUTHENTICATED')
            ->assertJsonPath('message', 'Authentication is required to access this resource.');
    }

    public function test_protected_route_returns_standardized_success_payload_for_authenticated_users(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonPath('message', 'Authenticated user loaded successfully.');
    }

    public function test_business_exception_returns_standardized_payload(): void
    {
        $this->getJson('/api/testing/business-error')
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'OPEN_TICKETS_BLOCKING')
            ->assertJsonPath('message', 'Cannot publish payroll while tickets are still open.');
    }

    public function test_validation_exception_returns_standardized_payload(): void
    {
        $this->postJson('/api/testing/validation', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonStructure([
                'success',
                'message',
                'error_code',
                'errors' => ['name'],
                'meta' => ['timestamp'],
            ]);
    }
}
