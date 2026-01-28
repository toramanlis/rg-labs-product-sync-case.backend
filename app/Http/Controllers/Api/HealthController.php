<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    use ApiResponse;

    /**
     * System health check.
     */
    public function index(): JsonResponse
    {
        $services = [];

        try {
            DB::connection()->getPdo();
            $services['database'] = 'healthy';
        } catch (Exception $e) {
            $services['database'] = 'unhealthy';
        }

        try {
            Redis::connection()->ping();
            $services['redis'] = 'healthy';
        } catch (Exception $e) {
            $services['redis'] = 'unhealthy';
        }

        $isHealthy = ! in_array('unhealthy', $services, true);

        if ($isHealthy) {
            return $this->successResponse(
                [
                    'status' => 'healthy',
                    'timestamp' => Carbon::now()->toIso8601String(),
                    'services' => $services,
                ],
                'System is healthy'
            );
        }

        return $this->errorResponse(
            'SERVICE_UNAVAILABLE',
            'One or more services are unavailable',
            503
        );
    }
}
