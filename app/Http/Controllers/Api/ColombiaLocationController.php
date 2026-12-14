<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ColombiaLocationsService;
use Illuminate\Http\JsonResponse;

class ColombiaLocationController extends Controller
{
    public function departments(ColombiaLocationsService $locations): JsonResponse
    {
        try {
            return response()->json(['data' => $locations->departments()]);
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }
    }

    public function cities(int $department, ColombiaLocationsService $locations): JsonResponse
    {
        try {
            return response()->json(['data' => $locations->cities($department)]);
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }
    }
}
