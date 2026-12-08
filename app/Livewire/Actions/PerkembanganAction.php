<?php

namespace App\Livewire\Actions;

use App\Models\PerkembanganSiswa;
use App\Models\Siswa;
use App\Models\AuditLog;
use App\Services\PerkembanganService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PerkembanganAction
{
    public function store(Request $request, PerkembanganService $service)
    {
        $validated = $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'guru_id' => 'nullable|exists:gurus,id',
            'tanggal' => 'required|date',
            'aspek_perkembangan' => 'required|string|max:120',
            'catatan' => 'required|string',
            'rekomendasi' => 'nullable|string',
            'status_bagikan' => 'nullable|in:sudah_dibagikan,draft,belum_dibagikan',
        ]);

        $siswa = Siswa::with(['kelasModel', 'walis'])->findOrFail($validated['siswa_id']);
        $validated['status_bagikan'] = $request->input('status_bagikan', 'sudah_dibagikan');

        $service->recordObservation($siswa, $validated, Auth::user());

        return redirect()->route('perkembangan.index')
            ->with('success', 'Catatan observasi perkembangan siswa berhasil disimpan!');
    }

    public function update(Request $request, PerkembanganSiswa $perkembangan, PerkembanganService $service)
    {
        $validated = $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'guru_id' => 'nullable|exists:gurus,id',
            'tanggal' => 'required|date',
            'aspek_perkembangan' => 'required|string|max:120',
            'catatan' => 'required|string',
            'rekomendasi' => 'nullable|string',
            'status_bagikan' => 'nullable|in:sudah_dibagikan,draft,belum_dibagikan',
        ]);

        $targetSiswa = Siswa::with(['kelasModel', 'walis'])->findOrFail($validated['siswa_id']);
        if (!$request->filled('status_bagikan')) {
            unset($validated['status_bagikan']);
        }

        $service->updateObservation($perkembangan, $targetSiswa, $validated, Auth::user());

        return redirect()->route('perkembangan.index')
            ->with('success', 'Catatan observasi perkembangan siswa berhasil diperbarui!');
    }

    public function destroy(PerkembanganSiswa $perkembangan)
    {
        $user = Auth::user();
        $perkembangan->loadMissing('siswa.kelasModel');
        PerkembanganSiswa::authorizeClassAccess($user, $perkembangan->siswa);

        $id = $perkembangan->id;
        $siswaId = $perkembangan->siswa_id;
        $perkembangan->delete();

        AuditLog::log('delete', 'perkembangan_siswas', $id, "Hapus catatan observasi perkembangan santri ID {$siswaId}");

        return redirect()->route('perkembangan.index')
            ->with('success', 'Catatan observasi perkembangan siswa berhasil dihapus.');
    }
}
