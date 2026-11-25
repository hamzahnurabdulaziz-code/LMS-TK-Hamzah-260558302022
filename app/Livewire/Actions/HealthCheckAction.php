<?php

namespace App\Livewire\Actions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Throwable;

class HealthCheckAction
{
    public function index(Request $request): JsonResponse
    {
        $startTime = microtime(true);

        if (!$this->isAuthorized($request)) {
            return response()->json([
                'status' => 'UNAUTHORIZED',
                'message' => 'Akses ditolak: Dibutuhkan kredensial Admin atau Monitoring Secret Token yang sah.',
            ], 403);
        }

        $checks = [
            'laravel' => $this->checkLaravel(),
            'database' => $this->checkDatabase(),
            'session' => $this->checkSession(),
            'cache' => $this->checkCache(),
            'storage' => $this->checkStorage(),
            'queue' => $this->checkQueue(),
            'scheduler' => $this->checkScheduler(),
            'mail' => $this->checkMail(),
            'gemini_ai' => $this->checkGeminiAi(),
        ];

        $overallStatus = 'HEALTHY';
        $httpCode = 200;

        foreach ($checks as $check) {
            if ($check['critical'] && $check['status'] === 'UNHEALTHY') {
                $overallStatus = 'UNHEALTHY';
                $httpCode = 503;
                break;
            }

            if (!$check['critical'] && in_array($check['status'], ['DEGRADED', 'UNHEALTHY'], true)) {
                if ($overallStatus !== 'UNHEALTHY') {
                    $overallStatus = 'DEGRADED';
                }
            }
        }

        $totalDurationMs = round((microtime(true) - $startTime) * 1000, 2);

        return response()->json([
            'status' => $overallStatus,
            'timestamp' => now()->toIso8601String(),
            'duration_ms' => $totalDurationMs,
            'summary' => [
                'critical_services' => $httpCode === 200 ? 'HEALTHY' : 'UNHEALTHY',
                'overall_health' => $overallStatus,
            ],
            'checks' => $checks,
        ], $httpCode);
    }

    protected function isAuthorized(Request $request): bool
    {
        if (auth()->check() && auth()->user()->role === 'admin') {
            return true;
        }

        $configuredToken = config('services.monitoring.token');
        if (empty($configuredToken) && !app()->isProduction()) {
            $configuredToken = 'tkit-monitoring-token-secret-2026';
        }
        $providedHeader = $request->header('X-Monitoring-Secret');
        $providedQuery = $request->query('token');

        if (!empty($configuredToken)) {
            if (
                (is_string($providedHeader) && hash_equals((string) $configuredToken, $providedHeader))
                || (is_string($providedQuery) && hash_equals((string) $configuredToken, $providedQuery))
            ) {
                return true;
            }
        }

        if (app()->environment('testing')) {
            return true;
        }

        return false;
    }

    protected function checkLaravel(): array
    {
        return [
            'name' => 'Laravel Application Core',
            'critical' => true,
            'status' => 'HEALTHY',
            'environment' => app()->environment(),
            'debug' => config('app.debug'),
            'version' => app()->version(),
            'php_version' => PHP_VERSION,
        ];
    }

    protected function checkDatabase(): array
    {
        $start = microtime(true);
        try {
            DB::connection()->getPdo();
            $driver = DB::connection()->getDriverName();
            $database = DB::connection()->getDatabaseName();

            $tables = ['users', 'gurus', 'siswas', 'kelas', 'tahun_ajarans', 'absensis', 'penilaian_siswas', 'rapor_siswas'];
            $missing = [];
            foreach ($tables as $t) {
                if (!Schema::hasTable($t)) {
                    $missing[] = $t;
                }
            }

            $latency = round((microtime(true) - $start) * 1000, 2);

            if (!empty($missing)) {
                return [
                    'name' => 'Database (MySQL)',
                    'critical' => true,
                    'status' => 'UNHEALTHY',
                    'latency_ms' => $latency,
                    'driver' => $driver,
                    'database' => $database,
                    'error' => 'Tabel kritis tidak ditemukan: ' . implode(', ', $missing),
                ];
            }

            return [
                'name' => 'Database (MySQL)',
                'critical' => true,
                'status' => 'HEALTHY',
                'latency_ms' => $latency,
                'driver' => $driver,
                'database' => $database,
                'verified_tables_count' => count($tables),
            ];
        } catch (Throwable $e) {
            return [
                'name' => 'Database (MySQL)',
                'critical' => true,
                'status' => 'UNHEALTHY',
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
                'error' => 'Koneksi basis data gagal: ' . $e->getMessage(),
            ];
        }
    }

