<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengumumanController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Pengumuman::with('user');

        // Jika bukan admin, hanya tampilkan pengumuman aktif, terbit, dan sesuai target
        if ($user && !$user->isAdmin()) {
            $query->where('is_active', true)
                  ->where('status', 'published')
                  ->where('tanggal_publish', '<=', now()->toDateString());

            if ($user->isWaliMurid()) {
                $query->whereIn('target', ['Semua', 'Wali Murid']);
            } elseif ($user->isGuru()) {
                $query->whereIn('target', ['Semua', 'Guru']);
            }
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('isi', 'like', "%{$search}%");
            });
        }

        $pengumumans = $query->latest('tanggal_publish')->paginate(6)->withQueryString();

        return view('pengumuman.index', compact('pengumumans'));
    }

    public function create()
    {
        return view('pengumuman.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'tanggal_publish' => 'required|date',
            'kategori' => 'required|string',
            'is_active' => 'boolean',
        ]);

        $validated['user_id'] = Auth::id();
        $validated['is_active'] = $request->has('is_active');
        $validated['target'] = $request->input('target', 'Semua');
        $validated['status'] = $request->input('status', 'published');

        $pengumuman = Pengumuman::create($validated);

        // Notifikasi otomatis ke seluruh wali murid yang terdaftar jika target Semua atau Wali Murid
        if (in_array($validated['target'], ['Semua', 'Wali Murid'])) {
            $walis = \App\Models\Wali::all();
            foreach ($walis as $w) {
                \App\Models\Notifikasi::create([
                    'user_id' => Auth::id(),
                    'wali_murid_id' => $w->id,
                    'pengumuman_id' => $pengumuman->id,
                    'judul' => 'Pengumuman Baru: ' . $validated['judul'],
                    'isi' => \Illuminate\Support\Str::limit(strip_tags($validated['isi']), 140),
                    'link_url' => route('pengumuman.show', $pengumuman),
                    'tipe' => 'pengumuman',
                    'dibaca_pada' => null,
                ]);
            }
        }

        return redirect()->route('pengumuman.index')->with('success', 'Pengumuman sekolah berhasil dipublikasikan dan dinotifikasikan ke wali santri!');
    }

    public function show(Pengumuman $pengumuman)
    {
        $user = Auth::user();
        if ($user && !$user->isAdmin()) {
            if (!$pengumuman->is_active || $pengumuman->status !== 'published') {
                abort(404);
            }
            if ($user->isWaliMurid() && !in_array($pengumuman->target, ['Semua', 'Wali Murid'])) {
                abort(403, 'Akses ditolak: Pengumuman ini bukan untuk wali murid.');
            }
        }

        $pengumuman->load('user');
        return view('pengumuman.show', compact('pengumuman'));
    }

    public function edit(Pengumuman $pengumuman)
    {
        return view('pengumuman.edit', compact('pengumuman'));
    }

    public function update(Request $request, Pengumuman $pengumuman)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'tanggal_publish' => 'required|date',
            'kategori' => 'required|string',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $pengumuman->update($validated);

        return redirect()->route('pengumuman.index')->with('success', 'Pengumuman sekolah berhasil diperbarui!');
    }

    public function destroy(Pengumuman $pengumuman)
    {
        $pengumuman->delete();
        return redirect()->route('pengumuman.index')->with('success', 'Pengumuman berhasil dihapus.');
    }
}
