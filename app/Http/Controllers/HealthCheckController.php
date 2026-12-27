<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class HealthCheckController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'storage' => $this->checkStorage(),
        ];

        $isHealthy = ! in_array('fail', $checks, true);

        return response()->json([
            'status' => $isHealthy ? 'ok' : 'degraded',
            'checks' => $checks,
            'timestamp' => now(Order::TIMEZONE)->toIso8601String(),
        ], $isHealthy ? 200 : 503)->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    private function checkDatabase(): string
    {
        try {
            DB::select('SELECT 1');

            return 'ok';
        } catch (Throwable) {
            return 'fail';
        }
    }

    private function checkCache(): string
    {
        $key = 'health:check:'.Str::random(8);

        try {
            Cache::put($key, 'ok', 10);
            $value = Cache::get($key);
            Cache::forget($key);

            return $value === 'ok' ? 'ok' : 'fail';
        } catch (Throwable) {
            return 'fail';
        }
    }

    private function checkStorage(): string
    {
        $appDir = storage_path('app');
        $logsDir = storage_path('logs');

        return is_dir($appDir) && is_writable($appDir) && is_dir($logsDir) && is_writable($logsDir)
            ? 'ok'
            : 'fail';
    }
}
