<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Arr;
use RuntimeException;

class ColombiaLocationsService
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.api_colombia.base_url', 'https://api-colombia.com'), '/');
    }

    public function departments(): array
    {
        return Cache::remember('api_colombia.departments', now()->addHours(12), function () {
            return $this->get('/api/v1/Department');
        });
    }

    public function cities(int $departmentId): array
    {
        return Cache::remember("api_colombia.department.{$departmentId}.cities", now()->addHours(12), function () use ($departmentId) {
            return $this->get("/api/v1/Department/{$departmentId}/cities");
        });
    }

    private function get(string $path): array
    {
        try {
            $response = Http::acceptJson()
                ->connectTimeout(5)
                ->timeout(10)
                ->retry(2, 300)
                ->get($this->baseUrl.$path);

            if (! $response->successful()) {
                throw new RuntimeException('El servicio externo respondió con estado '.$response->status().'.');
            }

            $data = $response->json();

            if (! is_array($data)) {
                throw new RuntimeException('La respuesta del servicio externo no tiene el formato esperado.');
            }

            return array_values(Arr::where($data, fn ($item) => is_array($item)));
        } catch (\Throwable $exception) {
            report($exception);
            throw new RuntimeException('No fue posible consultar los datos de ubicación. Intenta nuevamente más tarde.', 0, $exception);
        }
    }
}
