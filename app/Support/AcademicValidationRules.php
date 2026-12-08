<?php

namespace App\Support;

use Illuminate\Validation\Rule;

class AcademicValidationRules
{
    public static function siswaRules(?int $ignoreSiswaId = null, bool $includeLegacyHttpFields = false): array
    {
        $nisUnique = Rule::unique('siswas', 'nis');
        $nisnUnique = Rule::unique('siswas', 'nisn');
        $nikUnique = Rule::unique('siswas', 'nik');

        if ($ignoreSiswaId !== null) {
            $nisUnique->ignore($ignoreSiswaId);
            $nisnUnique->ignore($ignoreSiswaId);
            $nikUnique->ignore($ignoreSiswaId);
        }

        $rules = [
            'nis' => ['required', 'string', 'max:50', $nisUnique],
            'nisn' => ['nullable', 'string', 'max:20', 'regex:/^\d{10}$/', $nisnUnique],
            'nik' => ['nullable', 'string', 'regex:/^\d{16}$/', $nikUnique],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nama_panggilan' => ['nullable', 'string', 'max:100'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'agama' => ['required', 'string', 'max:50'],
            'alamat' => ['nullable', 'string'],
            'nama_ayah' => ['nullable', 'string', 'max:255'],
            'nama_ibu' => ['nullable', 'string', 'max:255'],
            'nama_wali' => ['nullable', 'string', 'max:255'],
            'nama_orang_tua' => ['nullable', 'string', 'max:255'],
            'no_telepon_orang_tua' => ['nullable', 'string', 'max:30'],
            'no_hp_orang_tua' => ['nullable', 'string', 'max:30'],
            'email_wali' => ['nullable', 'email', 'max:150'],
            'kelas_id' => ['nullable', 'exists:kelas,id'],
            'status' => ['required', Rule::in(['aktif', 'lulus', 'keluar', 'pindah'])],
            'foto' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'foto_profil' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ];

        if ($includeLegacyHttpFields) {
            $rules['kelas'] = ['nullable', 'string', 'max:50'];
            $rules['tahun_ajaran'] = ['nullable', 'string', 'max:60'];
            $rules['tanggal_masuk'] = ['nullable', 'date'];
        }

        return $rules;
    }

    public static function siswaMessages(): array
    {
        return [
            'nik.regex' => 'NIK harus terdiri dari tepat 16 digit angka (atau kosongkan jika belum tersedia).',
            'nisn.regex' => 'NISN harus terdiri dari tepat 10 digit angka (atau kosongkan jika belum diterbitkan).',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh berada di masa depan.',
            'email_wali.email' => 'Format email wali murid tidak valid.',
            'foto.mimes' => 'Format foto santri harus berupa berkas JPG, JPEG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto santri maksimal 2 MB.',
            'foto_profil.mimes' => 'Format foto profil santri harus berupa berkas JPG, JPEG, PNG, atau WebP.',
            'foto_profil.max' => 'Ukuran foto profil santri maksimal 2 MB.',
        ];
    }

    public static function tahunAjaranRules(
        ?int $ignoreId = null,
        string $startField = 'tanggal_mulai',
        string $endField = 'tanggal_selesai'
    ): array {
        $namaUnique = Rule::unique('tahun_ajarans', 'nama');
        if ($ignoreId !== null) {
            $namaUnique->ignore($ignoreId);
        }

        return [
            'nama' => ['required', 'string', 'max:60', $namaUnique],
            'status' => ['required', Rule::in(['aktif', 'arsip', 'mendatang'])],
            $startField => ['nullable', "required_with:{$endField}", 'date'],
            $endField => ['nullable', "required_with:{$startField}", 'date', "after:{$startField}"],
        ];
    }

    public static function resolveDefaultTahunAjaranDates(string $nama, ?string $mulai, ?string $selesai): array
    {
        $mulaiClean = trim((string) $mulai);
        $selesaiClean = trim((string) $selesai);

        if ($mulaiClean === '' && $selesaiClean === '') {
            if (preg_match('/(\d{4})\s*\/\s*(\d{4})/', $nama, $m)) {
                $mulaiClean = $m[1] . '-07-01';
                $selesaiClean = $m[2] . '-06-30';
            } else {
                $y = (int) date('Y');
                $mulaiClean = $y . '-07-01';
                $selesaiClean = ($y + 1) . '-06-30';
            }
        }

        return [
            'tanggal_mulai' => $mulaiClean !== '' ? $mulaiClean : null,
            'tanggal_selesai' => $selesaiClean !== '' ? $selesaiClean : null,
        ];
    }
}
