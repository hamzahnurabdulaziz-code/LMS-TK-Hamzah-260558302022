<?php

namespace App\Livewire\Siswa;

use App\Models\Siswa;
use App\Models\Kelas;
use App\Services\SiswaService;
use App\Support\AcademicValidationRules;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Edit extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $siswaId;
    public string $nis = '';
    public string $nisn = '';
    public string $nik = '';
    public string $nama_lengkap = '';
    public string $nama_panggilan = '';
    public string $jenis_kelamin = 'L';
    public string $tempat_lahir = '';
    public string $tanggal_lahir = '';
    public string $agama = 'Islam';
    public string $alamat = '';
    public string $nama_ayah = '';
    public string $nama_ibu = '';
    public string $nama_wali = '';
    public string $nama_orang_tua = '';
    public string $no_telepon_orang_tua = '';
    public string $no_hp_orang_tua = '';
    public string $email_wali = '';
    public ?string $kelas_id = '';
    public string $status = 'aktif';
    public $foto;
    public $foto_profil;
    public ?string $existingFoto = null;

    public function mount(Siswa $siswa): void
    {
        \Illuminate\Support\Facades\Gate::authorize('update', $siswa);

        $this->siswaId = $siswa->id;
        $this->nis = (string) $siswa->nis;
        $this->nisn = (string) ($siswa->nisn ?? '');
        $this->nik = (string) ($siswa->nik ?? '');
        $this->nama_lengkap = $siswa->nama_lengkap;
        $this->nama_panggilan = (string) ($siswa->nama_panggilan ?? '');
        $this->jenis_kelamin = $siswa->jenis_kelamin;
        $this->tempat_lahir = (string) ($siswa->tempat_lahir ?? '');
        $this->tanggal_lahir = $siswa->tanggal_lahir ? $siswa->tanggal_lahir->format('Y-m-d') : '';
        $this->agama = (string) ($siswa->agama ?? 'Islam');
        $this->alamat = (string) ($siswa->alamat ?? '');
        $this->nama_ayah = (string) ($siswa->nama_ayah ?? '');
        $this->nama_ibu = (string) ($siswa->nama_ibu ?? '');
        $this->nama_wali = (string) ($siswa->nama_wali ?? '');
        $this->nama_orang_tua = (string) ($siswa->nama_orang_tua ?? '');
        $this->no_telepon_orang_tua = (string) ($siswa->no_telepon_orang_tua ?? ($siswa->no_hp_orang_tua ?? ''));
        $this->no_hp_orang_tua = (string) ($siswa->no_hp_orang_tua ?? ($siswa->no_telepon_orang_tua ?? ''));
        $this->email_wali = (string) ($siswa->email_wali ?? '');
        $this->kelas_id = $siswa->kelas_id ? (string) $siswa->kelas_id : '';
        $this->status = (string) $siswa->status;
        $this->existingFoto = $siswa->foto_profil ?: $siswa->foto;
    }

    public function update()
    {
        $siswa = Siswa::with('kelasModel')->findOrFail($this->siswaId);

        $this->nis = trim($this->nis);
        $this->nisn = trim($this->nisn);
        $this->nik = trim($this->nik);
        $this->email_wali = $this->email_wali !== '' ? strtolower(trim($this->email_wali)) : '';

        $this->validate(
            AcademicValidationRules::siswaRules($siswa->id),
            AcademicValidationRules::siswaMessages()
        );

        $targetKelasId = !empty($this->kelas_id) ? (int) $this->kelas_id : null;
        \Illuminate\Support\Facades\Gate::authorize('update', [$siswa, $targetKelasId]);

        app(SiswaService::class)->updateSiswa($siswa, [
            'nis' => $this->nis,
            'nisn' => $this->nisn ?: null,
            'nik' => $this->nik ?: null,
            'nama_lengkap' => $this->nama_lengkap,
            'nama_panggilan' => $this->nama_panggilan ?: null,
            'jenis_kelamin' => $this->jenis_kelamin,
            'tempat_lahir' => $this->tempat_lahir ?: null,
            'tanggal_lahir' => $this->tanggal_lahir ?: null,
            'agama' => $this->agama,
            'alamat' => $this->alamat ?: null,
            'nama_ayah' => $this->nama_ayah ?: null,
            'nama_ibu' => $this->nama_ibu ?: null,
            'nama_wali' => $this->nama_wali ?: null,
            'nama_orang_tua' => $this->nama_orang_tua ?: ($this->nama_ayah ?: $this->nama_ibu ?: null),
            'no_telepon_orang_tua' => $this->no_telepon_orang_tua ?: ($this->no_hp_orang_tua ?: null),
            'no_hp_orang_tua' => $this->no_hp_orang_tua ?: ($this->no_telepon_orang_tua ?: null),
            'email_wali' => $this->email_wali ?: null,
            'kelas_id' => $targetKelasId,
            'status' => $this->status,
        ], $this->foto_profil ?? $this->foto, \Illuminate\Support\Facades\Auth::user());

        session()->flash('success', 'Data siswa berhasil diperbarui.');
        return redirect()->route('siswa.index');
    }

    public function render()
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        $kelasQuery = Kelas::orderBy('nama_kelas');
        if ($user && !$user->isAdmin() && $user->guru) {
            $kelasQuery->where('wali_kelas_id', $user->guru->id);
        }

        return view('livewire.siswa.edit', [
            'siswa' => Siswa::findOrFail($this->siswaId),
            'kelasList' => $kelasQuery->get(),
        ]);
    }
}
