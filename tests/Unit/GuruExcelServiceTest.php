<?php

namespace Tests\Unit;

use App\Services\GuruExcelService;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Tests\TestCase;
use ZipArchive;

class GuruExcelServiceTest extends TestCase
{
    public function test_sanitize_and_strip_spreadsheet_formula_injection(): void
    {
        $service = new GuruExcelService();

        $this->assertSame("'=CMD|'/C calc'!A0", $service->sanitizeSpreadsheetCell("=CMD|'/C calc'!A0"));
        $this->assertSame("'+SUM(A1:A2)", $service->sanitizeSpreadsheetCell('+SUM(A1:A2)'));
        $this->assertSame("'-10+2", $service->sanitizeSpreadsheetCell('-10+2'));
        $this->assertSame("'@HYPERLINK", $service->sanitizeSpreadsheetCell('@HYPERLINK'));
        $this->assertSame('Ustadzah Aminah', $service->sanitizeSpreadsheetCell('Ustadzah Aminah'));

        $this->assertSame('=SUM(A1:A2)', $service->stripFormulaPrefix("'=SUM(A1:A2)"));
        $this->assertSame('Normal Text', $service->stripFormulaPrefix('  Normal Text  '));
    }

    public function test_generate_template_xlsx_contains_official_headers(): void
    {
        $service = new GuruExcelService();
        $binary = $service->generateTemplateXlsx();

        $this->assertNotEmpty($binary);
        $this->assertStringStartsWith('PK', $binary);

        $tmpFile = tempnam(sys_get_temp_dir(), 'guru_tpl_');
        file_put_contents($tmpFile, $binary);

        try {
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($tmpFile) === true);
            $xml = (string) ($zip->getFromName('xl/worksheets/sheet1.xml') ?: '');
            $shared = (string) ($zip->getFromName('xl/sharedStrings.xml') ?: '');
            $combined = $xml . $shared;
            $zip->close();

            $this->assertStringContainsString('Nama Lengkap', $combined);
            $this->assertStringContainsString('Tanggal Mulai Mengajar', $combined);
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_extract_rows_rejects_macro_enabled_xlsx_archive(): void
    {
        $service = new GuruExcelService();
        $tmpFile = tempnam(sys_get_temp_dir(), 'guru_macro_') . '.xlsx';

        $zip = new ZipArchive();
        $zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('xl/vbaProject.bin', 'MALICIOUS_MACRO_BINARY');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet><sheetData/></worksheet>');
        $zip->close();

        try {
            $upload = new UploadedFile(
                $tmpFile,
                'guru_macro.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->expectException(InvalidArgumentException::class);
            $service->extractRowsFromUploadedFile($upload);
        } finally {
            @unlink($tmpFile);
        }
    }
}
