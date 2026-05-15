<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_health_endpoint_returns_expected_response(): void
    {
        $response = $this->get('/api/health');

        $response->assertOk();
        $response->assertSeeText('conectado e funcionando');
    }
}
