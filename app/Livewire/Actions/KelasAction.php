<?php

namespace App\Livewire\Actions;

use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class KelasAction
{
    public function store(Request $request)
    {
        Gate::authorize('create', Kelas::class);

        $validated = $request->validate([
            'nama_kelas' => 'required|string|max:100',
            'tingkat' => ['nullable', 'string', 'max:30', Rule::in(Kelas::allowedLevels())],
            'kapasitas' => 'nullable|integer|min:1|max:100',
            'status' => 'nullable|string|in:aktif,nonaktif',
            'tahun_ajaran_id' => 'nullable|exists:tahun_ajarans,id',
            'tahun_ajaran' => 'nullable|string|max:60',
            'wali_kelas_id' => 'nullable|exists:gurus,id',
            'deskripsi' => 'nullable|string|max:500',
        ]);

        if (!empty($validated['wali_kelas_id'])) {
            $guru = Guru::findOrFail((int) $validated['wali_kelas_id']);
            if (!$guru->isActive()) {
                return redirect()->back()->withErrors(['wali_kelas_id' => 'Wali kelas harus berstatus Aktif.'])->withInput();
            }
        }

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

    public function update(Request $request, Kelas $kelas)
    {
        Gate::authorize('update', $kelas);

        $validated = $request->validate([
            'nama_kelas' => 'required|string|max:100',
            'tingkat' => ['nullable', 'string', 'max:30', Rule::in(Kelas::allowedLevels())],
            'kapasitas' => 'nullable|integer|min:1|max:100',
            'status' => 'nullable|string|in:aktif,nonaktif',
            'tahun_ajaran_id' => 'nullable|exists:tahun_ajarans,id',
            'tahun_ajaran' => 'nullable|string|max:60',
            'wali_kelas_id' => 'nullable|exists:gurus,id',
            'deskripsi' => 'nullable|string|max:500',
        ]);

        if (!empty($validated['wali_kelas_id'])) {
            $guru = Guru::findOrFail((int) $validated['wali_kelas_id']);
            if (!$guru->isActive()) {
                return redirect()->back()->withErrors(['wali_kelas_id' => 'Wali kelas harus berstatus Aktif.'])->withInput();
            }
        }

        if (!empty($validated['tahun_ajaran_id'])) {
            $ta = TahunAjaran::find($validated['tahun_ajaran_id']);
            $validated['tahun_ajaran'] = $ta?->nama ?? $validated['tahun_ajaran'];
        }

        $kelas->update($validated);
        AuditLog::log('update', 'kelas', $kelas->id, "Memperbarui kelas: {$kelas->nama_kelas}");

        return redirect()->route('kelas.index')->with('success', 'Data kelas berhasil diperbarui!');
    }

    public function destroy(Kelas $kelas)
    {
        Gate::authorize('delete', $kelas);

        $safetyCheck = $kelas->checkSafeDeletion();
        if (!$safetyCheck['can_delete']) {
            return redirect()->route('kelas.index')->with('error', "Kelas {$kelas->nama_kelas} tidak boleh dihapus: " . implode(' ', $safetyCheck['reasons']));
        }

        try {
            $nama = $kelas->nama_kelas;
            DB::transaction(function () use ($kelas, $nama) {
                $kelas->delete();
                AuditLog::log('delete', 'kelas', null, "Menghapus kelas: {$nama}");
            });
        } catch (\Throwable $e) {
            return redirect()->route('kelas.index')->with('error', "Gagal menghapus kelas {$kelas->nama_kelas} karena masih terhubung dengan data lain.");
        }

        return redirect()->route('kelas.index')->with('success', 'Data kelas berhasil dihapus.');
    }
}
