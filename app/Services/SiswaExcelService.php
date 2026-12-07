<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SiswaExcelService
{
    public const TEMPLATE_HEADERS = [
        'NIS',
        'NISN',
        'Nama Lengkap',
        'Jenis Kelamin',
        'NIK',
        'Tempat Lahir',
        'Tanggal Lahir',
        'Kelas',
        'Nama Ayah',
        'Nama Ibu',
        'Email Wali',
        'No HP Orang Tua',
        'Alamat',
    ];

    public function __construct(
        private readonly GuruExcelService $excelCodec
    ) {
    }

    public function generateTemplateXlsx(): string
    {
        $sampleRows = [
            [
                '20260001',
                '0123456789',
                'Zaidan Al-Farizi',
                'L',
                '3216011505210001',
                'Bekasi',
                '2021-05-15',
                'Kelas A',
                'Bapak Hendra',
                'Ibu Nadia',
                'ortu.zaidan@example.com',
                '081234567890',
                'Perum Al-Kautsar Blok B2 Kab. Bekasi',
            ],
            [
                '20260002',
                '',
                'Aisyah Humaira',
                'P',
                '3216015208210002',
                'Bekasi',
                '2021-08-12',
                'Kelas B',
                'Bapak Ridwan',
                'Ibu Salma',
                '',
                '081398765432',
                'Tambun Selatan Kab. Bekasi',
            ],
        ];

        return $this->excelCodec->buildXlsxBinary(self::TEMPLATE_HEADERS, $sampleRows, 'Template Import Siswa');
    }

    public function parseAndValidateUpload(UploadedFile $file, ?User $actor = null): array
    {
        $rawRows = $this->excelCodec->extractRowsFromUploadedFile($file);

        return $this->validateParsedRows($rawRows, $actor);
    }

    public function parseRawRows(array $rawRows, ?User $actor = null): array
    {
        return $this->validateParsedRows($rawRows, $actor);
    }

    public function validateParsedRows(array $rawRows, ?User $actor = null): array
    {
        if (count($rawRows) < 2) {
            return [
                'header_valid' => false,
                'error' => 'File tidak memiliki baris data (minimal header + 1 baris data santri).',
                'valid_rows' => [],
                'invalid_rows' => [],
                'all_rows' => [],
            ];
        }

        $headerRow = array_map(
            fn ($v) => Str::lower(trim((string) $v)),
            $rawRows[0]
        );
        $colMap = $this->resolveHeaderColumns($headerRow);

        if ($colMap['nis'] === null || $colMap['nama_lengkap'] === null || $colMap['jenis_kelamin'] === null) {
            return [
                'header_valid' => false,
                'error' => 'Struktur kolom tidak sesuai template resmi. Kolom wajib minimal: NIS, Nama Lengkap, dan Jenis Kelamin.',
                'valid_rows' => [],
                'invalid_rows' => [],
                'all_rows' => [],
            ];
        }

        $activeTa = TahunAjaran::active();
        $activeKelasQuery = Kelas::where('status', 'aktif');
        if ($activeTa) {
            $activeKelasQuery->where(function ($q) use ($activeTa) {
                $q->where('tahun_ajaran_id', $activeTa->id)
                    ->orWhereNull('tahun_ajaran_id');
            });
        }
        $kelasByName = $activeKelasQuery->get()->keyBy(
            fn (Kelas $k) => Str::lower(trim($k->nama_kelas))
        );

        $allowedKelasIdsForGuru = null;
        if ($actor && $actor->isGuru() && !$actor->isAdmin()) {
            $allowedKelasIdsForGuru = $actor->guru?->kelasAmpuan()
                ->where('status', 'aktif')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all() ?? [];
        }

        $existingNis = array_flip(
            Siswa::whereNotNull('nis')
                ->pluck('nis')
                ->map(fn ($v) => Str::lower(trim((string) $v)))
                ->all()
        );
        $existingNisn = array_flip(
            Siswa::whereNotNull('nisn')
                ->pluck('nisn')
                ->map(fn ($v) => trim((string) $v))
                ->all()
        );
        $existingNik = array_flip(
            Siswa::whereNotNull('nik')
                ->pluck('nik')
                ->map(fn ($v) => trim((string) $v))
                ->all()
        );

        $seenNis = [];
        $seenNisn = [];
        $seenNik = [];
        $validRows = [];
        $invalidRows = [];
        $allRows = [];

        $totalRows = count($rawRows);
        for ($i = 1; $i < $totalRows; $i++) {
            $row = $rawRows[$i];
            if ($this->isEmptyRow($row)) {
                continue;
            }

            $rowNumber = $i + 1;
            $nis = $this->cellValue($row, $colMap['nis']);
            $nisn = $this->cellValue($row, $colMap['nisn']);
            $nama = $this->cellValue($row, $colMap['nama_lengkap']);
            $jkRaw = $this->cellValue($row, $colMap['jenis_kelamin']);
            $nik = preg_replace('/\s+/', '', $this->cellValue($row, $colMap['nik'])) ?? '';
            $tempatLahir = $this->cellValue($row, $colMap['tempat_lahir']);
            $tglLahirRaw = $this->cellValue($row, $colMap['tanggal_lahir']);
            $kelasRaw = $this->cellValue($row, $colMap['kelas']);
            $namaAyah = $this->cellValue($row, $colMap['nama_ayah']);
            $namaIbu = $this->cellValue($row, $colMap['nama_ibu']);
            $emailWaliRaw = $this->cellValue($row, $colMap['email_wali']);
            $noHpRaw = $this->cellValue($row, $colMap['no_hp_orang_tua']);
            $alamat = $this->cellValue($row, $colMap['alamat']);

            $errors = [];

            if ($nis === '') {
                $errors[] = 'NIS wajib diisi.';
            } elseif (mb_strlen($nis) > 50) {
                $errors[] = 'NIS maksimal 50 karakter.';
            } else {
                $nisKey = Str::lower($nis);
                if (isset($existingNis[$nisKey])) {
                    $errors[] = "NIS '{$nis}' sudah terdaftar di database.";
                } elseif (isset($seenNis[$nisKey])) {
                    $errors[] = "NIS '{$nis}' duplikat di dalam file import.";
                }
                $seenNis[$nisKey] = true;
            }

            if ($nisn !== '') {
                if (!preg_match('/^\d{10}$/', $nisn)) {
                    $errors[] = 'NISN harus tepat 10 digit angka bila diisi.';
                } elseif (isset($existingNisn[$nisn])) {
                    $errors[] = "NISN '{$nisn}' sudah terdaftar di database.";
                } elseif (isset($seenNisn[$nisn])) {
                    $errors[] = "NISN '{$nisn}' duplikat di dalam file import.";
                } else {
                    $seenNisn[$nisn] = true;
                }
            }

            if ($nama === '') {
                $errors[] = 'Nama Lengkap wajib diisi.';
            } elseif (mb_strlen($nama) > 150) {
                $errors[] = 'Nama Lengkap maksimal 150 karakter.';
            }

            $jk = $this->normalizeGender($jkRaw);
            if ($jk === null) {
                $errors[] = "Jenis Kelamin tidak valid ('{$jkRaw}'). Gunakan L atau P.";
            }

            if ($nik !== '') {
                if (!preg_match('/^\d{16}$/', $nik)) {
                    $errors[] = 'NIK anak harus tepat 16 digit angka (atau kosongkan bila belum ada).';
                } elseif (isset($existingNik[$nik])) {
                    $errors[] = "NIK '{$nik}' sudah terdaftar di database.";
                } elseif (isset($seenNik[$nik])) {
                    $errors[] = "NIK '{$nik}' duplikat di dalam file import.";
                } else {
                    $seenNik[$nik] = true;
                }
            }

            $parsedBirthDate = null;
            if ($tglLahirRaw !== '') {
                $parsedBirthDate = $this->excelCodec->parseDateValue($tglLahirRaw);
                if ($parsedBirthDate === null) {
                    $errors[] = "Format Tanggal Lahir tidak dikenali ('{$tglLahirRaw}'). Gunakan YYYY-MM-DD.";
                } elseif (Carbon::parse($parsedBirthDate)->startOfDay()->isFuture()) {
                    $errors[] = 'Tanggal Lahir tidak boleh berada di masa depan.';
                }
            }

            $matchedKelas = null;
            if ($kelasRaw !== '') {
                $matchedKelas = $kelasByName->get(Str::lower($kelasRaw));
                if (!$matchedKelas) {
                    $errors[] = "Kelas '{$kelasRaw}' tidak ditemukan pada tahun ajaran aktif.";
                } elseif ($allowedKelasIdsForGuru !== null && !in_array((int) $matchedKelas->id, $allowedKelasIdsForGuru, true)) {
                    $errors[] = "Anda tidak ditugaskan sebagai wali kelas pada kelas '{$kelasRaw}'.";
                }
            } elseif ($allowedKelasIdsForGuru !== null) {
                $errors[] = 'Tenaga Pendidik wajib mengisi kolom Kelas sesuai rombel yang diampu.';
            }

            $emailWali = $emailWaliRaw !== '' ? Str::lower($emailWaliRaw) : null;
            if ($emailWali !== null && !filter_var($emailWali, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Format Email Wali tidak valid: '{$emailWaliRaw}'.";
            }

            if ($noHpRaw !== '') {
                $digits = preg_replace('/[^0-9]/', '', $noHpRaw) ?? '';
                if (strlen($digits) < 8 || strlen($digits) > 18) {
                    $errors[] = 'No HP Orang Tua harus berisi 8–18 digit angka valid.';
                }
            }

            $entry = [
                'row_number' => $rowNumber,
                'nis' => $nis,
                'nisn' => $nisn !== '' ? $nisn : null,
                'nama_lengkap' => $nama,
                'jenis_kelamin' => $jk ?? '',
                'nik' => $nik !== '' ? $nik : null,
                'tempat_lahir' => $tempatLahir !== '' ? $tempatLahir : null,
                'tanggal_lahir' => $parsedBirthDate,
                'kelas_id' => $matchedKelas?->id,
                'kelas' => $matchedKelas?->nama_kelas,
                'tahun_ajaran_id' => $matchedKelas?->tahun_ajaran_id ?? $activeTa?->id,
                'tahun_ajaran' => $matchedKelas?->tahun_ajaran ?? $activeTa?->nama,
                'nama_ayah' => $namaAyah !== '' ? $namaAyah : null,
                'nama_ibu' => $namaIbu !== '' ? $namaIbu : null,
                'email_wali' => $emailWali,
                'no_hp_orang_tua' => $noHpRaw !== '' ? $noHpRaw : null,
                'alamat' => $alamat !== '' ? $alamat : null,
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

    public function commitImport(array $validatedRows, ?User $actor = null): array
    {
        if (empty($validatedRows)) {
            throw new InvalidArgumentException('Tidak ada baris data santri valid untuk disimpan.');
        }

        $createdCount = 0;
        $autoLinkedCount = 0;

        DB::transaction(function () use ($validatedRows, $actor, &$createdCount, &$autoLinkedCount) {
            $verifiedWaliByEmail = [];
            $emails = collect($validatedRows)
                ->pluck('email_wali')
                ->filter()
                ->unique()
                ->values();

            if ($emails->isNotEmpty()) {
                $verifiedUsers = User::with('wali')
                    ->where('role', 'wali_murid')
                    ->whereNotNull('email_verified_at')
                    ->whereIn('email', $emails->all())
                    ->get();

                foreach ($verifiedUsers as $vu) {
                    if ($vu->wali) {
                        $verifiedWaliByEmail[Str::lower($vu->email)] = $vu->wali;
                    }
                }
            }

            foreach ($validatedRows as $row) {
                $siswa = Siswa::create([
                    'nis' => $row['nis'],
                    'nisn' => $row['nisn'],
                    'nik' => $row['nik'],
                    'nama_lengkap' => $row['nama_lengkap'],
                    'jenis_kelamin' => $row['jenis_kelamin'],
                    'tempat_lahir' => $row['tempat_lahir'],
                    'tanggal_lahir' => $row['tanggal_lahir'],
                    'agama' => 'Islam',
                    'alamat' => $row['alamat'],
                    'nama_ayah' => $row['nama_ayah'],
                    'nama_ibu' => $row['nama_ibu'],
                    'no_hp_orang_tua' => $row['no_hp_orang_tua'],
                    'no_telepon_orang_tua' => $row['no_hp_orang_tua'],
                    'email_wali' => $row['email_wali'],
                    'kelas_id' => $row['kelas_id'],
                    'kelas' => $row['kelas'],
                    'tahun_ajaran' => $row['tahun_ajaran'],
                    'status' => 'aktif',
                    'tanggal_masuk' => now()->toDateString(),
                ]);

                if ($siswa->kelas_id && $row['tahun_ajaran_id']) {
                    SiswaKelas::firstOrCreate([
                        'siswa_id' => $siswa->id,
                        'kelas_id' => $siswa->kelas_id,
                        'tahun_ajaran_id' => $row['tahun_ajaran_id'],
                    ], [
                        'status' => 'aktif',
                    ]);
                }

                if (!empty($row['email_wali'])) {
                    $matchedWali = $verifiedWaliByEmail[Str::lower($row['email_wali'])] ?? null;
                    if ($matchedWali) {
                        $matchedWali->allSiswaLinks()->syncWithoutDetaching([
                            $siswa->id => [
                                'hubungan' => 'Orang Tua',
                                'status' => 'terverifikasi',
                                'verification_method' => 'import_email_match',
                                'verified_at' => now(),
                                'verified_by' => $actor?->id,
                                'catatan_admin' => 'Tertaut otomatis melalui kecocokan email wali pada import siswa',
                            ],
                        ]);
                        if ($matchedWali->verification_status !== 'terverifikasi') {
                            $matchedWali->update(['verification_status' => 'terverifikasi']);
                        }
                        $autoLinkedCount++;
                    }
                }

                $createdCount++;
            }

            AuditLog::log(
                'import_siswa',
                'siswas',
                null,
                "Import Excel {$createdCount} data santri ({$autoLinkedCount} tertaut otomatis ke akun wali terverifikasi)",
                $actor?->id
            );
        });

        return [
            'created' => $createdCount,
            'auto_linked' => $autoLinkedCount,
        ];
    }

    private function resolveHeaderColumns(array $headerRow): array
    {
        $map = [
            'nis' => null,
            'nisn' => null,
            'nama_lengkap' => null,
            'jenis_kelamin' => null,
            'nik' => null,
            'tempat_lahir' => null,
            'tanggal_lahir' => null,
            'kelas' => null,
            'nama_ayah' => null,
            'nama_ibu' => null,
            'email_wali' => null,
            'no_hp_orang_tua' => null,
            'alamat' => null,
        ];

        foreach ($headerRow as $idx => $h) {
            if ($h === 'nis' || ($h === 'nomor induk' && $map['nis'] === null)) {
                $map['nis'] ??= $idx;
            } elseif (str_contains($h, 'nisn')) {
                $map['nisn'] ??= $idx;
            } elseif (str_contains($h, 'nama lengkap') || ($h === 'nama' && $map['nama_lengkap'] === null)) {
                $map['nama_lengkap'] ??= $idx;
            } elseif (str_contains($h, 'kelamin') || $h === 'l/p' || $h === 'jk') {
                $map['jenis_kelamin'] ??= $idx;
            } elseif ($h === 'nik' || str_contains($h, 'kependudukan')) {
                $map['nik'] ??= $idx;
            } elseif (str_contains($h, 'tempat')) {
                $map['tempat_lahir'] ??= $idx;
            } elseif (str_contains($h, 'tanggal') || str_contains($h, 'tgl')) {
                $map['tanggal_lahir'] ??= $idx;
            } elseif (str_contains($h, 'kelas') || str_contains($h, 'rombel')) {
                $map['kelas'] ??= $idx;
            } elseif (str_contains($h, 'ayah')) {
                $map['nama_ayah'] ??= $idx;
            } elseif (str_contains($h, 'ibu')) {
                $map['nama_ibu'] ??= $idx;
            } elseif (str_contains($h, 'email') || str_contains($h, 'surel')) {
                $map['email_wali'] ??= $idx;
            } elseif (str_contains($h, 'hp') || str_contains($h, 'telepon') || str_contains($h, 'wa')) {
                $map['no_hp_orang_tua'] ??= $idx;
            } elseif (str_contains($h, 'alamat')) {
                $map['alamat'] ??= $idx;
            }
        }

        return $map;
    }

    private function cellValue(array $row, ?int $index): string
    {
        if ($index === null) {
            return '';
        }

        return $this->excelCodec->stripFormulaPrefix($row[$index] ?? '');
    }

    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function normalizeGender(string $val): ?string
    {
        $upper = Str::upper(trim($val));
        if (in_array($upper, ['L', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA', 'PUTRA'], true)) {
            return 'L';
        }
        if (in_array($upper, ['P', 'PEREMPUAN', 'WANITA', 'PUTRI'], true)) {
            return 'P';
        }

        return null;
    }
}
