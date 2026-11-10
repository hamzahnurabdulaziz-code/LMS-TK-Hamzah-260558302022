<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GuruController extends Controller
{
    public function index(Request $request)
    {
        $query = Guru::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('jabatan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $isActive = $request->status === 'aktif';
            $query->where('is_active', $isActive);
        }

        $gurus = $query->latest()->paginate(10)->withQueryString();

        return view('gurus.index', compact('gurus'));
    }

    public function create()
    {
        return view('gurus.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nip' => ['nullable', 'string', 'max:30', 'unique:gurus,nip'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'email' => ['nullable', 'email', 'max:100', 'unique:gurus,email'],
            'no_telepon' => ['nullable', 'string', 'max:25'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'alamat' => ['nullable', 'string'],
            'jabatan' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'file', 'mimes:jpeg,jpg', 'max:2048'],
        ], [
            'foto.mimes' => 'Format foto guru harus berupa berkas JPG atau JPEG.',
            'foto.max' => 'Ukuran foto guru maksimal 2 MB.',
        ]);

        $validated['no_hp'] = $validated['no_hp'] ?? $validated['no_telepon'];
        $validated['is_active'] = $request->has('is_active') ? (bool)$request->is_active : true;
        $validated['status'] = $validated['is_active'] ? 'aktif' : 'nonaktif';

        if ($request->hasFile('foto')) {
            $filename = Str::random(32) . '.jpg';
            $path = $request->file('foto')->storeAs('foto-profil/gurus', $filename, 'public');
            $validated['foto'] = $path;
        }

        $guru = Guru::create($validated);

        AuditLog::log('create', 'gurus', $guru->id, "Tambah data guru/ustadzah: {$guru->nama_lengkap}");

        return redirect()
            ->route('gurus.index')
            ->with('success', 'Data guru berhasil ditambahkan.');
    }

    public function show(Guru $guru)
    {
        $guru->load(['user', 'kelasAmpuan', 'perkembangans.siswa']);
        return view('gurus.show', compact('guru'));
    }

    public function edit(Guru $guru)
    {
        return view('gurus.edit', compact('guru'));
    }

    public function update(Request $request, Guru $guru)
    {
        $validated = $request->validate([
            'nip' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('gurus', 'nip')->ignore($guru->id),
            ],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'email' => [
                'nullable',
                'email',
                'max:100',
                Rule::unique('gurus', 'email')->ignore($guru->id),
            ],
            'no_telepon' => ['nullable', 'string', 'max:25'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'alamat' => ['nullable', 'string'],
            'jabatan' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'file', 'mimes:jpeg,jpg', 'max:2048'],
        ], [
            'foto.mimes' => 'Format foto guru harus berupa berkas JPG atau JPEG.',
            'foto.max' => 'Ukuran foto guru maksimal 2 MB.',
        ]);

        $validated['no_hp'] = $validated['no_hp'] ?? $validated['no_telepon'];
        $validated['is_active'] = $request->has('is_active') ? (bool)$request->is_active : false;
        $validated['status'] = $validated['is_active'] ? 'aktif' : 'nonaktif';

        if ($request->hasFile('foto')) {
            $filename = Str::random(32) . '.jpg';
            $newPath = $request->file('foto')->storeAs('foto-profil/gurus', $filename, 'public');

            $oldPath = $guru->foto;
            if ($oldPath && !Str::startsWith($oldPath, ['http://', 'https://']) && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $validated['foto'] = $newPath;

            // Jika ada user account terhubung, sinkronkan foto_profil
            if ($guru->user) {
                $guru->user->update(['foto_profil' => $newPath]);
            }
        }

        $guru->update($validated);

        AuditLog::log('update', 'gurus', $guru->id, "Perbarui data guru/ustadzah: {$guru->nama_lengkap}");

        return redirect()
            ->route('gurus.index')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(Guru $guru)
    {
        $id = $guru->id;
        $nama = $guru->nama_lengkap;
        $fotoPath = $guru->foto;

        $guru->delete();

        if ($fotoPath && !Str::startsWith($fotoPath, ['http://', 'https://']) && Storage::disk('public')->exists($fotoPath)) {
            Storage::disk('public')->delete($fotoPath);
        }

        AuditLog::log('delete', 'gurus', $id, "Hapus data guru/ustadzah: {$nama}");

        return redirect()
            ->route('gurus.index')
            ->with('success', 'Data guru berhasil dihapus.');
    }
}
