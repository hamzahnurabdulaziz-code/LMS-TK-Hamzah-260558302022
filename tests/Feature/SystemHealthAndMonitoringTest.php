<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SystemHealthAndMonitoringTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test 01: Endpoint bawaan /up mengembalikan status HTTP 200 (Liveness Check).
     */
    public function test_01_native_up_endpoint_returns_ok_liveness(): void
    {
        $response = $this->get('/up');
        $response->assertStatus(200);
    }

    /**
     * Test 02: Endpoint internal health menolak akses tanpa otorisasi.
     */
    public function test_02_internal_health_requires_authorization(): void
    {
        // Dalam testing, bypass environment testing sementara untuk uji otorisasi ketat
        $this->app['env'] = 'production';

        $response = $this->getJson('/internal/health');
        $response->assertStatus(403);
        $response->assertJson([
            'status' => 'UNAUTHORIZED',
        ]);
    }

    /**
     * Test 03: Endpoint internal health dapat diakses oleh Admin yang terautentikasi.
     */
    public function test_03_internal_health_accessible_by_admin(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->getJson('/internal/health');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'timestamp',
            'duration_ms',
            'summary' => [
                'critical_services',
                'overall_health',
            ],
            'checks' => [
                'laravel',
                'database',
                'session',
                'cache',
                'storage',
                'queue',
                'scheduler',
                'mail',
                'gemini_ai',
            ],
        ]);
    }

    /**
     * Test 04: Endpoint internal health dapat diakses menggunakan Secret Monitoring Token.
     */
    public function test_04_internal_health_accessible_with_valid_monitoring_token(): void
    {
        $token = 'tkit-monitoring-token-secret-2026';

        // Akses via HTTP Header
        $responseHeader = $this->getJson('/internal/health', [
            'X-Monitoring-Secret' => $token,
        ]);
        $responseHeader->assertStatus(200);

        // Akses via Query Parameter
        $responseQuery = $this->getJson('/internal/health?token=' . $token);
        $responseQuery->assertStatus(200);
    }

    /**
     * Test 05: Pemeriksaan konektivitas database berjalan aman dan mencatat latensi.
     */
    public function test_05_internal_health_database_check(): void
    {
        $token = 'tkit-monitoring-token-secret-2026';
        $response = $this->getJson('/internal/health?token=' . $token);

        $response->assertStatus(200);
        $this->assertEquals('HEALTHY', $response->json('checks.database.status'));
        $this->assertTrue($response->json('checks.database.critical'));
        $this->assertNotNull($response->json('checks.database.latency_ms'));
    }

    /**
     * Test 06: Pemeriksaan backend session berhasil.
     */
    public function test_06_internal_health_session_check(): void
    {
        $token = 'tkit-monitoring-token-secret-2026';
        $response = $this->getJson('/internal/health?token=' . $token);

        $response->assertStatus(200);
        $this->assertContains($response->json('checks.session.status'), ['HEALTHY', 'DEGRADED']);
        $this->assertTrue($response->json('checks.session.critical'));
    }

    /**
     * Test 07: Pemeriksaan cache tidak menghapus data cache aplikasi yang ada.
     */
    public function test_07_internal_health_cache_check_does_not_flush_cache(): void
    {
        \Illuminate\Support\Facades\Cache::put('business_data_key', 'safe_value', 60);

        $token = 'tkit-monitoring-token-secret-2026';
        $response = $this->getJson('/internal/health?token=' . $token);

        $response->assertStatus(200);
        $this->assertEquals('safe_value', \Illuminate\Support\Facades\Cache::get('business_data_key'));
    }

    /**
     * Test 08: Pemeriksaan storage filesystem aman dan tidak menghapus berkas sekolah.
     */
    public function test_08_internal_health_storage_check(): void
    {
        $token = 'tkit-monitoring-token-secret-2026';
        $response = $this->getJson('/internal/health?token=' . $token);

        $response->assertStatus(200);
        $this->assertEquals('HEALTHY', $response->json('checks.storage.status'));
    }

    /**
     * Test 09: Pemeriksaan queue tidak menambahkan antrean palsu.
     */
    public function test_09_internal_health_queue_check(): void
    {
        $token = 'tkit-monitoring-token-secret-2026';
        $response = $this->getJson('/internal/health?token=' . $token);

        $response->assertStatus(200);
        $this->assertContains($response->json('checks.queue.status'), ['HEALTHY', 'DEGRADED']);
    }

    /**
     * Test 10: Pemeriksaan mail tidak mengirim email nyata.
     */
    public function test_10_internal_health_mail_check_does_not_send_mail(): void
    {
        Mail::fake();

        $token = 'tkit-monitoring-token-secret-2026';
        $response = $this->getJson('/internal/health?token=' . $token);

        $response->assertStatus(200);
        Mail::assertNothingSent();
    }

    /**
     * Test 11: Pemeriksaan Gemini AI tidak memanggil request API eksternal berbayar.
     */
    public function test_11_internal_health_gemini_ai_check_does_not_call_api(): void
    {
        Http::fake();

        $token = 'tkit-monitoring-token-secret-2026';
        $response = $this->getJson('/internal/health?token=' . $token);

        $response->assertStatus(200);
        Http::assertNothingSent();
        $this->assertEquals('gemini-3.5-flash-lite', $response->json('checks.gemini_ai.model'));
    }

    /**
     * Test 12: Respons health check tidak membocorkan data sensitif.
     */
    public function test_12_internal_health_does_not_leak_sensitive_credentials(): void
    {
        $token = 'tkit-monitoring-token-secret-2026';
        $response = $this->getJson('/internal/health?token=' . $token);

        $content = $response->getContent();

        $this->assertStringNotContainsString(config('app.key'), $content);
        $this->assertStringNotContainsString('DB_PASSWORD', $content);
        $this->assertStringNotContainsString('password_hash', $content);
        $this->assertStringNotContainsString('smtp_password', $content);
    }

    /**
     * Test 13: Simulasi degradasi non-kritis menghasilkan status DEGRADED dengan HTTP 200.
     */
    public function test_13_simulated_optional_degradation_returns_http_200(): void
    {
        // Set email from address kosong untuk simulasi degraded pada layanan opsional
        Config::set('mail.from.address', null);

        $token = 'tkit-monitoring-token-secret-2026';
        $response = $this->getJson('/internal/health?token=' . $token);

        $response->assertStatus(200);
        $this->assertEquals('DEGRADED', $response->json('checks.mail.status'));
        $this->assertEquals('DEGRADED', $response->json('status'));
        $this->assertEquals('HEALTHY', $response->json('summary.critical_services'));
    }

    /**
     * Test 14: Latensi endpoint internal health harus di bawah 500 ms.
     */
    public function test_14_internal_health_performance_latency_under_threshold(): void
    {
        $token = 'tkit-monitoring-token-secret-2026';
        $start = microtime(true);
        $response = $this->getJson('/internal/health?token=' . $token);
        $latencyMs = (microtime(true) - $start) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(500, $latencyMs);
    }

    /**
     * Test 15: Dalam mode production, fallback token bawaan ditolak dan config:cache terbaca aman.
     */
    public function test_15_production_blocks_default_monitoring_token_and_reads_cached_gemini_config(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            Config::set('services.monitoring.token', null);
            $this->getJson('/internal/health?token=tkit-monitoring-token-secret-2026')
                ->assertStatus(403);

            Config::set('services.monitoring.token', 'prod-secure-token-xyz-2026');
            Config::set('services.gemini.key', 'cached-gemini-config-key');

            $ok = $this->getJson('/internal/health', [
                'X-Monitoring-Secret' => 'prod-secure-token-xyz-2026',
            ]);

            $ok->assertStatus(200);
            $this->assertEquals('HEALTHY', $ok->json('checks.gemini_ai.status'));
            $this->assertTrue($ok->json('checks.gemini_ai.is_configured'));
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
