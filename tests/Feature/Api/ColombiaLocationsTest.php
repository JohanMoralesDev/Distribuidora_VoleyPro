<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ColombiaLocationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_departments_are_returned_from_the_external_provider(): void
    {
        Cache::forget('api_colombia.departments');
        Http::fake([
            'api-colombia.com/api/v1/Department' => Http::response([
                ['id' => 1, 'name' => 'Amazonas'],
                ['id' => 2, 'name' => 'Antioquia'],
            ], 200),
        ]);

        $this->getJson('/api/v1/locations/departments')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Amazonas')
            ->assertJsonPath('data.1.name', 'Antioquia');
    }

    public function test_provider_failure_returns_service_unavailable(): void
    {
        Cache::forget('api_colombia.departments');
        Http::fake([
            'api-colombia.com/api/v1/Department' => Http::response(['message' => 'Unavailable'], 503),
        ]);

        $this->getJson('/api/v1/locations/departments')
            ->assertStatus(503)
            ->assertJsonStructure(['message']);
    }
}
