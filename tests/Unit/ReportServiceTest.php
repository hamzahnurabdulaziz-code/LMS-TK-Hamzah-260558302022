<?php

namespace Tests\Unit;

use App\Models\RaporSiswa;
use App\Services\AssessmentService;
use App\Services\AttendanceService;
use App\Services\ReportService;
use Tests\TestCase;

class ReportServiceTest extends TestCase
{
    public function test_semester_normalization_and_variants_handle_all_legacy_labels(): void
    {
        $this->assertSame('1', RaporSiswa::normalizeSemester('1'));
        $this->assertSame('1', RaporSiswa::normalizeSemester('Ganjil'));
        $this->assertSame('2', RaporSiswa::normalizeSemester('2'));
        $this->assertSame('2', RaporSiswa::normalizeSemester('Semester 2'));
        $this->assertSame('2', RaporSiswa::normalizeSemester('genap'));

        $this->assertContains('1', RaporSiswa::semesterVariants('ganjil'));
        $this->assertContains('Ganjil', RaporSiswa::semesterVariants('1'));
        $this->assertContains('2', RaporSiswa::semesterVariants('Genap'));
        $this->assertContains('Semester 2', RaporSiswa::semesterVariants('2'));
    }

    public function test_report_service_resolves_and_constructs_with_attendance_dependency(): void
    {
        $service = app(ReportService::class);
        $assessment = app(AssessmentService::class);

        $this->assertInstanceOf(ReportService::class, $service);
        $this->assertInstanceOf(AssessmentService::class, $assessment);
        $this->assertSame('draft', RaporSiswa::STATUS_DRAFT);
        $this->assertSame('sudah_dibagikan', RaporSiswa::STATUS_PUBLISHED);
        $this->assertContains('published', RaporSiswa::PUBLISHED_STATUSES);
    }
}
