<?php

namespace App\Livewire\Siswa;

use App\Models\Siswa;
use App\Models\Kelas;
use App\Services\SiswaService;
use App\Support\AcademicValidationRules;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use WithFileUploads;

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

    public function mount(): void
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        \Illuminate\Support\Facades\Gate::authorize('create', Siswa::class);

        $allowedKelasIds = Kelas::authorizedIdsFor($user);
        $kelasQuery = Kelas::where('status', 'aktif')->orderBy('nama_kelas');
        if ($allowedKelasIds !== null) {
            $kelasQuery->whereIn('id', $allowedKelasIds);
        }

        $authorizedClasses = $kelasQuery->get();
        if ($user && !$user->isAdmin() && $authorizedClasses->isNotEmpty()) {
            // Pilih otomatis jika guru hanya mengampu 1 kelas (atau default ke kelas ampuan pertama)
            $this->kelas_id = (string) $authorizedClasses->first()->id;
        }
    }

    public function save()
    {
        $this->nis = trim($this->nis);
        $this->nisn = trim($this->nisn);
        $this->nik = trim($this->nik);
        $this->email_wali = $this->email_wali !== '' ? strtolower(trim($this->email_wali)) : '';

        $this->validate(
            AcademicValidationRules::siswaRules(),
            AcademicValidationRules::siswaMessages()
        );

        $user = \Illuminate\Support\Facades\Auth::user();
        $targetKelasId = !empty($this->kelas_id) ? (int) $this->kelas_id : null;
        if ($user && !$user->isAdmin() && $targetKelasId === null) {
            $this->addError('kelas_id', 'Pilih rombongan belajar (kelas) yang Anda ampu agar santri langsung terhubung.');
            return;
        }
        \Illuminate\Support\Facades\Gate::authorize('create', [Siswa::class, $targetKelasId]);

        $kls = $targetKelasId ? Kelas::findOrFail($targetKelasId) : null;
        if ($kls && $kls->status !== 'aktif') {
            $this->addError('kelas_id', 'Santri hanya dapat ditempatkan pada rombel/kelas berstatus aktif.');
            return;
        }

        app(SiswaService::class)->createSiswa([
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
        ], $this->foto_profil ?? $this->foto, $user);

        session()->flash('success', 'Data siswa berhasil ditambahkan.');
        return redirect()->route('siswa.index');
    }

    public function render()
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        $kelasQuery = Kelas::where('status', 'aktif')->orderBy('nama_kelas');
        if ($user && !$user->isAdmin() && $user->guru) {
            $kelasQuery->where('wali_kelas_id', $user->guru->id);
        }

        return view('livewire.siswa.create', [
            'kelasList' => $kelasQuery->get(),
        ]);
    }
}
