<?php

namespace App\Livewire\Actions;

use App\Models\Siswa;
use App\Models\Kelas;
use App\Services\SiswaService;
use App\Support\AcademicValidationRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SiswaAction
{
    public function store(Request $request, SiswaService $siswaService)
    {
        $data = $request->validate(
            AcademicValidationRules::siswaRules(null, true),
            AcademicValidationRules::siswaMessages()
        );

        $targetKelasId = !empty($data['kelas_id']) ? (int) $data['kelas_id'] : null;
        if (!$request->user()?->isAdmin() && $targetKelasId === null) {
            abort(403, 'Tenaga Pendidik wajib menempatkan santri baru pada kelas yang diampu.');
        }
        Gate::authorize('create', [Siswa::class, $targetKelasId]);

        $kls = $targetKelasId ? Kelas::findOrFail($targetKelasId) : null;
        if ($kls && $kls->status !== 'aktif') {
            abort(422, 'Santri baru hanya dapat ditempatkan pada rombel/kelas berstatus aktif.');
        }

        unset($data['foto'], $data['foto_profil']);
        $data['nik'] = filled($data['nik'] ?? null) ? trim((string) $data['nik']) : null;
        $data['nisn'] = filled($data['nisn'] ?? null) ? trim((string) $data['nisn']) : null;
        $data['email_wali'] = filled($data['email_wali'] ?? null) ? strtolower(trim((string) $data['email_wali'])) : null;
        $data['kelas_id'] = $targetKelasId;

        $uploadedFile = $request->file('foto_profil') ?? $request->file('foto');
        $siswaService->createSiswa($data, $uploadedFile, $request->user());

        return redirect()
            ->route('siswa.index')
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function update(Request $request, Siswa $siswa, SiswaService $siswaService)
    {
        $data = $request->validate(
            AcademicValidationRules::siswaRules($siswa->id, true),
            AcademicValidationRules::siswaMessages()
        );

        $targetKelasId = !empty($data['kelas_id']) ? (int) $data['kelas_id'] : null;
        Gate::authorize('update', [$siswa, $targetKelasId]);

        unset($data['foto'], $data['foto_profil']);
        $data['nik'] = filled($data['nik'] ?? null) ? trim((string) $data['nik']) : null;
        $data['nisn'] = filled($data['nisn'] ?? null) ? trim((string) $data['nisn']) : null;
        $data['email_wali'] = filled($data['email_wali'] ?? null) ? strtolower(trim((string) $data['email_wali'])) : null;
        $data['kelas_id'] = $targetKelasId;

        $uploadedFile = $request->file('foto_profil') ?? $request->file('foto');
        $siswaService->updateSiswa($siswa, $data, $uploadedFile, $request->user());

        return redirect()
            ->route('siswa.index')
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Siswa $siswa, SiswaService $siswaService)
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Hanya Administrator yang dapat menghapus data santri.');

        $nama = $siswa->nama_lengkap;
        try {
            $siswaService->deleteSiswa($siswa, auth()->user());
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('siswa.index')
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return redirect()
                ->route('siswa.index')
                ->with('error', "Data santri {$nama} tidak dapat dihapus karena masih terhubung dengan data akademik.");
        }

        return redirect()
            ->route('siswa.index')
            ->with('success', 'Data siswa berhasil dihapus.');
    }

    public function downloadTemplate(\App\Services\SiswaExcelService $excelService)
    {
        Gate::authorize('import', Siswa::class);

        $binary = $excelService->generateTemplateXlsx();

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template_import_siswa_tkit_alkautsar.xlsx"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}
