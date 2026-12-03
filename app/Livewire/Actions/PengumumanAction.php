<?php

namespace App\Livewire\Actions;

use App\Models\AuditLog;
use App\Models\Pengumuman;
use App\Services\PengumumanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengumumanAction
{
    public function store(Request $request, PengumumanService $service)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'tanggal_publish' => 'required|date',
            'tanggal_kegiatan' => 'nullable|date',
            'waktu_kegiatan' => 'nullable|string|max:50',
            'tempat_kegiatan' => 'nullable|string|max:255',
            'kategori' => 'required|string',
            'target' => 'nullable|string|in:Semua,semua,Semua Kelas,semua kelas,Wali Murid,wali murid,Kelas,kelas',
            'tahun_ajaran_id' => 'nullable|exists:tahun_ajarans,id',
            'kelas_id' => 'nullable|exists:kelas,id',
            'selected_kelas_ids' => 'nullable|array',
            'is_active' => 'boolean',
            'status' => 'nullable|string|in:draft,published',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $user = Auth::user();
        $rawTarget = $request->input('target', 'Semua');
        $target = match (strtolower(trim($rawTarget ?: 'Semua'))) {
            'semua' => 'Semua',
            'semua kelas' => 'Semua Kelas',
            'wali murid' => 'Wali Murid',
            'kelas' => 'Kelas',
            default => 'Semua',
        };
        $status = $request->input('status', 'published');

        if ($target === 'Kelas' && !$user->isAdmin()) {
            $idsToCheck = array_filter(array_unique(array_merge(
                $request->filled('kelas_id') ? [(int) $request->input('kelas_id')] : [],
                array_map('intval', (array) $request->input('selected_kelas_ids', []))
            )));

            foreach ($idsToCheck as $checkId) {
                if (!$service->canTargetClass((int) $checkId, $user)) {
                    abort(403, 'Anda tidak berwenang mengirimkan pengumuman ke kelas tersebut.');
                }
            }
        }

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('pengumuman', 'public');
        }

        $pengumuman = Pengumuman::create([
            'user_id' => Auth::id(),
            'judul' => $validated['judul'],
            'kategori' => $validated['kategori'],
            'target' => $target,
            'kelas_id' => $validated['kelas_id'] ?? null,
            'tahun_ajaran_id' => in_array($target, ['Semua Kelas', 'Kelas']) ? ($validated['tahun_ajaran_id'] ?? null) : null,
            'tanggal_publish' => $validated['tanggal_publish'],
            'tanggal_kegiatan' => $validated['tanggal_kegiatan'] ?? null,
            'waktu_kegiatan' => $validated['waktu_kegiatan'] ?? null,
            'tempat_kegiatan' => $validated['tempat_kegiatan'] ?? null,
            'isi' => $validated['isi'],
            'lampiran' => $lampiranPath,
            'status' => $status,
            'is_active' => $status === 'published',
        ]);

        if ($request->has('selected_kelas_ids')) {
            $pengumuman->kelasTargets()->sync($request->input('selected_kelas_ids'));
        } elseif (!empty($validated['kelas_id'])) {
            $pengumuman->kelasTargets()->sync([$validated['kelas_id']]);
        }

        AuditLog::log('create', 'pengumumans', $pengumuman->id, "Membuat pengumuman: {$pengumuman->judul}");

        if ($status === 'published') {
            $service->publishAndNotify($pengumuman);
        }

        return redirect()->route('pengumuman.index')->with('success', 'Pengumuman sekolah berhasil dipublikasikan dan dinotifikasikan ke wali santri!');
    }

    public function update(Request $request, Pengumuman $pengumuman, \App\Services\PengumumanService $service)
    {
        $user = Auth::user();
        if (!$user->isAdmin() && $pengumuman->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses mengedit pengumuman ini.');
        }

        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'tanggal_publish' => 'required|date',
            'tanggal_kegiatan' => 'nullable|date',
            'waktu_kegiatan' => 'nullable|string|max:50',
            'tempat_kegiatan' => 'nullable|string|max:255',
            'kategori' => 'required|string',
            'target' => 'nullable|string|in:Semua,semua,Semua Kelas,semua kelas,Wali Murid,wali murid,Kelas,kelas',
            'tahun_ajaran_id' => 'nullable|exists:tahun_ajarans,id',
            'kelas_id' => 'nullable|exists:kelas,id',
            'selected_kelas_ids' => 'nullable|array',
            'selected_kelas_ids.*' => 'integer|exists:kelas,id',
            'status' => 'nullable|string|in:draft,published',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $effectiveTarget = $validated['target'] ?? $pengumuman->target;
        $normalizedTarget = strtolower(trim((string) $effectiveTarget));
        if ($normalizedTarget === 'kelas' && !$user->isAdmin()) {
            $idsToCheck = array_filter(array_unique(array_merge(
                !empty($validated['kelas_id']) ? [(int) $validated['kelas_id']] : ($pengumuman->kelas_id ? [(int) $pengumuman->kelas_id] : []),
                array_map('intval', (array) $request->input('selected_kelas_ids', []))
            )));

            foreach ($idsToCheck as $checkId) {
                if (!$service->canTargetClass((int) $checkId, $user)) {
                    abort(403, 'Anda tidak berwenang mengirimkan pengumuman ke kelas tersebut.');
                }
            }
        }

        $lampiranPath = $pengumuman->lampiran;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('pengumuman', 'public');
        }

        $status = $validated['status'] ?? $pengumuman->status ?? 'published';

        $pengumuman->update([
            'judul' => $validated['judul'],
            'isi' => $validated['isi'],
            'tanggal_publish' => $validated['tanggal_publish'],
            'tanggal_kegiatan' => $validated['tanggal_kegiatan'] ?? null,
            'waktu_kegiatan' => $validated['waktu_kegiatan'] ?? null,
            'tempat_kegiatan' => $validated['tempat_kegiatan'] ?? null,
            'kategori' => $validated['kategori'],
            'target' => $validated['target'] ?? $pengumuman->target,
            'kelas_id' => $validated['kelas_id'] ?? $pengumuman->kelas_id,
            'tahun_ajaran_id' => $validated['tahun_ajaran_id'] ?? $pengumuman->tahun_ajaran_id,
            'lampiran' => $lampiranPath,
            'status' => $status,
            'is_active' => $status === 'published',
        ]);

        if ($request->has('selected_kelas_ids')) {
            $pengumuman->kelasTargets()->sync($request->input('selected_kelas_ids'));
        }

        AuditLog::log('update', 'pengumumans', $pengumuman->id, "Memperbarui pengumuman: {$pengumuman->judul}");

        return redirect()->route('pengumuman.index')->with('success', 'Pengumuman sekolah berhasil diperbarui!');
    }

    public function destroy(Pengumuman $pengumuman)
    {
        $user = Auth::user();
        if (!$user->isAdmin() && $pengumuman->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses menghapus pengumuman ini.');
        }

        $judul = $pengumuman->judul;
        $id = $pengumuman->id;
        $pengumuman->delete();

        AuditLog::log('delete', 'pengumumans', $id, "Menghapus pengumuman: {$judul}");

        return redirect()->route('pengumuman.index')->with('success', "Pengumuman {$judul} berhasil dihapus.");
    }
}
