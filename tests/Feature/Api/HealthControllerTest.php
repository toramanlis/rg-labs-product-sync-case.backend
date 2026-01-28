<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_healthy_status_when_all_services_are_available(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'healthy',
                    'services' => [
                        'database' => 'healthy',
                        'redis' => 'healthy',
                    ],
                ],
                'message' => 'System is healthy',
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    'status',
                    'timestamp',
                    'services' => [
                        'database',
                        'redis',
                    ],
                ],
                'message',
            ]);

        $this->assertIsString($response->json('data.timestamp'));
    }

    public function test_it_returns_healthy_status_structure(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'status',
                    'timestamp',
                    'services' => [
                        'database',
                        'redis',
                    ],
                ],
                'message',
            ]);

        $services = $response->json('data.services');
        $this->assertArrayHasKey('database', $services);
        $this->assertArrayHasKey('redis', $services);
        $this->assertContains($services['database'], ['healthy', 'unhealthy']);
        $this->assertContains($services['redis'], ['healthy', 'unhealthy']);
    }
}
