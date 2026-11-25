<?php

namespace App\Livewire\Guru;

use App\Models\Guru;
use App\Models\AuditLog;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use WithFileUploads;

    public string $nip = '';
    public string $namaLengkap = '';
    public string $jenisKelamin = 'L';
    public string $tempatLahir = '';
    public string $tanggalLahir = '';
    public string $email = '';
    public string $noTelepon = '';
    public string $alamat = '';
    public string $jabatan = 'Guru Kelas';
    public bool $isActive = true;
    public $foto;

    public function save()
    {
        $this->validate([
            'nip' => 'nullable|string|max:30|unique:gurus,nip',
            'namaLengkap' => 'required|string|max:150',
            'jenisKelamin' => 'required|in:L,P',
            'tempatLahir' => 'nullable|string|max:100',
            'tanggalLahir' => 'nullable|date',
            'email' => 'nullable|email|max:100|unique:gurus,email',
            'noTelepon' => 'nullable|string|max:25',
            'alamat' => 'nullable|string',
            'jabatan' => 'required|string|max:100',
            'foto' => 'nullable|file|mimes:jpeg,jpg|max:2048',
        ]);

        $fotoPath = null;
        if ($this->foto) {
            $filename = Str::random(32) . '.jpg';
            $fotoPath = $this->foto->storeAs('foto-profil/gurus', $filename, 'public');
        }

        $guru = Guru::create([
            'nip' => $this->nip ?: null,
            'nama_lengkap' => $this->namaLengkap,
            'jenis_kelamin' => $this->jenisKelamin,
            'tempat_lahir' => $this->tempatLahir ?: null,
            'tanggal_lahir' => $this->tanggalLahir ?: null,
            'email' => $this->email ?: null,
            'no_telepon' => $this->noTelepon ?: null,
            'no_hp' => $this->noTelepon ?: null,
            'alamat' => $this->alamat ?: null,
            'jabatan' => $this->jabatan,
            'is_active' => $this->isActive,
            'status' => $this->isActive ? 'aktif' : 'nonaktif',
            'foto' => $fotoPath,
        ]);

        AuditLog::log('create', 'gurus', $guru->id, "Tambah data guru/ustadzah: {$guru->nama_lengkap}");

        session()->flash('success', 'Data guru berhasil ditambahkan.');
        return redirect()->route('gurus.index');
    }

    public function render()
    {
        return view('livewire.guru.create');
    }
}
