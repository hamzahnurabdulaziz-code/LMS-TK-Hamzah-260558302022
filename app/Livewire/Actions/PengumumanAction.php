<?php

namespace App\Livewire\Actions;

use App\Models\AuditLog;
use App\Models\Pengumuman;
use App\Services\PengumumanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
            'selected_kelas_ids.*' => 'integer|exists:kelas,id',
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

        try {
            $pengumuman = DB::transaction(function () use ($validated, $target, $status, $lampiranPath, $request) {
                $item = Pengumuman::create([
                    'user_id' => Auth::id(),
                    'judul' => $validated['judul'],
                    'kategori' => $validated['kategori'],
                    'target' => $target,
                    'kelas_id' => $target === 'Kelas' ? ($validated['kelas_id'] ?? null) : null,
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

                if ($target === 'Kelas') {
                    if ($request->has('selected_kelas_ids')) {
                        $item->kelasTargets()->sync($request->input('selected_kelas_ids'));
                    } elseif (!empty($validated['kelas_id'])) {
                        $item->kelasTargets()->sync([$validated['kelas_id']]);
                    }
                }

                AuditLog::log('create', 'pengumumans', $item->id, "Membuat pengumuman: {$item->judul}");

                return $item;
            });

            if ($status === 'published') {
                $service->publishAndNotify($pengumuman);
            }
        } catch (\Throwable $e) {
            if ($lampiranPath && Storage::disk('public')->exists($lampiranPath)) {
                Storage::disk('public')->delete($lampiranPath);
            }
            throw $e;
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

        $rawTarget = $validated['target'] ?? $pengumuman->target ?? 'Semua';
        $target = match (strtolower(trim((string) $rawTarget))) {
            'semua' => 'Semua',
            'semua kelas' => 'Semua Kelas',
            'wali murid' => 'Wali Murid',
            'kelas' => 'Kelas',
            default => 'Semua',
        };
        if ($target === 'Kelas' && !$user->isAdmin()) {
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

        $oldLampiran = $pengumuman->lampiran;
        $newLampiran = null;
        $lampiranPath = $oldLampiran;
        if ($request->hasFile('lampiran')) {
            $newLampiran = $request->file('lampiran')->store('pengumuman', 'public');
            $lampiranPath = $newLampiran;
        }

        $wasDraft = ($pengumuman->status ?? 'published') === 'draft';
        $status = $validated['status'] ?? $pengumuman->status ?? 'published';

        try {
            DB::transaction(function () use ($pengumuman, $validated, $target, $lampiranPath, $status, $request, $service, $oldLampiran, $newLampiran) {
                $pengumuman->update([
                    'judul' => $validated['judul'],
                    'isi' => $validated['isi'],
                    'tanggal_publish' => $validated['tanggal_publish'],
                    'tanggal_kegiatan' => $validated['tanggal_kegiatan'] ?? null,
                    'waktu_kegiatan' => $validated['waktu_kegiatan'] ?? null,
                    'tempat_kegiatan' => $validated['tempat_kegiatan'] ?? null,
                    'kategori' => $validated['kategori'],
                    'target' => $target,
                    'kelas_id' => $target === 'Kelas' ? ($validated['kelas_id'] ?? $pengumuman->kelas_id) : null,
                    'tahun_ajaran_id' => in_array($target, ['Semua Kelas', 'Kelas']) ? ($validated['tahun_ajaran_id'] ?? $pengumuman->tahun_ajaran_id) : null,
                    'lampiran' => $lampiranPath,
                    'status' => $status,
                    'is_active' => $status === 'published',
                ]);

                if ($target !== 'Kelas') {
                    $pengumuman->kelasTargets()->sync([]);
                } elseif ($request->has('selected_kelas_ids')) {
                    $pengumuman->kelasTargets()->sync($request->input('selected_kelas_ids'));
                } elseif (!empty($validated['kelas_id'])) {
                    $pengumuman->kelasTargets()->sync([$validated['kelas_id']]);
                }

                AuditLog::log('update', 'pengumumans', $pengumuman->id, "Memperbarui pengumuman: {$pengumuman->judul}");

                if ($newLampiran && $oldLampiran && $oldLampiran !== $newLampiran) {
                    $service->deleteAttachmentAfterCommit($oldLampiran, $pengumuman->id);
                }
            });
        } catch (\Throwable $e) {
            if ($newLampiran && Storage::disk('public')->exists($newLampiran)) {
                Storage::disk('public')->delete($newLampiran);
            }
            throw $e;
        }

        if ($wasDraft && $status === 'published') {
            $service->publishAndNotify($pengumuman->fresh());
        }

        return redirect()->route('pengumuman.index')->with('success', 'Pengumuman sekolah berhasil diperbarui!');
    }

    public function destroy(Pengumuman $pengumuman, PengumumanService $service)
    {
        $user = Auth::user();
        if (!$user->isAdmin() && $pengumuman->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses menghapus pengumuman ini.');
        }

        $judul = $pengumuman->judul;
        $id = $pengumuman->id;
        $oldLampiran = $pengumuman->lampiran;

        DB::transaction(function () use ($pengumuman, $service, $id, $judul, $oldLampiran) {
            $pengumuman->delete();
            AuditLog::log('delete', 'pengumumans', $id, "Menghapus pengumuman: {$judul}");
            $service->deleteAttachmentAfterCommit($oldLampiran, $id);
        });

        return redirect()->route('pengumuman.index')->with('success', "Pengumuman {$judul} berhasil dihapus.");
    }
}
