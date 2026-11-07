<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HealthController extends Controller
{
    /**
     * Memeriksa kondisi kesehatan sistem (database & cache).
     * Mengembalikan respons HTTP 200 jika sehat, atau 503 jika ada layanan yang bermasalah.
     */
    public function __invoke(): JsonResponse
    {
        $status = [
            'status' => 'healthy',
            'timestamp' => now()->toIso8601String(),
            'services' => [
                'database' => 'ok',
                'cache' => 'ok',
            ],
        ];

        $httpCode = 200;

        // 1. Pemeriksaan Basis Data (MySQL)
        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');
        } catch (\Throwable $e) {
            $status['status'] = 'unhealthy';
            $status['services']['database'] = 'failed: ' . $e->getMessage();
            $httpCode = 503;

            Log::error('Koneksi basis data MySQL terputus atau gagal dihubungi', [
                'alasan' => 'Layanan database tidak merespons query health check',
                'pelaku' => 'healthcheck_probe',
                'aksi' => 'database_connectivity_check',
                'host' => config('database.connections.mysql.host'),
                'port' => config('database.connections.mysql.port'),
                'database' => config('database.connections.mysql.database'),
                'error_code' => $e->getCode(),
                'error_message' => $e->getMessage(),
            ]);
        }

        // 2. Pemeriksaan Cache
        try {
            $probeKey = 'health_probe_' . microtime(true);
            Cache::put($probeKey, 'ok', 10);
            if (Cache::get($probeKey) !== 'ok') {
                throw new \Exception('Integritas nilai cache tidak sesuai');
            }
            Cache::forget($probeKey);
        } catch (\Throwable $e) {
            $status['status'] = 'unhealthy';
            $status['services']['cache'] = 'failed: ' . $e->getMessage();
            $httpCode = 503;

            Log::error('Layanan cache bermasalah atau gagal dihubungi', [
                'alasan' => 'Driver cache gagal melakukan operasi baca/tulis',
                'pelaku' => 'healthcheck_probe',
                'aksi' => 'cache_connectivity_check',
                'driver' => config('cache.default'),
                'error_message' => $e->getMessage(),
            ]);
        }

        return response()->json($status, $httpCode);
    }
}
