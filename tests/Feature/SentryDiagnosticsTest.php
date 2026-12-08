<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Діагностичний маршрут Sentry захищений автентифікацією й вимкнений поза local.
 */
class SentryDiagnosticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_trigger_sentry_test_exception(): void
    {
        $this->getJson('/api/v1/debug/sentry')->assertStatus(401);
    }

    public function test_route_is_disabled_outside_local_environment(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/debug/sentry')->assertStatus(404);
    }
}
