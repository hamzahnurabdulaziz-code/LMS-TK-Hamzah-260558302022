<?php

namespace App\Livewire\Actions;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class KelasAction
{
    public function store(Request $request)
    {
        Gate::authorize('create', Kelas::class);

        $validated = $request->validate([
            'nama_kelas' => 'required|string|max:100',
            'tahun_ajaran_id' => 'nullable|exists:tahun_ajarans,id',
            'tahun_ajaran' => 'nullable|string|max:60',
            'wali_kelas_id' => 'nullable|exists:gurus,id',
            'deskripsi' => 'nullable|string',
        ]);

        if (!empty($validated['tahun_ajaran_id'])) {
            $ta = TahunAjaran::find($validated['tahun_ajaran_id']);
            $validated['tahun_ajaran'] = $ta?->nama ?? $validated['tahun_ajaran'];
        } elseif (empty($validated['tahun_ajaran'])) {
            $taAktif = TahunAjaran::active() ?? TahunAjaran::latest()->first();
            $validated['tahun_ajaran_id'] = $taAktif?->id;
            $validated['tahun_ajaran'] = $taAktif?->nama ?? '2026/2027';
        }

        $kelas = Kelas::create($validated);
        AuditLog::log('create', 'kelas', $kelas->id, "Menambahkan kelas baru: {$kelas->nama_kelas}");

        return redirect()->route('kelas.index')->with('success', 'Rombongan belajar/kelas berhasil ditambahkan!');
    }

    public function update(Request $request, Kelas $kela)
    {
        Gate::authorize('update', $kela);

        $validated = $request->validate([
            'nama_kelas' => 'required|string|max:100',
            'tahun_ajaran_id' => 'nullable|exists:tahun_ajarans,id',
            'tahun_ajaran' => 'nullable|string|max:60',
            'wali_kelas_id' => 'nullable|exists:gurus,id',
            'deskripsi' => 'nullable|string',
        ]);

        if (!empty($validated['tahun_ajaran_id'])) {
            $ta = TahunAjaran::find($validated['tahun_ajaran_id']);
            $validated['tahun_ajaran'] = $ta?->nama ?? $validated['tahun_ajaran'];
        }

        $kela->update($validated);
        AuditLog::log('update', 'kelas', $kela->id, "Memperbarui kelas: {$kela->nama_kelas}");

        return redirect()->route('kelas.index')->with('success', 'Data kelas berhasil diperbarui!');
    }

    public function destroy(Kelas $kela)
    {
        Gate::authorize('delete', $kela);

        if (
            $kela->siswas()->exists()
            || $kela->siswaKelas()->exists()
            || $kela->kegiatans()->exists()
            || \App\Models\RaporSiswa::where('kelas_id', $kela->id)->exists()
        ) {
            return redirect()->route('kelas.index')->with('error', "Kelas {$kela->nama_kelas} memiliki riwayat santri, presensi, rapor, atau penilaian aktif sehingga tidak boleh dihapus secara permanen.");
        }

        $nama = $kela->nama_kelas;
        $kela->delete();
        AuditLog::log('delete', 'kelas', null, "Menghapus kelas: {$nama}");

        return redirect()->route('kelas.index')->with('success', 'Data kelas berhasil dihapus.');
    }
}
