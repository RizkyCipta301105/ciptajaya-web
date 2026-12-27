<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_health_endpoint_returns_ok_json_when_all_dependencies_are_healthy(): void
    {
        $response = $this->getJson(route('health'));

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'checks' => ['database', 'cache', 'storage'],
                'timestamp',
            ])
            ->assertJson([
                'status' => 'ok',
                'checks' => [
                    'database' => 'ok',
                    'cache' => 'ok',
                    'storage' => 'ok',
                ],
            ]);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_health_endpoint_returns_503_when_database_check_fails(): void
    {
        DB::partialMock()
            ->shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andThrow(new RuntimeException('db down'));

        $response = $this->getJson(route('health'));

        $response->assertStatus(503)
            ->assertJson([
                'status' => 'degraded',
                'checks' => [
                    'database' => 'fail',
                    'cache' => 'ok',
                    'storage' => 'ok',
                ],
            ]);

        $this->assertStringNotContainsString('db down', $response->getContent());
    }

    public function test_health_endpoint_returns_503_when_cache_check_fails(): void
    {
        Cache::shouldReceive('put')
            ->once()
            ->andThrow(new RuntimeException('redis down'));

        $response = $this->getJson(route('health'));

        $response->assertStatus(503)
            ->assertJson([
                'status' => 'degraded',
                'checks' => [
                    'database' => 'ok',
                    'cache' => 'fail',
                    'storage' => 'ok',
                ],
            ]);

        $this->assertStringNotContainsString('redis down', $response->getContent());
    }
}
