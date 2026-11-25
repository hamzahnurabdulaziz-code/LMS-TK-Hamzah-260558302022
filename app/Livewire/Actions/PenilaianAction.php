<?php

namespace App\Livewire\Actions;

use App\Models\PenilaianSiswa;
use App\Models\Kegiatan;
use App\Models\SiswaKelas;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;

class PenilaianAction
{
    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru() || !$user->guru) {
            abort(403, 'Hanya Tenaga Pendidik / Guru yang berwenang memberikan penilaian santri.');
        }
        Gate::authorize('create', PenilaianSiswa::class);

        $validated = $request->validate([
            'kegiatan_id' => 'required|exists:kegiatans,id',
            'tanggal_penilaian' => 'required|date',
            'status' => 'nullable|in:draft,final',
            'penilaian' => 'required|array',
            'penilaian.*.skala' => 'nullable|in:BB,MB,BSH,BSB',
            'penilaian.*.catatan' => 'nullable|string|max:1000',
        ]);

        $kegiatan = Kegiatan::with('kelas')->findOrFail($validated['kegiatan_id']);
        $guru = $user->guru;

        if ($kegiatan->kelas && $kegiatan->kelas->wali_kelas_id !== $guru->id && $kegiatan->guru_id !== $guru->id) {
            abort(403, 'Anda tidak memiliki kewenangan menilai siswa pada kelas/kegiatan ini.');
        }

        $tanggal = $validated['tanggal_penilaian'];
        $status = $validated['status'] ?? 'final';
        $savedCount = 0;

        DB::transaction(function () use ($validated, $kegiatan, $guru, $tanggal, $status, &$savedCount) {
            foreach ($validated['penilaian'] as $siswaId => $data) {
                $skala = $data['skala'] ?? null;
                $catatan = !empty($data['catatan']) ? trim($data['catatan']) : null;

                if (empty($skala)) {
                    continue;
                }

                $sk = SiswaKelas::where('siswa_id', $siswaId)->where('status', 'aktif')->latest()->first();

                $existing = PenilaianSiswa::where('siswa_id', $siswaId)
                    ->where('kegiatan_id', $kegiatan->id)
                    ->whereDate('tanggal_penilaian', $tanggal)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'guru_id' => $guru->id,
                        'siswa_kelas_id' => $sk?->id ?? $existing->siswa_kelas_id,
                        'skala_capaian' => $skala,
                        'catatan_guru' => $catatan,
                        'status' => $status,
                    ]);
                } else {
                    PenilaianSiswa::create([
                        'siswa_id' => $siswaId,
                        'kegiatan_id' => $kegiatan->id,
                        'guru_id' => $guru->id,
                        'siswa_kelas_id' => $sk?->id,
                        'tanggal_penilaian' => $tanggal,
                        'skala_capaian' => $skala,
                        'catatan_guru' => $catatan,
                        'status' => $status,
                    ]);
                }

                $savedCount++;
            }
        });

        AuditLog::log('update', 'penilaian_siswas', $kegiatan->id, "Guru {$guru->nama_lengkap} menyimpan penilaian kegiatan '{$kegiatan->nama_kegiatan}' tanggal {$tanggal} ({$savedCount} siswa dinilai)");

        return redirect()->back()->with('success', "Alhamdulillah, berhasil menyimpan penilaian untuk {$savedCount} santri!");
    }

    public function update(Request $request, PenilaianSiswa $penilaian)
    {
        Gate::authorize('update', $penilaian);

        $validated = $request->validate([
            'skala_capaian' => 'required|in:BB,MB,BSH,BSB',
            'catatan_guru' => 'nullable|string|max:1000',
            'tanggal_penilaian' => 'required|date',
            'status' => 'required|in:draft,final',
        ]);

        $penilaian->update($validated);
        AuditLog::log('update', 'penilaian_siswas', $penilaian->id, "Mengoreksi penilaian santri {$penilaian->siswa?->nama_lengkap}");

        return redirect()->route('penilaian.riwayat', ['siswa_id' => $penilaian->siswa_id])
            ->with('success', 'Penilaian perkembangan santri berhasil diperbarui!');
    }

    public function destroy(PenilaianSiswa $penilaian)
    {
        Gate::authorize('delete', $penilaian);

        $siswaNama = $penilaian->siswa?->nama_lengkap;
        $penilaian->delete();

        AuditLog::log('delete', 'penilaian_siswas', null, "Menghapus catatan penilaian santri {$siswaNama}");

        return redirect()->back()->with('success', 'Catatan observasi penilaian berhasil dihapus.');
    }
}
