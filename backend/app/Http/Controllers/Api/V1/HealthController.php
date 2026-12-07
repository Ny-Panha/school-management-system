<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('SELECT 1');

            return ApiResponse::success([
                'status' => 'ok',
                'database' => 'connected',
                'driver' => DB::getDriverName(),
                'timestamp' => now()->toIso8601String(),
            ], 'OK');
        } catch (Throwable) {
            return ApiResponse::error(
                'INTERNAL_ERROR',
                'មិនអាចតភ្ជាប់ទៅ Database បានទេ',
                503,
            );
        }
    }
}
