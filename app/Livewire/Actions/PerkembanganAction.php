<?php

namespace App\Livewire\Actions;

use App\Models\PerkembanganSiswa;
use App\Models\Siswa;
use App\Models\AuditLog;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PerkembanganAction
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'guru_id' => 'nullable|exists:gurus,id',
            'tanggal' => 'required|date',
            'aspek_perkembangan' => 'required|string|max:100',
            'catatan' => 'required|string',
            'rekomendasi' => 'nullable|string',
            'status_bagikan' => 'nullable|in:sudah_dibagikan,draft,belum_dibagikan',
        ]);

        $siswa = Siswa::with('kelasModel')->findOrFail($validated['siswa_id']);
        $user = Auth::user();
        if ($user && !$user->isAdmin()) {
            $waliKelasId = $siswa->kelasModel?->wali_kelas_id;
            if ($waliKelasId && $user->guru && (int) $waliKelasId !== (int) $user->guru->id) {
                abort(403, 'Anda hanya dapat mencatat perkembangan santri pada kelas yang Anda ampu.');
            }
        }

        if (empty($validated['guru_id'])) {
            $currentGuru = Auth::user()->guru;
            $validated['guru_id'] = $currentGuru ? $currentGuru->id : null;
        }

        $validated['status_bagikan'] = $request->input('status_bagikan', 'sudah_dibagikan');
        $sk = \App\Models\SiswaKelas::where('siswa_id', $validated['siswa_id'])->where('status', 'aktif')->latest()->first();
        $validated['siswa_kelas_id'] = $sk?->id;

        $perkembangan = PerkembanganSiswa::create($validated);

        AuditLog::log('create', 'perkembangan_siswas', $perkembangan->id, "Catat perkembangan aspek {$validated['aspek_perkembangan']} santri ID {$validated['siswa_id']}");

        if ($validated['status_bagikan'] === 'sudah_dibagikan') {
            $siswa = Siswa::with('walis')->find($validated['siswa_id']);
            if ($siswa && $siswa->walis->isNotEmpty()) {
                $guruNama = Auth::user()->name;
                foreach ($siswa->walis as $wali) {
                    Notifikasi::create([
                        'user_id' => Auth::id(),
                        'wali_murid_id' => $wali->id,
                        'judul' => 'Observasi Perkembangan: ' . $siswa->nama_lengkap,
                        'isi' => 'Ustadzah ' . $guruNama . ' telah mencatat hasil observasi perkembangan aspek ' . $validated['aspek_perkembangan'] . ' untuk ananda ' . $siswa->nama_lengkap . '.',
                        'tipe' => 'perkembangan',
                        'link_url' => route('wali.perkembangan', ['id' => $siswa->id]),
                        'dibaca_pada' => null,
                    ]);
                }
            }
        }

        return redirect()->route('perkembangan.index')
            ->with('success', 'Catatan observasi perkembangan siswa berhasil disimpan!');
    }

    public function update(Request $request, PerkembanganSiswa $perkembangan)
    {
        $user = Auth::user();
        if ($user && !$user->isAdmin()) {
            $waliKelasId = $perkembangan->siswa?->kelasModel?->wali_kelas_id;
            if ($waliKelasId && $user->guru && (int) $waliKelasId !== (int) $user->guru->id) {
                abort(403, 'Anda hanya dapat memperbarui catatan perkembangan santri pada kelas yang Anda ampu.');
            }
        }

        $validated = $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'guru_id' => 'nullable|exists:gurus,id',
            'tanggal' => 'required|date',
            'aspek_perkembangan' => 'required|string|max:100',
            'catatan' => 'required|string',
            'rekomendasi' => 'nullable|string',
            'status_bagikan' => 'nullable|in:sudah_dibagikan,draft,belum_dibagikan',
        ]);

        if ($request->filled('status_bagikan')) {
            $validated['status_bagikan'] = $request->status_bagikan;
        }

        $perkembangan->update($validated);

        AuditLog::log('update', 'perkembangan_siswas', $perkembangan->id, "Perbarui catatan observasi perkembangan santri ID {$perkembangan->siswa_id}");

        return redirect()->route('perkembangan.index')
            ->with('success', 'Catatan observasi perkembangan siswa berhasil diperbarui!');
    }

    public function destroy(PerkembanganSiswa $perkembangan)
    {
        $user = Auth::user();
        if ($user && !$user->isAdmin()) {
            $waliKelasId = $perkembangan->siswa?->kelasModel?->wali_kelas_id;
            if ($waliKelasId && $user->guru && (int) $waliKelasId !== (int) $user->guru->id) {
                abort(403, 'Anda hanya dapat menghapus catatan perkembangan santri pada kelas yang Anda ampu.');
            }
        }

        $id = $perkembangan->id;
        $siswaId = $perkembangan->siswa_id;
        $perkembangan->delete();

        AuditLog::log('delete', 'perkembangan_siswas', $id, "Hapus catatan observasi perkembangan santri ID {$siswaId}");

        return redirect()->route('perkembangan.index')
            ->with('success', 'Catatan observasi perkembangan siswa berhasil dihapus.');
    }
}
