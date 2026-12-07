<?php

namespace App\Livewire\Actions;

use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\SiswaKelas;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiswaAction
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nis' => 'required|string|max:50|unique:siswas,nis',
            'nisn' => ['nullable', 'string', 'max:20', 'regex:/^\d{10}$/', 'unique:siswas,nisn'],
            'nik' => ['nullable', 'string', 'regex:/^\d{16}$/', 'unique:siswas,nik'],
            'nama_lengkap' => 'required|string|max:255',
            'nama_panggilan' => 'nullable|string|max:100',
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date|before_or_equal:today',
            'agama' => 'required|string|max:50',
            'alamat' => 'nullable|string',
            'nama_ayah' => 'nullable|string|max:255',
            'nama_ibu' => 'nullable|string|max:255',
            'nama_wali' => 'nullable|string|max:255',
            'nama_orang_tua' => 'nullable|string|max:255',
            'no_telepon_orang_tua' => 'nullable|string|max:30',
            'no_hp_orang_tua' => 'nullable|string|max:30',
            'email_wali' => 'nullable|email|max:150',
            'kelas_id' => 'nullable|exists:kelas,id',
            'kelas' => 'nullable|string|max:50',
            'tahun_ajaran' => 'nullable|string|max:60',
            'tanggal_masuk' => 'nullable|date',
            'status' => 'required|in:aktif,lulus,keluar,pindah',
            'foto' => 'nullable|file|mimes:jpeg,jpg|max:2048',
            'foto_profil' => 'nullable|file|mimes:jpeg,jpg|max:2048',
        ], [
            'nik.regex' => 'NIK harus terdiri dari tepat 16 digit angka (atau kosongkan jika belum tersedia).',
            'nisn.regex' => 'NISN harus terdiri dari tepat 10 digit angka (atau kosongkan jika belum diterbitkan).',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh berada di masa depan.',
            'email_wali.email' => 'Format email wali murid tidak valid.',
            'foto.mimes' => 'Format foto santri harus berupa berkas JPG atau JPEG.',
            'foto.max' => 'Ukuran foto santri maksimal 2 MB.',
            'foto_profil.mimes' => 'Format foto profil santri harus berupa berkas JPG atau JPEG.',
            'foto_profil.max' => 'Ukuran foto profil santri maksimal 2 MB.',
        ]);

        $targetKelasId = !empty($data['kelas_id']) ? (int) $data['kelas_id'] : null;
        if (!$request->user()?->isAdmin() && $targetKelasId === null) {
            abort(403, 'Tenaga Pendidik wajib menempatkan santri baru pada kelas yang diampu.');
        }
        Gate::authorize('create', [Siswa::class, $targetKelasId]);

        $kls = $targetKelasId ? Kelas::findOrFail($targetKelasId) : null;
        if ($kls && $kls->status !== 'aktif') {
            abort(422, 'Santri baru hanya dapat ditempatkan pada rombel/kelas berstatus aktif.');
        }

        $uploadedFile = $request->file('foto_profil') ?? $request->file('foto');
        if ($uploadedFile) {
            $filename = Str::random(32) . '.jpg';
            $path = $uploadedFile->storeAs('foto-profil/siswas', $filename, 'public');
            $data['foto_profil'] = $path;
            $data['foto'] = $path;
        }

        $data['nik'] = filled($data['nik'] ?? null) ? trim((string) $data['nik']) : null;
        $data['nisn'] = filled($data['nisn'] ?? null) ? trim((string) $data['nisn']) : null;
        $data['email_wali'] = filled($data['email_wali'] ?? null) ? strtolower(trim((string) $data['email_wali'])) : null;
        if (!empty($data['no_hp_orang_tua']) && empty($data['no_telepon_orang_tua'])) {
            $data['no_telepon_orang_tua'] = $data['no_hp_orang_tua'];
        } elseif (!empty($data['no_telepon_orang_tua']) && empty($data['no_hp_orang_tua'])) {
            $data['no_hp_orang_tua'] = $data['no_telepon_orang_tua'];
        }

        if ($kls) {
            $data['kelas'] = $kls->nama_kelas;
            if (empty($data['tahun_ajaran'])) {
                $data['tahun_ajaran'] = $kls->tahun_ajaran;
            }
        } else {
            $data['kelas'] = null;
        }

        $siswa = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $kls) {
            $siswa = Siswa::create($data);

            if ($siswa->kelas_id) {
                $taId = $kls?->tahun_ajaran_id ?? (TahunAjaran::active() ?? TahunAjaran::latest()->first())?->id;
                SiswaKelas::firstOrCreate([
                    'siswa_id' => $siswa->id,
                    'kelas_id' => $siswa->kelas_id,
                    'tahun_ajaran_id' => $taId,
                ], [
                    'status' => $siswa->status === 'aktif' ? 'aktif' : ($siswa->status === 'lulus' ? 'lulus' : 'pindah'),
                ]);
            }

            return $siswa;
        });

        AuditLog::log('create', 'siswas', $siswa->id, "Tambah data santri baru: {$siswa->nama_lengkap} (NIS: {$siswa->nis})");

        return redirect()
            ->route('siswa.index')
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function update(Request $request, Siswa $siswa)
    {
        $data = $request->validate([
            'nis' => 'required|string|max:50|unique:siswas,nis,' . $siswa->id,
            'nisn' => ['nullable', 'string', 'max:20', 'regex:/^\d{10}$/', 'unique:siswas,nisn,' . $siswa->id],
            'nik' => ['nullable', 'string', 'regex:/^\d{16}$/', 'unique:siswas,nik,' . $siswa->id],
            'nama_lengkap' => 'required|string|max:255',
            'nama_panggilan' => 'nullable|string|max:100',
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date|before_or_equal:today',
            'agama' => 'required|string|max:50',
            'alamat' => 'nullable|string',
            'nama_ayah' => 'nullable|string|max:255',
            'nama_ibu' => 'nullable|string|max:255',
            'nama_wali' => 'nullable|string|max:255',
            'nama_orang_tua' => 'nullable|string|max:255',
            'no_telepon_orang_tua' => 'nullable|string|max:30',
            'no_hp_orang_tua' => 'nullable|string|max:30',
            'email_wali' => 'nullable|email|max:150',
            'kelas_id' => 'nullable|exists:kelas,id',
            'kelas' => 'nullable|string|max:50',
            'tahun_ajaran' => 'nullable|string|max:60',
            'tanggal_masuk' => 'nullable|date',
            'status' => 'required|in:aktif,lulus,keluar,pindah',
            'foto' => 'nullable|file|mimes:jpeg,jpg|max:2048',
            'foto_profil' => 'nullable|file|mimes:jpeg,jpg|max:2048',
        ], [
            'nik.regex' => 'NIK harus terdiri dari tepat 16 digit angka (atau kosongkan jika belum tersedia).',
            'nisn.regex' => 'NISN harus terdiri dari tepat 10 digit angka (atau kosongkan jika belum diterbitkan).',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh berada di masa depan.',
            'email_wali.email' => 'Format email wali murid tidak valid.',
            'foto.mimes' => 'Format foto santri harus berupa berkas JPG atau JPEG.',
            'foto.max' => 'Ukuran foto santri maksimal 2 MB.',
            'foto_profil.mimes' => 'Format foto profil santri harus berupa berkas JPG atau JPEG.',
            'foto_profil.max' => 'Ukuran foto profil santri maksimal 2 MB.',
        ]);

        $targetKelasId = !empty($data['kelas_id']) ? (int) $data['kelas_id'] : null;
        Gate::authorize('update', [$siswa, $targetKelasId]);

        $oldPathToDelete = null;
        $uploadedFile = $request->file('foto_profil') ?? $request->file('foto');
        if ($uploadedFile) {
            $filename = Str::random(32) . '.jpg';
            $newPath = $uploadedFile->storeAs('foto-profil/siswas', $filename, 'public');
            $oldPath = $siswa->foto_profil ?: $siswa->foto;
            if ($oldPath && !Str::startsWith($oldPath, ['http://', 'https://'])) {
                $oldPathToDelete = $oldPath;
            }
            $data['foto_profil'] = $newPath;
            $data['foto'] = $newPath;
        }

        $data['nik'] = filled($data['nik'] ?? null) ? trim((string) $data['nik']) : null;
        $data['nisn'] = filled($data['nisn'] ?? null) ? trim((string) $data['nisn']) : null;
        $data['email_wali'] = filled($data['email_wali'] ?? null) ? strtolower(trim((string) $data['email_wali'])) : null;
        if (!empty($data['no_hp_orang_tua']) && empty($data['no_telepon_orang_tua'])) {
            $data['no_telepon_orang_tua'] = $data['no_hp_orang_tua'];
        } elseif (!empty($data['no_telepon_orang_tua']) && empty($data['no_hp_orang_tua'])) {
            $data['no_hp_orang_tua'] = $data['no_telepon_orang_tua'];
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($siswa, &$data, $oldPathToDelete) {
            $defaultTaId = (TahunAjaran::active() ?? TahunAjaran::latest()->first())?->id;

            if (!empty($data['kelas_id'])) {
                $kls = Kelas::findOrFail($data['kelas_id']);
                $data['kelas'] = $kls->nama_kelas;
                $data['tahun_ajaran'] = $kls->tahun_ajaran ?: ($data['tahun_ajaran'] ?? $siswa->tahun_ajaran);
                $taId = $kls->tahun_ajaran_id ?? $defaultTaId;

                if ((int) $siswa->kelas_id !== (int) $data['kelas_id']) {
                    SiswaKelas::where('siswa_id', $siswa->id)
                        ->where('status', 'aktif')
                        ->when($taId, fn ($q) => $q->where('tahun_ajaran_id', $taId))
                        ->where('kelas_id', '!=', $data['kelas_id'])
                        ->update(['status' => 'pindah']);
                }

                $skStatus = $data['status'] === 'aktif' ? 'aktif' : ($data['status'] === 'lulus' ? 'lulus' : 'pindah');
                SiswaKelas::updateOrCreate([
                    'siswa_id' => $siswa->id,
                    'kelas_id' => $data['kelas_id'],
                    'tahun_ajaran_id' => $taId,
                ], [
                    'status' => $skStatus,
                ]);
            } else {
                $data['kelas'] = null;
                SiswaKelas::where('siswa_id', $siswa->id)
                    ->where('status', 'aktif')
                    ->update(['status' => $data['status'] === 'lulus' ? 'lulus' : 'pindah']);
            }

            if ($data['status'] !== 'aktif') {
                SiswaKelas::where('siswa_id', $siswa->id)
                    ->where('status', 'aktif')
                    ->update(['status' => $data['status'] === 'lulus' ? 'lulus' : 'pindah']);
            }

            $siswa->update($data);

            if ($oldPathToDelete) {
                \Illuminate\Support\Facades\DB::afterCommit(function () use ($oldPathToDelete) {
                    if (Storage::disk('public')->exists($oldPathToDelete)) {
                        Storage::disk('public')->delete($oldPathToDelete);
                    }
                });
            }
        });

        AuditLog::log('update', 'siswas', $siswa->id, "Perbarui data santri: {$siswa->nama_lengkap} (NIS: {$siswa->nis})");

        return redirect()
            ->route('siswa.index')
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Siswa $siswa)
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Hanya Administrator yang dapat menghapus data santri.');

        $safety = $siswa->checkSafeDeletion();
        if (!$safety['can_delete']) {
            return redirect()
                ->route('siswa.index')
                ->with('error', $safety['reason']);
        }

        $id = $siswa->id;
        $nama = $siswa->nama_lengkap;
        $fotoPath = $siswa->foto_profil ?: $siswa->foto;

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($siswa) {
                $siswa->siswaKelas()->delete();
                $siswa->allWaliLinks()->detach();
                $siswa->delete();
            });
        } catch (\Throwable $e) {
            return redirect()
                ->route('siswa.index')
                ->with('error', "Data santri {$nama} tidak dapat dihapus karena masih terhubung dengan data akademik.");
        }

        if ($fotoPath && !Str::startsWith($fotoPath, ['http://', 'https://']) && Storage::disk('public')->exists($fotoPath)) {
            Storage::disk('public')->delete($fotoPath);
        }

        AuditLog::log('delete', 'siswas', $id, "Hapus data santri: {$nama}");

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
