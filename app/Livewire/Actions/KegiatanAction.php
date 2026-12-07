<?php

namespace App\Livewire\Actions;

use App\Models\Kegiatan;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class KegiatanAction
{
    public function store(Request $request)
    {
        Gate::authorize('create', Kegiatan::class);

        $validated = $request->validate([
            'nama_kegiatan' => 'required|string|max:150',
            'kategori_kegiatan_id' => 'required|exists:kategori_kegiatans,id',
            'kelas_id' => 'required|exists:kelas,id',
            'tahun_ajaran_id' => 'required|exists:tahun_ajarans,id',
            'semester' => 'required|in:1,2,ganjil,genap',
            'deskripsi' => 'nullable|string',
            'indikator_penilaian' => 'nullable|string',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $user = Auth::user();
        $guru = $user?->guru;
        $kelas = \App\Models\Kelas::findOrFail($validated['kelas_id']);
        Gate::authorize('create', [Kegiatan::class, $kelas]);

        // Catat identitas pembuat sebenarnya: gunakan guru_id bila user punya profil guru, else null (admin)
        $validated['guru_id'] = $guru?->id;
        $validated['created_by_user_id'] = $user?->id;
        $validated['semester'] = \App\Models\RaporSiswa::normalizeSemester($validated['semester']);

        $kegiatan = Kegiatan::create($validated);
        $actorLabel = $guru ? "Guru {$guru->nama_lengkap}" : ($user?->name ?? 'Administrator');
        AuditLog::log('create', 'kegiatans', $kegiatan->id, "{$actorLabel} membuat kegiatan baru: {$kegiatan->nama_kegiatan}");

        return redirect()->route('kegiatan.index')->with('success', "Kegiatan/Pelajaran '{$kegiatan->nama_kegiatan}' berhasil ditambahkan!");
    }

    public function update(Request $request, Kegiatan $kegiatan)
    {
        $validated = $request->validate([
            'nama_kegiatan' => 'required|string|max:150',
            'kategori_kegiatan_id' => 'required|exists:kategori_kegiatans,id',
            'kelas_id' => 'required|exists:kelas,id',
            'tahun_ajaran_id' => 'required|exists:tahun_ajarans,id',
            'semester' => 'required|in:1,2,ganjil,genap',
            'deskripsi' => 'nullable|string',
            'indikator_penilaian' => 'nullable|string',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $targetKelas = \App\Models\Kelas::findOrFail($validated['kelas_id']);
        Gate::authorize('update', [$kegiatan, $targetKelas]);

        $validated['semester'] = \App\Models\RaporSiswa::normalizeSemester($validated['semester']);
        $kegiatan->update($validated);
        AuditLog::log('update', 'kegiatans', $kegiatan->id, "Guru memperbarui kegiatan: {$kegiatan->nama_kegiatan}");

        return redirect()->route('kegiatan.index')->with('success', "Kegiatan '{$kegiatan->nama_kegiatan}' berhasil diperbarui!");
    }

    public function toggleStatus(Kegiatan $kegiatan)
    {
        Gate::authorize('update', $kegiatan);

        $newStatus = $kegiatan->status === 'aktif' ? 'nonaktif' : 'aktif';
        $kegiatan->update(['status' => $newStatus]);

        AuditLog::log('update', 'kegiatans', $kegiatan->id, "Mengubah status kegiatan {$kegiatan->nama_kegiatan} menjadi {$newStatus}");

        return redirect()->back()->with('success', "Status kegiatan diubah menjadi {$newStatus}.");
    }

    public function destroy(Kegiatan $kegiatan)
    {
        Gate::authorize('delete', $kegiatan);

        if ($kegiatan->penilaians()->exists()) {
            $kegiatan->update(['status' => 'nonaktif']);
            $kegiatan->delete();
            AuditLog::log('delete', 'kegiatans', $kegiatan->id, "Mengarsipkan/menonaktifkan kegiatan berriwayat nilai: {$kegiatan->nama_kegiatan}");
            return redirect()->route('kegiatan.index')->with('success', "Kegiatan '{$kegiatan->nama_kegiatan}' memiliki riwayat penilaian siswa sehingga diarsipkan dan dinonaktifkan secara aman.");
        }

        $nama = $kegiatan->nama_kegiatan;
        $kegiatan->forceDelete();
        AuditLog::log('delete', 'kegiatans', null, "Menghapus kegiatan: {$nama}");

        return redirect()->route('kegiatan.index')->with('success', "Kegiatan '{$nama}' berhasil dihapus.");
    }
}
