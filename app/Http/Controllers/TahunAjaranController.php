<?php

namespace App\Http\Controllers;

use App\Models\TahunAjaran;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TahunAjaranController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', TahunAjaran::class);
        $tahunAjarans = TahunAjaran::withCount(['kelas', 'siswaKelas'])->orderByDesc('nama')->get();
        return view('tahun-ajaran.index', compact('tahunAjarans'));
    }

    public function create()
    {
        Gate::authorize('create', TahunAjaran::class);
        return view('tahun-ajaran.create');
    }

    public function store(Request $request)
    {
        Gate::authorize('create', TahunAjaran::class);

        $validated = $request->validate([
            'nama' => 'required|string|max:20|unique:tahun_ajarans,nama',
            'status' => 'required|in:aktif,arsip,mendatang',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
        ]);

        if ($validated['status'] === 'aktif') {
            TahunAjaran::where('status', 'aktif')->update(['status' => 'arsip']);
        }

        $ta = TahunAjaran::create($validated);
        AuditLog::log('create', 'tahun_ajarans', $ta->id, "Menambahkan tahun ajaran baru: {$ta->nama}");

        return redirect()->route('tahun-ajaran.index')->with('success', "Tahun ajaran {$ta->nama} berhasil ditambahkan!");
    }

    public function edit(TahunAjaran $tahunAjaran)
    {
        Gate::authorize('update', $tahunAjaran);
        return view('tahun-ajaran.edit', compact('tahunAjaran'));
    }

    public function update(Request $request, TahunAjaran $tahunAjaran)
    {
        Gate::authorize('update', $tahunAjaran);

        $validated = $request->validate([
            'nama' => 'required|string|max:20|unique:tahun_ajarans,nama,' . $tahunAjaran->id,
            'status' => 'required|in:aktif,arsip,mendatang',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
        ]);

        if ($validated['status'] === 'aktif' && $tahunAjaran->status !== 'aktif') {
            TahunAjaran::where('id', '!=', $tahunAjaran->id)->where('status', 'aktif')->update(['status' => 'arsip']);
        }

        $tahunAjaran->update($validated);
        AuditLog::log('update', 'tahun_ajarans', $tahunAjaran->id, "Memperbarui tahun ajaran: {$tahunAjaran->nama}");

        return redirect()->route('tahun-ajaran.index')->with('success', "Tahun ajaran {$tahunAjaran->nama} berhasil diperbarui!");
    }

    public function activate(TahunAjaran $tahunAjaran)
    {
        Gate::authorize('update', $tahunAjaran);

        TahunAjaran::where('id', '!=', $tahunAjaran->id)->where('status', 'aktif')->update(['status' => 'arsip']);
        $tahunAjaran->update(['status' => 'aktif']);

        AuditLog::log('update', 'tahun_ajarans', $tahunAjaran->id, "Mengaktifkan tahun ajaran: {$tahunAjaran->nama}");

        return redirect()->route('tahun-ajaran.index')->with('success', "Tahun ajaran {$tahunAjaran->nama} kini menjadi tahun ajaran aktif!");
    }

    public function destroy(TahunAjaran $tahunAjaran)
    {
        Gate::authorize('delete', $tahunAjaran);

        if ($tahunAjaran->kelas()->exists() || $tahunAjaran->siswaKelas()->exists()) {
            return redirect()->route('tahun-ajaran.index')->with('error', "Tahun ajaran {$tahunAjaran->nama} tidak dapat dihapus karena memiliki data kelas atau riwayat santri aktif.");
        }

        $nama = $tahunAjaran->nama;
        $tahunAjaran->delete();
        AuditLog::log('delete', 'tahun_ajarans', null, "Menghapus tahun ajaran: {$nama}");

        return redirect()->route('tahun-ajaran.index')->with('success', "Tahun ajaran {$nama} berhasil dihapus.");
    }
}