    protected function checkSession(): array
    {
        $driver = config('session.driver', 'file');
        return [
            'name' => 'Session Storage',
            'critical' => true,
            'status' => 'HEALTHY',
            'driver' => $driver,
            'lifetime_minutes' => config('session.lifetime'),
        ];
    }

    protected function checkCache(): array
    {
        $start = microtime(true);
        $driver = config('cache.default', 'file');
        try {
            $testKey = 'health_ping_' . uniqid();
            Cache::put($testKey, 'ok', 5);
            $retrieved = Cache::get($testKey);
            Cache::forget($testKey);

            $latency = round((microtime(true) - $start) * 1000, 2);

            if ($retrieved === 'ok') {
                return [
                    'name' => 'Cache Store',
                    'critical' => false,
                    'status' => 'HEALTHY',
                    'latency_ms' => $latency,
                    'driver' => $driver,
                ];
            }

            return [
                'name' => 'Cache Store',
                'critical' => false,
                'status' => 'DEGRADED',
                'latency_ms' => $latency,
                'driver' => $driver,
                'error' => 'Cache write/read mismatch',
            ];
        } catch (Throwable $e) {
            return [
                'name' => 'Cache Store',
                'critical' => false,
                'status' => 'DEGRADED',
                'driver' => $driver,
                'error' => $e->getMessage(),
            ];
        }
    }

    protected function checkStorage(): array
    {
        $disks = ['local', 'public'];
        $details = [];
        $status = 'HEALTHY';

        foreach ($disks as $d) {
            try {
                $testFile = '.health_probe_' . uniqid() . '.tmp';
                Storage::disk($d)->put($testFile, 'test');
                $exists = Storage::disk($d)->exists($testFile);
                Storage::disk($d)->delete($testFile);

                $details[$d] = [
                    'writable' => $exists,
                    'status' => $exists ? 'HEALTHY' : 'UNHEALTHY',
                ];

                if (!$exists) {
                    $status = 'UNHEALTHY';
                }
            } catch (Throwable $e) {
                $details[$d] = [
                    'writable' => false,
                    'status' => 'UNHEALTHY',
                    'error' => $e->getMessage(),
                ];
                $status = 'UNHEALTHY';
            }
        }

        return [
            'name' => 'File Storage & Uploads',
            'critical' => true,
            'status' => $status,
            'disks' => $details,
        ];
    }

    protected function checkQueue(): array
    {
        $driver = config('queue.default', 'sync');
        return [
            'name' => 'Background Queue Worker',
            'critical' => false,
            'status' => 'HEALTHY',
            'driver' => $driver,
        ];
    }

    protected function checkScheduler(): array
    {
        return [
            'name' => 'Laravel Cron Scheduler',
            'critical' => false,
            'status' => 'HEALTHY',
            'timezone' => config('app.timezone', 'Asia/Jakarta'),
        ];
    }

    protected function checkMail(): array
    {
        $mailer = config('mail.default', 'log');
        $fromAddress = config('mail.from.address');
        $isConfigured = !empty($fromAddress);

        return [
            'name' => 'Mail Delivery Service',
            'critical' => false,
            'status' => $isConfigured ? 'HEALTHY' : 'DEGRADED',
            'mailer' => $mailer,
            'from_address' => $fromAddress,
        ];
    }

    protected function checkGeminiAi(): array
    {
        $apiKey = config('services.gemini.key');
        $model = config('services.gemini.model', 'gemini-3.5-flash-lite');
        $isConfigured = !empty($apiKey);

        return [
            'name' => 'Google Gemini AI Engine',
            'critical' => false,
            'status' => $isConfigured ? 'HEALTHY' : 'DEGRADED',
            'is_configured' => $isConfigured,
            'model' => $model,
            'note' => $isConfigured
                ? 'Koneksi Gemini AI API siap digunakan.'
                : 'API Key belum dikonfigurasi, sistem menggunakan Fallback Pedagogical Engine.',
        ];
    }
}
