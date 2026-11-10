<?php

namespace App\Http\Controllers;

use App\Models\Kegiatan;
use App\Models\KategoriKegiatan;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class KegiatanController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Kegiatan::class);

        $selectedKelasId = $request->input('kelas_id');
        $selectedTahunAjaranId = $request->input('tahun_ajaran_id');
        $selectedSemester = $request->input('semester');
        $selectedKategoriId = $request->input('kategori_id');

        $kelasList = Kelas::orderBy('nama_kelas')->get();
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get();
        $kategoris = KategoriKegiatan::where('status', 'aktif')->orderBy('urutan')->get();

        $query = Kegiatan::with(['kategori', 'guru', 'kelas', 'tahunAjaran'])
            ->withCount('penilaians');

        if ($selectedKelasId) {
            $query->where('kelas_id', $selectedKelasId);
        }
        if ($selectedTahunAjaranId) {
            $query->where('tahun_ajaran_id', $selectedTahunAjaranId);
        }
        if ($selectedSemester) {
            $query->where('semester', $selectedSemester);
        }
        if ($selectedKategoriId) {
            $query->where('kategori_kegiatan_id', $selectedKategoriId);
        }

        $kegiatans = $query->latest()->get();

        return view('kegiatan.index', compact(
            'kegiatans',
            'kelasList',
            'tahunAjarans',
            'kategoris',
            'selectedKelasId',
            'selectedTahunAjaranId',
            'selectedSemester',
            'selectedKategoriId'
        ));
    }

    public function create()
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru() || !$user->guru) {
            abort(403, 'Hanya Tenaga Pendidik / Guru yang berwenang menambah kegiatan pembelajaran.');
        }
        Gate::authorize('create', Kegiatan::class);

        $kelasList = Kelas::orderBy('nama_kelas')->get();
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get();
        $kategoris = KategoriKegiatan::where('status', 'aktif')->orderBy('urutan')->get();
        $taAktif = TahunAjaran::active() ?? $tahunAjarans->first();

        return view('kegiatan.create', compact('kelasList', 'tahunAjarans', 'kategoris', 'taAktif'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru() || !$user->guru) {
            abort(403, 'Hanya Tenaga Pendidik / Guru yang berwenang menambah kegiatan pembelajaran.');
        }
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

        $guru = Auth::user()->guru;
        $validated['guru_id'] = $guru->id;

        $kegiatan = Kegiatan::create($validated);
        AuditLog::log('create', 'kegiatans', $kegiatan->id, "Guru {$guru->nama_lengkap} membuat kegiatan baru: {$kegiatan->nama_kegiatan}");

        return redirect()->route('kegiatan.index')->with('success', "Kegiatan/Pelajaran '{$kegiatan->nama_kegiatan}' berhasil ditambahkan!");
    }

    public function show(Kegiatan $kegiatan)
    {
        Gate::authorize('view', $kegiatan);
        $kegiatan->load(['kategori', 'guru', 'kelas', 'tahunAjaran', 'penilaians.siswa']);
        return view('kegiatan.show', compact('kegiatan'));
    }

    public function edit(Kegiatan $kegiatan)
    {
        Gate::authorize('update', $kegiatan);

        $kelasList = Kelas::orderBy('nama_kelas')->get();
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get();
        $kategoris = KategoriKegiatan::where('status', 'aktif')->orderBy('urutan')->get();

        return view('kegiatan.edit', compact('kegiatan', 'kelasList', 'tahunAjarans', 'kategoris'));
    }

    public function update(Request $request, Kegiatan $kegiatan)
    {
        Gate::authorize('update', $kegiatan);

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

        // Jika kegiatan memiliki riwayat nilai, jangan hapus permanen, nonaktifkan atau gunakan soft delete
        if ($kegiatan->penilaians()->exists()) {
            $kegiatan->update(['status' => 'nonaktif']);
            $kegiatan->delete(); // Soft delete: nilai dan riwayat tetap utuh di database
            AuditLog::log('delete', 'kegiatans', $kegiatan->id, "Mengarsipkan/menonaktifkan kegiatan berriwayat nilai: {$kegiatan->nama_kegiatan}");
            return redirect()->route('kegiatan.index')->with('success', "Kegiatan '{$kegiatan->nama_kegiatan}' memiliki riwayat penilaian siswa sehingga diarsipkan dan dinonaktifkan secara aman.");
        }

        $nama = $kegiatan->nama_kegiatan;
        $kegiatan->forceDelete();
        AuditLog::log('delete', 'kegiatans', null, "Menghapus kegiatan: {$nama}");

        return redirect()->route('kegiatan.index')->with('success', "Kegiatan '{$nama}' berhasil dihapus.");
    }
}
