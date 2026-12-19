<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_readiness_endpoint_reports_database_and_cache_health(): void
    {
        $this->get(route('health.ready'))
            ->assertOk()
            ->assertJson([
                'status' => 'ready',
                'checks' => [
                    'database' => true,
                    'cache' => true,
                ],
            ]);
    }

    public function test_liveness_endpoint_is_available(): void
    {
        $this->get('/up')->assertOk();
    }
}
