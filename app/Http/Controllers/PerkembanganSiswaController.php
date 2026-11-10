<?php

namespace App\Http\Controllers;

use App\Models\PerkembanganSiswa;
use App\Models\Siswa;
use App\Models\Guru;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PerkembanganSiswaController extends Controller
{
    public function index(Request $request)
    {
        $query = PerkembanganSiswa::with(['siswa.kelasModel', 'guru']);

        if ($request->filled('siswa_id')) {
            $query->where('siswa_id', $request->siswa_id);
        }

        if ($request->filled('kelas_id')) {
            $query->whereHas('siswa', function ($q) use ($request) {
                $q->where('kelas_id', $request->kelas_id);
            });
        }

        if ($request->filled('aspek')) {
            $query->where('aspek_perkembangan', $request->aspek);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('siswa', function ($qs) use ($search) {
                    $qs->where('nama_lengkap', 'like', "%{$search}%")
                       ->orWhere('nis', 'like', "%{$search}%");
                })->orWhere('catatan', 'like', "%{$search}%")
                  ->orWhere('aspek_perkembangan', 'like', "%{$search}%");
            });
        }

        $perkembangans = $query->latest('tanggal')->paginate(10)->withQueryString();
        $siswas = Siswa::orderBy('nama_lengkap')->get();
        $kelas = Kelas::orderBy('nama_kelas')->get();

        $aspekList = [
            'Nilai Agama & Moral',
            'Fisik & Motorik',
            'Kognitif & Logika',
            'Bahasa & Literasi',
            'Sosial Emosional & Kemandirian',
            'Seni & Kreativitas',
        ];

        return view('perkembangan.index', compact('perkembangans', 'siswas', 'kelas', 'aspekList'));
    }

    public function create(Request $request)
    {
        $siswas = Siswa::orderBy('nama_lengkap')->get();
        $gurus = Guru::where('is_active', true)->orderBy('nama_lengkap')->get();
        $selectedSiswaId = $request->query('siswa_id');

        $aspekList = [
            'Nilai Agama & Moral',
            'Fisik & Motorik',
            'Kognitif & Logika',
            'Bahasa & Literasi',
            'Sosial Emosional & Kemandirian',
            'Seni & Kreativitas',
        ];

        return view('perkembangan.create', compact('siswas', 'gurus', 'selectedSiswaId', 'aspekList'));
    }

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

        if (empty($validated['guru_id'])) {
            $currentGuru = Auth::user()->guru;
            $validated['guru_id'] = $currentGuru ? $currentGuru->id : null;
        }

        $validated['status_bagikan'] = $request->input('status_bagikan', 'sudah_dibagikan');
        $sk = \App\Models\SiswaKelas::where('siswa_id', $validated['siswa_id'])->where('status', 'aktif')->latest()->first();
        $validated['siswa_kelas_id'] = $sk?->id;

        $perkembangan = PerkembanganSiswa::create($validated);

        \App\Models\AuditLog::log('create', 'perkembangan_siswas', $perkembangan->id, "Catat perkembangan aspek {$validated['aspek_perkembangan']} santri ID {$validated['siswa_id']}");

        // Notifikasi otomatis ke orang tua santri HANYA jika status_bagikan adalah sudah_dibagikan
        if ($validated['status_bagikan'] === 'sudah_dibagikan') {
            $siswa = Siswa::with('walis')->find($validated['siswa_id']);
            if ($siswa && $siswa->walis->isNotEmpty()) {
                $guruNama = Auth::user()->name;
                foreach ($siswa->walis as $wali) {
                    \App\Models\Notifikasi::create([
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

    public function show(PerkembanganSiswa $perkembangan)
    {
        $perkembangan->load(['siswa.kelasModel', 'guru']);
        return view('perkembangan.show', compact('perkembangan'));
    }

    public function edit(PerkembanganSiswa $perkembangan)
    {
        $siswas = Siswa::orderBy('nama_lengkap')->get();
        $gurus = Guru::where('is_active', true)->orderBy('nama_lengkap')->get();

        $aspekList = [
            'Nilai Agama & Moral',
            'Fisik & Motorik',
            'Kognitif & Logika',
            'Bahasa & Literasi',
            'Sosial Emosional & Kemandirian',
            'Seni & Kreativitas',
        ];

        return view('perkembangan.edit', compact('perkembangan', 'siswas', 'gurus', 'aspekList'));
    }

    public function update(Request $request, PerkembanganSiswa $perkembangan)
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

        if ($request->filled('status_bagikan')) {
            $validated['status_bagikan'] = $request->status_bagikan;
        }

        $perkembangan->update($validated);

        \App\Models\AuditLog::log('update', 'perkembangan_siswas', $perkembangan->id, "Perbarui catatan observasi perkembangan santri ID {$perkembangan->siswa_id}");

        return redirect()->route('perkembangan.index')
            ->with('success', 'Catatan observasi perkembangan siswa berhasil diperbarui!');
    }

    public function destroy(PerkembanganSiswa $perkembangan)
    {
        $id = $perkembangan->id;
        $siswaId = $perkembangan->siswa_id;
        $perkembangan->delete();

        \App\Models\AuditLog::log('delete', 'perkembangan_siswas', $id, "Hapus catatan observasi perkembangan santri ID {$siswaId}");

        return redirect()->route('perkembangan.index')
            ->with('success', 'Catatan observasi perkembangan siswa berhasil dihapus.');
    }
}
