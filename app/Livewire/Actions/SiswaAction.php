<?php

namespace App\Livewire\Actions;

use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\SiswaKelas;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiswaAction
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nis' => 'required|string|max:50|unique:siswas,nis',
            'nik' => 'nullable|string|max:50|unique:siswas,nik',
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'agama' => 'required|string|max:50',
            'alamat' => 'nullable|string',
            'nama_ayah' => 'nullable|string|max:255',
            'nama_ibu' => 'nullable|string|max:255',
            'nama_wali' => 'nullable|string|max:255',
            'nama_orang_tua' => 'nullable|string|max:255',
            'no_telepon_orang_tua' => 'nullable|string|max:30',
            'no_hp_orang_tua' => 'nullable|string|max:30',
            'kelas_id' => 'nullable|exists:kelas,id',
            'kelas' => 'nullable|string|max:50',
            'tahun_ajaran' => 'nullable|string|max:60',
            'tanggal_masuk' => 'nullable|date',
            'status' => 'required|in:aktif,lulus,keluar,pindah',
            'foto' => 'nullable|file|mimes:jpeg,jpg|max:2048',
            'foto_profil' => 'nullable|file|mimes:jpeg,jpg|max:2048',
        ], [
            'foto.mimes' => 'Format foto santri harus berupa berkas JPG atau JPEG.',
            'foto.max' => 'Ukuran foto santri maksimal 2 MB.',
            'foto_profil.mimes' => 'Format foto profil santri harus berupa berkas JPG atau JPEG.',
            'foto_profil.max' => 'Ukuran foto profil santri maksimal 2 MB.',
        ]);

        $uploadedFile = $request->file('foto_profil') ?? $request->file('foto');
        if ($uploadedFile) {
            $filename = Str::random(32) . '.jpg';
            $path = $uploadedFile->storeAs('foto-profil/siswas', $filename, 'public');
            $data['foto_profil'] = $path;
            $data['foto'] = $path;
        }

        $data['nik'] = filled($data['nik'] ?? null) ? trim((string) $data['nik']) : null;

        if (!empty($data['kelas_id'])) {
            $kls = Kelas::find($data['kelas_id']);
            if ($kls) {
                $data['kelas'] = $kls->nama_kelas;
                if (empty($data['tahun_ajaran'])) {
                    $data['tahun_ajaran'] = $kls->tahun_ajaran;
                }
            }
        }

        $siswa = Siswa::create($data);

        if ($siswa->kelas_id) {
            $ta = TahunAjaran::active() ?? TahunAjaran::latest()->first();
            SiswaKelas::firstOrCreate([
                'siswa_id' => $siswa->id,
                'kelas_id' => $siswa->kelas_id,
                'tahun_ajaran_id' => $ta?->id,
            ], [
                'status' => 'aktif',
            ]);
        }

        AuditLog::log('create', 'siswas', $siswa->id, "Tambah data santri baru: {$siswa->nama_lengkap} (NIS: {$siswa->nis})");

        return redirect()
            ->route('siswa.index')
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function update(Request $request, Siswa $siswa)
    {
        $data = $request->validate([
            'nis' => 'required|string|max:50|unique:siswas,nis,' . $siswa->id,
            'nik' => 'nullable|string|max:50|unique:siswas,nik,' . $siswa->id,
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'agama' => 'required|string|max:50',
            'alamat' => 'nullable|string',
            'nama_ayah' => 'nullable|string|max:255',
            'nama_ibu' => 'nullable|string|max:255',
            'nama_wali' => 'nullable|string|max:255',
            'nama_orang_tua' => 'nullable|string|max:255',
            'no_telepon_orang_tua' => 'nullable|string|max:30',
            'no_hp_orang_tua' => 'nullable|string|max:30',
            'kelas_id' => 'nullable|exists:kelas,id',
            'kelas' => 'nullable|string|max:50',
            'tahun_ajaran' => 'nullable|string|max:60',
            'tanggal_masuk' => 'nullable|date',
            'status' => 'required|in:aktif,lulus,keluar,pindah',
            'foto' => 'nullable|file|mimes:jpeg,jpg|max:2048',
            'foto_profil' => 'nullable|file|mimes:jpeg,jpg|max:2048',
        ], [
            'foto.mimes' => 'Format foto santri harus berupa berkas JPG atau JPEG.',
            'foto.max' => 'Ukuran foto santri maksimal 2 MB.',
            'foto_profil.mimes' => 'Format foto profil santri harus berupa berkas JPG atau JPEG.',
            'foto_profil.max' => 'Ukuran foto profil santri maksimal 2 MB.',
        ]);

        $uploadedFile = $request->file('foto_profil') ?? $request->file('foto');
        if ($uploadedFile) {
            $filename = Str::random(32) . '.jpg';
            $newPath = $uploadedFile->storeAs('foto-profil/siswas', $filename, 'public');

            $oldPath = $siswa->foto_profil ?: $siswa->foto;
            if ($oldPath && !Str::startsWith($oldPath, ['http://', 'https://']) && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $data['foto_profil'] = $newPath;
            $data['foto'] = $newPath;
        }

        $data['nik'] = filled($data['nik'] ?? null) ? trim((string) $data['nik']) : null;

        \Illuminate\Support\Facades\DB::transaction(function () use ($siswa, &$data) {
            if (!empty($data['kelas_id'])) {
                $kls = Kelas::find($data['kelas_id']);
                if ($kls) {
                    $data['kelas'] = $kls->nama_kelas;
                }

                $ta = TahunAjaran::active() ?? TahunAjaran::latest()->first();

                // Nonaktifkan penempatan aktif lama di tahun ajaran yang sama jika pindah kelas
                if ((int) $siswa->kelas_id !== (int) $data['kelas_id']) {
                    SiswaKelas::where('siswa_id', $siswa->id)
                        ->where('status', 'aktif')
                        ->when($ta, fn ($q) => $q->where('tahun_ajaran_id', $ta->id))
                        ->where('kelas_id', '!=', $data['kelas_id'])
                        ->update(['status' => 'pindah']);
                }

                SiswaKelas::updateOrCreate([
                    'siswa_id' => $siswa->id,
                    'kelas_id' => $data['kelas_id'],
                    'tahun_ajaran_id' => $ta?->id,
                ], [
                    'status' => 'aktif',
                ]);
            }

            $siswa->update($data);
        });

        AuditLog::log('update', 'siswas', $siswa->id, "Perbarui data santri: {$siswa->nama_lengkap} (NIS: {$siswa->nis})");

        return redirect()
            ->route('siswa.index')
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Siswa $siswa)
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Hanya Administrator yang dapat menghapus data santri.');

        if (
            $siswa->rapors()->exists()
            || $siswa->absensis()->exists()
            || $siswa->penilaians()->exists()
            || $siswa->perkembangans()->exists()
        ) {
            return redirect()
                ->route('siswa.index')
                ->with('error', "Santri {$siswa->nama_lengkap} memiliki riwayat rapor, presensi, penilaian, atau perkembangan sehingga tidak boleh dihapus permanen. Ubah status menjadi Lulus/Pindah/Keluar.");
        }

        $id = $siswa->id;
        $nama = $siswa->nama_lengkap;
        $fotoPath = $siswa->foto_profil ?: $siswa->foto;

        $siswa->delete();

        if ($fotoPath && !Str::startsWith($fotoPath, ['http://', 'https://']) && Storage::disk('public')->exists($fotoPath)) {
            Storage::disk('public')->delete($fotoPath);
        }

        AuditLog::log('delete', 'siswas', $id, "Hapus data santri: {$nama}");

        return redirect()
            ->route('siswa.index')
            ->with('success', 'Data siswa berhasil dihapus.');
    }
}
