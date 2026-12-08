<?php

namespace Tests\Unit;

use App\Services\AttendanceService;
use Carbon\Carbon;
use Tests\TestCase;

class AttendanceServiceTest extends TestCase
{
    public function test_normalize_status_maps_alpha_to_alpa(): void
    {
        $service = new AttendanceService();

        $this->assertSame('alpa', $service->normalizeStatus('alpha'));
        $this->assertSame('alpa', $service->normalizeStatus(' ALPHA '));
        $this->assertSame('hadir', $service->normalizeStatus('Hadir'));
        $this->assertSame('izin', $service->normalizeStatus('IZIN'));
        $this->assertSame('sakit', $service->normalizeStatus('Sakit'));
    }

    public function test_parse_safe_date_falls_back_gracefully_on_malformed_input(): void
    {
        $service = new AttendanceService();
        $today = Carbon::today(config('app.timezone', 'Asia/Jakarta'))->toDateString();

        $this->assertSame('2026-10-15', $service->parseSafeDate('2026-10-15'));
        $this->assertSame($today, $service->parseSafeDate('not-a-valid-date-xyz'));
        $this->assertSame($today, $service->parseSafeDate('   '));
        $this->assertSame($today, $service->parseSafeDate(null));
    }
}
