<?php

namespace App\Http\Controllers;

use App\Models\PenilaianSiswa;
use App\Models\Kegiatan;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PenilaianController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', PenilaianSiswa::class);

        $selectedKelasId = $request->input('kelas_id');
        $selectedKegiatanId = $request->input('kegiatan_id');
        $selectedTanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $selectedTahunAjaranId = $request->input('tahun_ajaran_id');
        $selectedSemester = $request->input('semester', '1');

        $kelasList = Kelas::orderBy('nama_kelas')->get();
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get();

        $kegiatanQuery = Kegiatan::where('status', 'aktif');
        if ($selectedKelasId) {
            $kegiatanQuery->where('kelas_id', $selectedKelasId);
        }
        $kegiatans = $kegiatanQuery->orderBy('nama_kegiatan')->get();

        // Ambil daftar siswa kelas terpilih
        $siswas = collect();
        $existingPenilaians = collect();
        $selectedKegiatan = null;

        if ($selectedKegiatanId) {
            $selectedKegiatan = Kegiatan::with('kategori', 'kelas')->find($selectedKegiatanId);
            if ($selectedKegiatan) {
                $selectedKelasId = $selectedKegiatan->kelas_id;
            }
        }

        if ($selectedKelasId) {
            $siswas = Siswa::where('kelas_id', $selectedKelasId)
                ->orderBy('nama_lengkap')
                ->get();

            if ($selectedKegiatanId) {
                $existingPenilaians = PenilaianSiswa::where('kegiatan_id', $selectedKegiatanId)
                    ->whereDate('tanggal_penilaian', $selectedTanggal)
                    ->get()
                    ->keyBy('siswa_id');
            }
        }

        return view('penilaian.index', compact(
            'kelasList',
            'tahunAjarans',
            'kegiatans',
            'siswas',
            'existingPenilaians',
            'selectedKegiatan',
            'selectedKelasId',
            'selectedKegiatanId',
            'selectedTanggal',
            'selectedTahunAjaranId',
            'selectedSemester'
        ));
    }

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
        $user = Auth::user();
        $guru = $user->guru;

        // Validasi kewenangan guru terhadap kelas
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
                    continue; // Jika belum dipilih, lewati
                }

                $sk = SiswaKelas::where('siswa_id', $siswaId)->where('status', 'aktif')->latest()->first();

                // Cari observasi pada tanggal dan kegiatan yang sama untuk siswa ini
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

    public function riwayat(Request $request)
    {
        Gate::authorize('viewAny', PenilaianSiswa::class);

        $selectedSiswaId = $request->input('siswa_id');
        $selectedKegiatanId = $request->input('kegiatan_id');
        $selectedKelasId = $request->input('kelas_id');
        $selectedTanggal = $request->input('tanggal');

        $kelasList = Kelas::orderBy('nama_kelas')->get();
        $siswas = Siswa::orderBy('nama_lengkap')->get();
        $kegiatans = Kegiatan::orderBy('nama_kegiatan')->get();

        $query = PenilaianSiswa::with(['siswa', 'kegiatan.kategori', 'guru', 'siswa.kelasModel']);

        if ($selectedSiswaId) {
            $query->where('siswa_id', $selectedSiswaId);
        }
        if ($selectedKegiatanId) {
            $query->where('kegiatan_id', $selectedKegiatanId);
        }
        if ($selectedKelasId) {
            $query->whereHas('siswa', function ($q) use ($selectedKelasId) {
                $q->where('kelas_id', $selectedKelasId);
            });
        }
        if ($selectedTanggal) {
            $query->whereDate('tanggal_penilaian', $selectedTanggal);
        }

        $penilaians = $query->orderByDesc('tanggal_penilaian')->paginate(20)->withQueryString();

        return view('penilaian.riwayat', compact(
            'penilaians',
            'kelasList',
            'siswas',
            'kegiatans',
            'selectedSiswaId',
            'selectedKegiatanId',
            'selectedKelasId',
            'selectedTanggal'
        ));
    }

    public function edit(PenilaianSiswa $penilaian)
    {
        Gate::authorize('update', $penilaian);
        $penilaian->load(['siswa', 'kegiatan', 'guru']);
        return view('penilaian.edit', compact('penilaian'));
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
