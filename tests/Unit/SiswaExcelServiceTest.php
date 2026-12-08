<?php

namespace Tests\Unit;

use App\Services\GuruExcelService;
use App\Services\SiswaExcelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiswaExcelServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_template_xlsx_returns_valid_zip_workbook(): void
    {
        $service = new SiswaExcelService(new GuruExcelService());
        $binary = $service->generateTemplateXlsx();

        $this->assertNotEmpty($binary);
        $this->assertStringStartsWith('PK', $binary);
    }

    public function test_validate_parsed_rows_rejects_missing_required_headers(): void
    {
        $service = new SiswaExcelService(new GuruExcelService());
        $result = $service->parseRawRows([
            ['Kolom A', 'Kolom B'],
            ['123', 'Test'],
        ]);

        $this->assertFalse($result['header_valid']);
        $this->assertNotEmpty($result['error']);
    }

    public function test_validate_parsed_rows_flags_invalid_nik_nisn_and_duplicate_nis(): void
    {
        $service = new SiswaExcelService(new GuruExcelService());
        $result = $service->parseRawRows([
            ['NIS', 'NISN', 'Nama Lengkap', 'Jenis Kelamin', 'NIK', 'Email Wali'],
            ['20269001', '12345', 'Ananda Satu', 'L', '999', 'bukan-email'],
            ['20269001', '0123456789', 'Ananda Duplikat', 'P', '3216011505210009', 'wali.valid@example.com'],
        ]);

        $this->assertTrue($result['header_valid']);
        $this->assertCount(0, $result['valid_rows']);
        $this->assertCount(2, $result['invalid_rows']);
    }
}
