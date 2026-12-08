<?php

namespace Tests\Unit;

use App\Models\TahunAjaran;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SemesterRangeHelperTest extends TestCase
{
    public function test_semester_date_range_splits_explicit_start_and_end_dates(): void
    {
        $ta = new TahunAjaran([
            'nama' => '2026/2027',
            'tanggal_mulai' => Carbon::parse('2026-07-01'),
            'tanggal_selesai' => Carbon::parse('2027-06-30'),
        ]);

        $sem1 = $ta->getSemesterDateRange('1');
        $sem2 = $ta->getSemesterDateRange('2');

        $this->assertNotNull($sem1);
        $this->assertNotNull($sem2);
        $this->assertSame('2026-07-01', $sem1['start_date']);
        $this->assertTrue(Carbon::parse($sem1['end_date'])->lt(Carbon::parse($sem2['start_date'])));
        $this->assertSame('2027-06-30', $sem2['end_date']);
    }

    public function test_semester_date_range_derives_from_year_pattern_when_dates_are_null(): void
    {
        $ta = new TahunAjaran([
            'nama' => '2025/2026',
            'tanggal_mulai' => null,
            'tanggal_selesai' => null,
        ]);

        $sem1 = $ta->getSemesterDateRange('ganjil');
        $sem2 = $ta->getSemesterDateRange('genap');

        $this->assertSame('2025-07-01', $sem1['start_date']);
        $this->assertSame('2025-12-31', $sem1['end_date']);
        $this->assertSame('2026-01-01', $sem2['start_date']);
        $this->assertSame('2026-06-30', $sem2['end_date']);
    }
}
