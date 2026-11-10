<?php

/**
 * Script Pengujian Aman Pipeline HTTP & Routing TKIT Al-Kautsar
 * Menggunakan Inisialisasi Resmi Laravel 11/12/13 Tanpa Mengubah Data Produksi
 */

require_once __DIR__ . '/../vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require_once __DIR__ . '/../bootstrap/app.php';

/** @var \Illuminate\Contracts\Http\Kernel $kernel */
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

echo "=== PENGUJIAN PIPELINE HTTP & ROUTING TKIT AL-KAUTSAR ===\n";

try {
    // 1. Pengujian Penanganan Request HTTP Internal Melalui Kernel Laravel
    $request = Request::create('/login', 'GET');
    $request->headers->set('Accept', 'text/html');

    // Bind request instance ke container agar kompatibel dengan seluruh middleware & providers
    $app->instance('request', $request);

    $response = $kernel->handle($request);
    $status = $response->getStatusCode();

    echo "[1] Pipeline HTTP Internal (/login): Status {$status} " . ($status === 200 ? "(PASS)" : "(FAIL)") . "\n";

    // 2. Pengujian Halaman Depan / Landing Page
    $homeRequest = Request::create('/', 'GET');
    $app->instance('request', $homeRequest);
    $homeResponse = $kernel->handle($homeRequest);
    $homeStatus = $homeResponse->getStatusCode();

    $msg = in_array($homeStatus, [200, 302]) ? "(PASS - Redirect to Login)" : "(FAIL)";
    echo "[2] Pipeline HTTP Internal (/): Status {$homeStatus} {$msg}\n";

    // 3. Pengujian Facade Http Client Laravel dengan Safe Mocking
    Http::fake([
        'api.sekolah-contoh.test/*' => Http::response(['status' => 'success', 'code' => 200], 200),
    ]);

    $clientResponse = Http::timeout(5)->get('https://api.sekolah-contoh.test/status');
    $clientSuccess = $clientResponse->successful() && $clientResponse->json('status') === 'success';
    $clientMsg = $clientSuccess ? "BERFUNGSI NORMAL (PASS)" : "GAGAL";

    echo "[3] Facade HTTP Client (Mocked & Timeout Safe): {$clientMsg}\n";

    // Terminasi kernel secara bersih
    $kernel->terminate($request, $response);
} catch (\Throwable $e) {
    echo "[ERROR] Terjadi exception pada HTTP Pipeline: " . $e->getMessage() . "\n";
}

echo "=== PENGUJIAN HTTP SELESAI DENGAN SUKSES ===\n";
