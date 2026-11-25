<?php

namespace App\Livewire\Guru;

use App\Models\Guru;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class Edit extends Component
{
    use WithFileUploads;

    public int $guruId;
    public string $nip = '';
    public string $namaLengkap = '';
    public string $jenisKelamin = 'P';
    public string $tempatLahir = '';
    public string $tanggalLahir = '';
    public string $email = '';
    public string $noTelepon = '';
    public string $alamat = '';
    public string $jabatan = 'Guru Kelas';
    public bool $isActive = true;
    public $foto;
    public ?string $existingFoto = null;

    public function mount(Guru $guru): void
    {
        $this->guruId = $guru->id;
        $this->nip = (string) ($guru->nip ?? '');
        $this->namaLengkap = $guru->nama_lengkap;
        $this->jenisKelamin = $guru->jenis_kelamin;
        $this->tempatLahir = (string) ($guru->tempat_lahir ?? '');
        $this->tanggalLahir = $guru->tanggal_lahir ? $guru->tanggal_lahir->format('Y-m-d') : '';
        $this->email = (string) ($guru->email ?? '');
        $this->noTelepon = (string) ($guru->no_telepon ?? $guru->no_hp ?? '');
        $this->alamat = (string) ($guru->alamat ?? '');
        $this->jabatan = $guru->jabatan;
        $this->isActive = (bool) $guru->is_active;
        $this->existingFoto = $guru->foto;
    }

    public function update()
    {
        $guru = Guru::findOrFail($this->guruId);

        $this->validate([
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('gurus', 'nip')->ignore($guru->id)],
            'namaLengkap' => ['required', 'string', 'max:150'],
            'jenisKelamin' => ['required', Rule::in(['L', 'P'])],
            'tempatLahir' => ['nullable', 'string', 'max:100'],
            'tanggalLahir' => ['nullable', 'date'],
            'email' => ['nullable', 'email', 'max:100', Rule::unique('gurus', 'email')->ignore($guru->id)],
            'noTelepon' => ['nullable', 'string', 'max:25'],
            'alamat' => ['nullable', 'string'],
            'jabatan' => ['required', 'string', 'max:100'],
            'foto' => ['nullable', 'file', 'mimes:jpeg,jpg', 'max:2048'],
        ], [
            'foto.mimes' => 'Format foto guru harus berupa berkas JPG atau JPEG.',
            'foto.max' => 'Ukuran foto guru maksimal 2 MB.',
        ]);

        $fotoPath = $guru->foto;
        if ($this->foto) {
            $filename = Str::random(32) . '.jpg';
            $newPath = $this->foto->storeAs('foto-profil/gurus', $filename, 'public');

            if ($fotoPath && !Str::startsWith($fotoPath, ['http://', 'https://']) && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }

            $fotoPath = $newPath;

            if ($guru->user) {
                $guru->user->update(['foto_profil' => $newPath]);
            }
        }

        $guru->update([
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

        AuditLog::log('update', 'gurus', $guru->id, "Perbarui data guru/ustadzah: {$guru->nama_lengkap}");

        session()->flash('success', 'Data guru berhasil diperbarui.');
        return redirect()->route('gurus.index');
    }

    public function render()
    {
        $guru = Guru::findOrFail($this->guruId);
        return view('livewire.guru.edit', [
            'guru' => $guru,
        ]);
    }
}
