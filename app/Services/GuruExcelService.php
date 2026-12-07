<?php

namespace App\Services;

use App\Models\Guru;
use App\Models\User;
use Carbon\Carbon;
use DOMDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use XMLWriter;
use ZipArchive;

class GuruExcelService
{
    public const MAX_FILE_BYTES = 5242880; // 5 MB
    public const MAX_ZIP_ENTRIES = 100;
    public const MAX_UNCOMPRESSED_BYTES = 15728640; // 15 MB

    public const TEMPLATE_HEADERS = [
        'Nama Lengkap',
        'NIP',
        'Jenis Kelamin',
        'Email',
        'Nomor HP',
        'Jabatan',
        'Tanggal Mulai Mengajar',
    ];

    public function sanitizeSpreadsheetCell(mixed $value): string
    {
        $text = (string) ($value ?? '');
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text) ?? '';
        $trimmed = ltrim($text);

        if ($trimmed !== '' && preg_match('/^[=+\-@\t\r]/', $trimmed)) {
            return "'" . $text;
        }

        return $text;
    }

    public function stripFormulaPrefix(mixed $value): string
    {
        $text = trim((string) ($value ?? ''));
        if (str_starts_with($text, "'") && strlen($text) > 1 && preg_match('/^[=+\-@]/', substr($text, 1))) {
            $text = substr($text, 1);
        }
        return trim($text);
    }

    public function generateTemplateXlsx(): string
    {
        $sampleRows = [
            [
                'Ustadzah Amina Zahra, S.Pd',
                '199305142022012008',
                'P',
                'amina.zahra@tkit-alkautsar.sch.id',
                '081234567899',
                'Guru Kelas',
                date('Y') . '-07-13',
            ],
            [
                'Ustadz Salman Hakim, S.Pd.I',
                '',
                'L',
                'salman.hakim@tkit-alkautsar.sch.id',
                '081299887766',
                'Guru Tahfidz',
                date('Y') . '-07-13',
            ],
        ];

        return $this->buildXlsxBinary(self::TEMPLATE_HEADERS, $sampleRows, 'Template Import Guru');
    }

    public function exportGurusXlsx(Collection $gurus): string
    {
        $headers = [
            'No',
            'Nama Lengkap & Gelar',
            'NIP',
            'Jenis Kelamin',
            'Email',
            'Nomor HP',
            'Jabatan',
            'Wali Kelas Aktif',
            'Tanggal Mulai Mengajar',
            'Status',
        ];

        $rows = [];
        $no = 1;
        foreach ($gurus as $guru) {
            $activeClasses = method_exists($guru, 'getActiveKelasAmpuan')
                ? $guru->getActiveKelasAmpuan()->pluck('nama_kelas')->join(', ')
                : '';

            $statusLabel = match ($guru->status ?? 'aktif') {
                'arsip' => 'Diarsipkan',
                'tidak_aktif' => 'Tidak Aktif',
                default => $guru->isActive() ? 'Aktif' : 'Tidak Aktif',
            };

            $rows[] = [
                (string) $no++,
                $this->sanitizeSpreadsheetCell($guru->nama_lengkap),
                $this->sanitizeSpreadsheetCell($guru->nip ?? '-'),
                $guru->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
                $this->sanitizeSpreadsheetCell($guru->email ?? '-'),
                $this->sanitizeSpreadsheetCell($guru->no_telepon ?? $guru->no_hp ?? '-'),
                $this->sanitizeSpreadsheetCell($guru->jabatan ?? 'Guru Kelas'),
                $this->sanitizeSpreadsheetCell($activeClasses ?: '-'),
                $guru->tanggal_mulai_mengajar ? $guru->tanggal_mulai_mengajar->format('Y-m-d') : '-',
                $statusLabel,
            ];
        }

        return $this->buildXlsxBinary($headers, $rows, 'Data Guru TKIT Al-Kautsar');
    }

    public function buildXlsxBinary(array $headers, array $rows, string $sheetTitle = 'Sheet1'): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'tkit_xlsx_');
        if ($tmpFile === false) {
            throw new \RuntimeException('Gagal membuat berkas sementara Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new \RuntimeException('Gagal menginisialisasi arsip XLSX.');
        }

        $cleanTitle = preg_replace('/[\\\\\/\?\*\[\]:]/', '', mb_substr($sheetTitle, 0, 31)) ?: 'Sheet1';

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml($cleanTitle));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildSheetXml($headers, $rows));
        $zip->close();

        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }

    public function parseAndValidateUpload(UploadedFile $file): array
    {
        $rawRows = $this->extractRowsFromUploadedFile($file);

        return $this->validateParsedRows($rawRows);
    }

    public function extractRowsFromUploadedFile(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['xlsx', 'csv'], true)) {
            throw new InvalidArgumentException(
                'Format file tidak diizinkan. Hanya file .xlsx atau .csv yang didukung (file macro .xlsm/.xlsb ditolak).'
            );
        }

        if ($file->getSize() > self::MAX_FILE_BYTES) {
            throw new InvalidArgumentException('Ukuran file import maksimal 5 MB.');
        }

        $realPath = $file->getRealPath();
        if (!$realPath || !is_file($realPath)) {
            throw new InvalidArgumentException('File upload tidak dapat dibaca.');
        }

        return $ext === 'xlsx'
            ? $this->readXlsxRowsSafely($realPath)
            : $this->readCsvRowsSafely($realPath);
    }

    public function parseDateValue(string $val): ?string
    {
        return $this->parseSpreadsheetDate($val);
    }

    public function parseRawRows(array $rawRows): array
    {
        return $this->validateParsedRows($rawRows);
    }

    public function commitImport(
        array $validatedRows,
        bool $sendInvitations,
        GuruManagementService $managementService,
        ?User $actor = null
    ): array {
        if (empty($validatedRows)) {
            throw new InvalidArgumentException('Tidak ada baris data valid untuk diimport.');
        }

        $createdCount = 0;
        $invitedPending = [];

        DB::transaction(function () use ($validatedRows, $sendInvitations, $managementService, $actor, &$createdCount, &$invitedPending) {
            foreach ($validatedRows as $row) {
                $result = $managementService->createGuruInTransaction([
                    'nama_lengkap' => $row['nama_lengkap'],
                    'nip' => $row['nip'],
                    'jenis_kelamin' => $row['jenis_kelamin'],
                    'email' => $row['email'],
                    'no_telepon' => $row['no_hp'],
                    'jabatan' => $row['jabatan'],
                    'tanggal_mulai_mengajar' => $row['tanggal_mulai_mengajar'],
                    'status' => 'aktif',
                ], null, $sendInvitations, $actor);

                $createdCount++;
                if ($result['invitation'] && $result['plain_token'] && $result['user']) {
                    $invitedPending[] = $result;
                }
            }
        });

        $emailsSent = 0;
        $emailFailures = 0;
        if ($sendInvitations && !empty($invitedPending)) {
            $invitationService = app(GuruInvitationService::class);
            foreach ($invitedPending as $item) {
                $res = $invitationService->dispatchInvitationEmail(
                    $item['guru'],
                    $item['user'],
                    $item['invitation'],
                    $item['plain_token']
                );
                if ($res['sent']) {
                    $emailsSent++;
                } else {
                    $emailFailures++;
                }
            }
        }

        return [
            'created' => $createdCount,
            'emails_sent' => $emailsSent,
            'email_failures' => $emailFailures,
        ];
    }

    private function validateParsedRows(array $rawRows): array
    {
        if (count($rawRows) < 2) {
            return [
                'header_valid' => false,
                'error' => 'File tidak berisi header dan baris data guru.',
                'valid_rows' => [],
                'invalid_rows' => [],
                'all_rows' => [],
            ];
        }

        $headerRow = array_map(fn ($h) => Str::lower(trim((string) $h)), $rawRows[0]);
        $colMap = $this->resolveHeaderColumns($headerRow);

        if ($colMap['nama_lengkap'] === null || $colMap['jenis_kelamin'] === null) {
            return [
                'header_valid' => false,
                'error' => 'Struktur kolom tidak sesuai template. Kolom wajib minimal: Nama Lengkap dan Jenis Kelamin.',
                'valid_rows' => [],
                'invalid_rows' => [],
                'all_rows' => [],
            ];
        }

        $existingNips = Guru::whereNotNull('nip')->pluck('nip')->map(fn ($v) => trim((string) $v))->flip()->all();
        $existingGuruEmails = Guru::whereNotNull('email')->pluck('email')->map(fn ($v) => strtolower(trim((string) $v)))->flip()->all();
        $existingUserEmails = User::pluck('email')->map(fn ($v) => strtolower(trim((string) $v)))->flip()->all();

        $seenNips = [];
        $seenEmails = [];
        $validRows = [];
        $invalidRows = [];
        $allRows = [];

        for ($i = 1; $i < count($rawRows); $i++) {
            $line = $rawRows[$i];
            $joined = trim(implode('', array_map(fn ($v) => trim((string) $v), $line)));
            if ($joined === '') {
                continue;
            }

            $rowNumber = $i + 1;
            $errors = [];

            $nama = $this->stripFormulaPrefix($line[$colMap['nama_lengkap']] ?? '');
            $nip = $colMap['nip'] !== null ? $this->stripFormulaPrefix($line[$colMap['nip']] ?? '') : '';
            $jkRaw = $colMap['jenis_kelamin'] !== null ? trim((string) ($line[$colMap['jenis_kelamin']] ?? '')) : '';
            $emailRaw = $colMap['email'] !== null ? $this->stripFormulaPrefix($line[$colMap['email']] ?? '') : '';
            $noHp = $colMap['no_hp'] !== null ? $this->stripFormulaPrefix($line[$colMap['no_hp']] ?? '') : '';
            $jabatan = $colMap['jabatan'] !== null ? $this->stripFormulaPrefix($line[$colMap['jabatan']] ?? '') : '';
            $tglRaw = $colMap['tanggal_mulai_mengajar'] !== null ? trim((string) ($line[$colMap['tanggal_mulai_mengajar']] ?? '')) : '';

            if ($nama === '' || mb_strlen($nama) > 150) {
                $errors[] = 'Nama Lengkap wajib diisi (maks 150 karakter).';
            }
            if (preg_match('/^[=+\-@]/', ltrim($nama))) {
                $errors[] = 'Karakter awal nama tidak boleh berupa formula.';
            }

            $jk = $this->normalizeGender($jkRaw);
            if ($jk === null) {
                $errors[] = 'Jenis Kelamin harus L atau P (Laki-laki / Perempuan).';
            }

            $nipNormalized = $nip !== '' ? $nip : null;
            if ($nipNormalized !== null) {
                if (mb_strlen($nipNormalized) > 30) {
                    $errors[] = 'NIP maksimal 30 karakter.';
                } elseif (isset($existingNips[$nipNormalized])) {
                    $errors[] = "NIP {$nipNormalized} sudah terdaftar di database sekolah.";
                } elseif (isset($seenNips[$nipNormalized])) {
                    $errors[] = "NIP {$nipNormalized} duplikat di dalam file (baris {$seenNips[$nipNormalized]}).";
                }
                $seenNips[$nipNormalized] = $rowNumber;
            }

            $emailNormalized = $emailRaw !== '' ? strtolower($emailRaw) : null;
            if ($emailNormalized !== null) {
                if (!filter_var($emailNormalized, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Format email '{$emailNormalized}' tidak valid.";
                } elseif (isset($existingGuruEmails[$emailNormalized]) || isset($existingUserEmails[$emailNormalized])) {
                    $errors[] = "Email {$emailNormalized} sudah terdaftar di database sekolah.";
                } elseif (isset($seenEmails[$emailNormalized])) {
                    $errors[] = "Email {$emailNormalized} duplikat di dalam file (baris {$seenEmails[$emailNormalized]}).";
                }
                $seenEmails[$emailNormalized] = $rowNumber;
            }

            if ($noHp !== '' && mb_strlen($noHp) > 25) {
                $errors[] = 'Nomor HP maksimal 25 karakter.';
            }

            $parsedDate = null;
            if ($tglRaw !== '') {
                $parsedDate = $this->parseSpreadsheetDate($tglRaw);
                if ($parsedDate === null) {
                    $errors[] = "Format Tanggal Mulai Mengajar '{$tglRaw}' tidak valid (gunakan YYYY-MM-DD).";
                }
            }

            $entry = [
                'row_number' => $rowNumber,
                'nama_lengkap' => $nama,
                'nip' => $nipNormalized,
                'jenis_kelamin' => $jk ?? 'P',
                'email' => $emailNormalized,
                'no_hp' => $noHp !== '' ? $noHp : null,
                'jabatan' => $jabatan !== '' ? $jabatan : 'Guru Kelas',
                'tanggal_mulai_mengajar' => $parsedDate,
                'is_valid' => empty($errors),
                'errors' => $errors,
            ];

            $allRows[] = $entry;
            if ($entry['is_valid']) {
                $validRows[] = $entry;
            } else {
                $invalidRows[] = $entry;
            }
        }

        return [
            'header_valid' => true,
            'error' => null,
            'valid_rows' => $validRows,
            'invalid_rows' => $invalidRows,
            'all_rows' => $allRows,
        ];
    }

    private function resolveHeaderColumns(array $headerRow): array
    {
        $map = [
            'nama_lengkap' => null,
            'nip' => null,
            'jenis_kelamin' => null,
            'email' => null,
            'no_hp' => null,
            'jabatan' => null,
            'tanggal_mulai_mengajar' => null,
        ];

        foreach ($headerRow as $idx => $h) {
            if (str_contains($h, 'nama')) {
                $map['nama_lengkap'] ??= $idx;
            } elseif ($h === 'nip' || str_contains($h, 'induk')) {
                $map['nip'] ??= $idx;
            } elseif (str_contains($h, 'kelamin') || $h === 'l/p' || $h === 'jk') {
                $map['jenis_kelamin'] ??= $idx;
            } elseif (str_contains($h, 'email') || str_contains($h, 'surel')) {
                $map['email'] ??= $idx;
            } elseif (str_contains($h, 'hp') || str_contains($h, 'telepon') || str_contains($h, 'wa')) {
                $map['no_hp'] ??= $idx;
            } elseif (str_contains($h, 'jabatan') || str_contains($h, 'tugas')) {
                $map['jabatan'] ??= $idx;
            } elseif (str_contains($h, 'mulai') || str_contains($h, 'tanggal')) {
                $map['tanggal_mulai_mengajar'] ??= $idx;
            }
        }

        return $map;
    }

    private function normalizeGender(string $val): ?string
    {
        $upper = Str::upper(trim($val));
        if (in_array($upper, ['L', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA', 'USTADZ'], true)) {
            return 'L';
        }
        if (in_array($upper, ['P', 'PEREMPUAN', 'WANITA', 'USTADZAH'], true)) {
            return 'P';
        }
        return null;
    }

    private function parseSpreadsheetDate(string $val): ?string
    {
        if (is_numeric($val)) {
            $serial = (int) $val;
            if ($serial > 18000 && $serial < 80000) {
                return Carbon::create(1899, 12, 30)->addDays($serial)->toDateString();
            }
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $val);
                if ($dt && $dt->format($fmt) === $val) {
                    return $dt->toDateString();
                }
            } catch (\Throwable) {
                // try next format
            }
        }

        return null;
    }

    private function readCsvRowsSafely(string $path): array
    {
        $rows = [];
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException('Gagal membaca file CSV.');
        }

        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        while (($data = fgetcsv($handle, 4096, ',')) !== false) {
            $rows[] = $data;
            if (count($rows) > 2000) {
                fclose($handle);
                throw new InvalidArgumentException('Jumlah baris melebihi batas maksimal sekali proses (2.000 baris).');
            }
        }
        fclose($handle);

        return $rows;
    }

    private function readXlsxRowsSafely(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('File XLSX tidak valid atau rusak.');
        }

        if ($zip->numFiles > self::MAX_ZIP_ENTRIES) {
            $zip->close();
            throw new InvalidArgumentException('File XLSX mengandung terlalu banyak entri internal (ditolak demi keamanan).');
        }

        $totalSize = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = (string) ($stat['name'] ?? '');
            if (str_contains(strtolower($name), 'vbaproject.bin') || str_contains(strtolower($name), 'macros')) {
                $zip->close();
                throw new InvalidArgumentException('File mengandung macro VBA dan ditolak demi keamanan sistem.');
            }
            $totalSize += (int) ($stat['size'] ?? 0);
            if ($totalSize > self::MAX_UNCOMPRESSED_BYTES) {
                $zip->close();
                throw new InvalidArgumentException('Ukuran dekompresi file XLSX terlalu besar (potensi ZIP bomb ditolak).');
            }
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sharedStrings = $this->parseSharedStringsXml($sharedXml);
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                    $sheetXml = $zip->getFromIndex($i);
                    break;
                }
            }
        }

        $zip->close();

        if ($sheetXml === false) {
            throw new InvalidArgumentException('Worksheet tidak ditemukan pada file XLSX.');
        }

        return $this->parseWorksheetXml($sheetXml, $sharedStrings);
    }

    private function parseSharedStringsXml(string $xml): array
    {
        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$loaded) {
            return [];
        }

        $strings = [];
        foreach ($dom->getElementsByTagName('si') as $si) {
            $buf = '';
            foreach ($si->getElementsByTagName('t') as $t) {
                $buf .= $t->textContent;
            }
            $strings[] = $buf;
        }

        return $strings;
    }

    private function parseWorksheetXml(string $xml, array $sharedStrings): array
    {
        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$loaded) {
            throw new InvalidArgumentException('Isi XML worksheet tidak valid.');
        }

        $rows = [];
        foreach ($dom->getElementsByTagName('row') as $rowEl) {
            $rowData = [];
            $maxCol = -1;
            foreach ($rowEl->childNodes as $cellEl) {
                if ($cellEl->nodeName !== 'c' && !str_ends_with($cellEl->nodeName, ':c')) {
                    continue;
                }
                $ref = $cellEl->attributes?->getNamedItem('r')?->nodeValue ?? '';
                $colIdx = $ref !== '' ? $this->columnRefToIndex($ref) : ($maxCol + 1);
                $maxCol = max($maxCol, $colIdx);

                $type = $cellEl->attributes?->getNamedItem('t')?->nodeValue ?? '';
                $val = '';
                foreach ($cellEl->childNodes as $child) {
                    if ($child->nodeName === 'is' || str_ends_with($child->nodeName, ':is')) {
                        $val = $child->textContent;
                    } elseif ($child->nodeName === 'v' || str_ends_with($child->nodeName, ':v')) {
                        $val = $child->textContent;
                    }
                }

                if ($type === 's' && is_numeric($val)) {
                    $val = $sharedStrings[(int) $val] ?? '';
                }

                $rowData[$colIdx] = $val;
            }

            if ($maxCol >= 0) {
                $normalized = [];
                for ($c = 0; $c <= $maxCol; $c++) {
                    $normalized[] = $rowData[$c] ?? '';
                }
                $rows[] = $normalized;
            }
        }

        return $rows;
    }

    private function columnRefToIndex(string $cellRef): int
    {
        $letters = preg_replace('/[^A-Z]/i', '', strtoupper($cellRef)) ?? 'A';
        $idx = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $idx = ($idx * 26) + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $idx - 1);
    }

    private function buildContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml(string $sheetTitle): string
    {
        $escapedTitle = htmlspecialchars($sheetTitle, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $escapedTitle . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF065F46"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="49" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function buildSheetXml(array $headers, array $rows): string
    {
        $xw = new XMLWriter();
        $xw->openMemory();
        $xw->startDocument('1.0', 'UTF-8', 'yes');
        $xw->startElement('worksheet');
        $xw->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xw->startElement('sheetData');

        $allRows = array_merge([$headers], $rows);
        foreach ($allRows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $styleIdx = $rIdx === 0 ? '1' : '0';
            $xw->startElement('row');
            $xw->writeAttribute('r', (string) $rowNum);

            foreach (array_values($row) as $cIdx => $val) {
                $colLetter = $this->indexToColumnLetters($cIdx);
                $xw->startElement('c');
                $xw->writeAttribute('r', $colLetter . $rowNum);
                $xw->writeAttribute('t', 'inlineStr');
                $xw->writeAttribute('s', $styleIdx);
                $xw->startElement('is');
                $xw->writeElement('t', (string) ($val ?? ''));
                $xw->endElement();
                $xw->endElement();
            }

            $xw->endElement();
        }

        $xw->endElement();
        $xw->endElement();
        $xw->endDocument();

        return $xw->outputMemory();
    }

    private function indexToColumnLetters(int $index): string
    {
        $letters = '';
        $n = $index;
        while ($n >= 0) {
            $letters = chr(($n % 26) + 65) . $letters;
            $n = intdiv($n, 26) - 1;
        }
        return $letters;
    }
}
