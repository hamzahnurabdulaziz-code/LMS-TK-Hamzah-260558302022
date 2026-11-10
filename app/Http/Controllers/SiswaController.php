<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\SiswaKelas;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiswaController extends Controller
{
    public function index(Request $request)
    {
        $query = Siswa::with('kelasModel');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kelas_id')) {
            $query->where('kelas_id', $request->kelas_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $siswas = $query->orderBy('nama_lengkap')->paginate(10)->withQueryString();
        $kelasList = Kelas::orderBy('nama_kelas')->get();

        return view('siswa.index', compact('siswas', 'kelasList'));
    }

    public function create()
    {
        $kelasList = Kelas::orderBy('nama_kelas')->get();
        return view('siswa.create', compact('kelasList'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nis' => 'required|string|max:50|unique:siswas,nis',
            'nik' => 'nullable|string|max:50|unique:siswas,nik',
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'agama' => 'required|string|max:50',
            'alamat' => 'nullable|string',
            'nama_ayah' => 'nullable|string|max:255',
            'nama_ibu' => 'nullable|string|max:255',
            'nama_wali' => 'nullable|string|max:255',
            'nama_orang_tua' => 'nullable|string|max:255',
            'no_telepon_orang_tua' => 'nullable|string|max:30',
            'no_hp_orang_tua' => 'nullable|string|max:30',
            'kelas_id' => 'nullable|exists:kelas,id',
            'kelas' => 'nullable|string|max:50',
            'tahun_ajaran' => 'nullable|string|max:20',
            'tanggal_masuk' => 'nullable|date',
            'status' => 'required|in:aktif,lulus,keluar,pindah',
            'foto' => 'nullable|file|mimes:jpeg,jpg|max:2048',
            'foto_profil' => 'nullable|file|mimes:jpeg,jpg|max:2048',
        ], [
            'foto.mimes' => 'Format foto santri harus berupa berkas JPG atau JPEG.',
            'foto.max' => 'Ukuran foto santri maksimal 2 MB.',
            'foto_profil.mimes' => 'Format foto profil santri harus berupa berkas JPG atau JPEG.',
            'foto_profil.max' => 'Ukuran foto profil santri maksimal 2 MB.',
        ]);

        // Upload foto JPG jika diunggah
        $uploadedFile = $request->file('foto_profil') ?? $request->file('foto');
        if ($uploadedFile) {
            $filename = Str::random(32) . '.jpg';
            $path = $uploadedFile->storeAs('foto-profil/siswas', $filename, 'public');
            $data['foto_profil'] = $path;
            $data['foto'] = $path;
        }

        // Sinkronisasi nama kelas jika kelas_id dipilih
        if (!empty($data['kelas_id'])) {
            $kls = Kelas::find($data['kelas_id']);
            if ($kls) {
                $data['kelas'] = $kls->nama_kelas;
                if (empty($data['tahun_ajaran'])) {
                    $data['tahun_ajaran'] = $kls->tahun_ajaran;
                }
            }
        }

        $siswa = Siswa::create($data);

        // Tambah ke riwayat siswa_kelas
        if ($siswa->kelas_id) {
            $ta = TahunAjaran::active() ?? TahunAjaran::latest()->first();
            SiswaKelas::firstOrCreate([
                'siswa_id' => $siswa->id,
                'kelas_id' => $siswa->kelas_id,
                'tahun_ajaran_id' => $ta?->id,
            ], [
                'status' => 'aktif',
            ]);
        }

        AuditLog::log('create', 'siswas', $siswa->id, "Tambah data santri baru: {$siswa->nama_lengkap} (NIS: {$siswa->nis})");

        return redirect()
            ->route('siswa.index')
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function show(Siswa $siswa)
    {
        $siswa->load(['kelasModel', 'walis', 'absensis', 'perkembangans.guru']);
        return view('siswa.show', compact('siswa'));
    }

    public function edit(Siswa $siswa)
    {
        $kelasList = Kelas::orderBy('nama_kelas')->get();
        return view('siswa.edit', compact('siswa', 'kelasList'));
    }

    public function update(Request $request, Siswa $siswa)
    {
        $data = $request->validate([
            'nis' => 'required|string|max:50|unique:siswas,nis,' . $siswa->id,
            'nik' => 'nullable|string|max:50|unique:siswas,nik,' . $siswa->id,
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'agama' => 'required|string|max:50',
            'alamat' => 'nullable|string',
            'nama_ayah' => 'nullable|string|max:255',
            'nama_ibu' => 'nullable|string|max:255',
            'nama_wali' => 'nullable|string|max:255',
            'nama_orang_tua' => 'nullable|string|max:255',
            'no_telepon_orang_tua' => 'nullable|string|max:30',
            'no_hp_orang_tua' => 'nullable|string|max:30',
            'kelas_id' => 'nullable|exists:kelas,id',
            'kelas' => 'nullable|string|max:50',
            'tahun_ajaran' => 'nullable|string|max:20',
            'tanggal_masuk' => 'nullable|date',
            'status' => 'required|in:aktif,lulus,keluar,pindah',
            'foto' => 'nullable|file|mimes:jpeg,jpg|max:2048',
            'foto_profil' => 'nullable|file|mimes:jpeg,jpg|max:2048',
        ], [
            'foto.mimes' => 'Format foto santri harus berupa berkas JPG atau JPEG.',
            'foto.max' => 'Ukuran foto santri maksimal 2 MB.',
            'foto_profil.mimes' => 'Format foto profil santri harus berupa berkas JPG atau JPEG.',
            'foto_profil.max' => 'Ukuran foto profil santri maksimal 2 MB.',
        ]);

        // Upload foto baru jika ada (Atomic Replacement)
        $uploadedFile = $request->file('foto_profil') ?? $request->file('foto');
        if ($uploadedFile) {
            $filename = Str::random(32) . '.jpg';
            $newPath = $uploadedFile->storeAs('foto-profil/siswas', $filename, 'public');

            // Hapus file lama jika ada dan berbeda
            $oldPath = $siswa->foto_profil ?: $siswa->foto;
            if ($oldPath && !Str::startsWith($oldPath, ['http://', 'https://']) && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $data['foto_profil'] = $newPath;
            $data['foto'] = $newPath;
        }

        // Sinkronisasi kelas
        if (!empty($data['kelas_id'])) {
            $kls = Kelas::find($data['kelas_id']);
            if ($kls) {
                $data['kelas'] = $kls->nama_kelas;
            }

            // Update atau tambahkan ke riwayat siswa_kelas
            $ta = TahunAjaran::active() ?? TahunAjaran::latest()->first();
            SiswaKelas::firstOrCreate([
                'siswa_id' => $siswa->id,
                'kelas_id' => $data['kelas_id'],
                'tahun_ajaran_id' => $ta?->id,
            ], [
                'status' => 'aktif',
            ]);
        }

        $siswa->update($data);

        AuditLog::log('update', 'siswas', $siswa->id, "Perbarui data santri: {$siswa->nama_lengkap} (NIS: {$siswa->nis})");

        return redirect()
            ->route('siswa.index')
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Siswa $siswa)
    {
        $id = $siswa->id;
        $nama = $siswa->nama_lengkap;
        $fotoPath = $siswa->foto_profil ?: $siswa->foto;

        $siswa->delete();

        if ($fotoPath && !Str::startsWith($fotoPath, ['http://', 'https://']) && Storage::disk('public')->exists($fotoPath)) {
            Storage::disk('public')->delete($fotoPath);
        }

        AuditLog::log('delete', 'siswas', $id, "Hapus data santri: {$nama}");

        return redirect()
            ->route('siswa.index')
            ->with('success', 'Data siswa berhasil dihapus.');
    }
}
