<?php

namespace App\Livewire\Guru;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Services\GuruManagementService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Edit extends Component
{
    use WithFileUploads;

    #[Locked]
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
    public string $tanggalMulaiMengajar = '';
    public ?int $waliKelasId = null;
    public ?int $tahunAjaranId = null;
    public string $statusGuru = 'aktif';
    public bool $isActive = true;
    public bool $canManageTeachers = false;
    public $foto;
    public ?string $existingFoto = null;

    public function mount(Guru $guru): void
    {
        Gate::authorize('update', $guru);

        $this->guruId = $guru->id;
        $this->nip = (string) ($guru->nip ?? '');
        $this->namaLengkap = $guru->nama_lengkap;
        $this->jenisKelamin = $guru->jenis_kelamin;
        $this->tempatLahir = (string) ($guru->tempat_lahir ?? '');
        $this->tanggalLahir = $guru->tanggal_lahir ? $guru->tanggal_lahir->format('Y-m-d') : '';
        $this->email = (string) ($guru->email ?? '');
        $this->noTelepon = (string) ($guru->no_telepon ?? $guru->no_hp ?? '');
        $this->alamat = (string) ($guru->alamat ?? '');
        $this->jabatan = (string) ($guru->jabatan ?? 'Guru Kelas');
        $this->tanggalMulaiMengajar = $guru->tanggal_mulai_mengajar ? $guru->tanggal_mulai_mengajar->format('Y-m-d') : '';
        $this->statusGuru = in_array($guru->status, ['aktif', 'tidak_aktif', 'arsip'], true)
            ? $guru->status
            : ($guru->is_active ? 'aktif' : 'tidak_aktif');
        $this->isActive = (bool) $guru->is_active;
        $this->canManageTeachers = (bool) $guru->can_manage_teachers;
        $this->existingFoto = $guru->foto;

        $activeTa = TahunAjaran::active() ?? TahunAjaran::latest('id')->first();
        $this->tahunAjaranId = $activeTa?->id;
        $this->waliKelasId = $guru->getActiveKelasAmpuan()->first()?->id;
    }

    public function updatedStatusGuru(string $value): void
    {
        $this->isActive = $value === 'aktif';
    }

    public function updatedIsActive(bool $value): void
    {
        if ($this->statusGuru !== 'arsip') {
            $this->statusGuru = $value ? 'aktif' : 'tidak_aktif';
        }
    }

    public function update()
    {
        $guru = Guru::with('user')->findOrFail($this->guruId);
        Gate::authorize('update', $guru);

        $normalizedEmail = trim($this->email) !== '' ? strtolower(trim($this->email)) : '';
        $normalizedNip = trim($this->nip) !== '' ? trim($this->nip) : '';
        $this->email = $normalizedEmail;
        $this->nip = $normalizedNip;

        $userEmailRule = $guru->user_id
            ? Rule::unique('users', 'email')->ignore($guru->user_id)
            : Rule::unique('users', 'email');

        $this->validate([
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('gurus', 'nip')->ignore($guru->id)],
            'namaLengkap' => ['required', 'string', 'max:150'],
            'jenisKelamin' => ['required', Rule::in(['L', 'P'])],
            'tempatLahir' => ['nullable', 'string', 'max:100'],
            'tanggalLahir' => ['nullable', 'date'],
            'email' => ['nullable', 'email', 'max:100', Rule::unique('gurus', 'email')->ignore($guru->id), $userEmailRule],
            'noTelepon' => ['nullable', 'string', 'max:25'],
            'alamat' => ['nullable', 'string'],
            'jabatan' => ['required', 'string', 'max:100'],
            'tanggalMulaiMengajar' => ['nullable', 'date'],
            'waliKelasId' => ['nullable', 'integer', 'exists:kelas,id'],
            'tahunAjaranId' => ['nullable', 'integer', 'exists:tahun_ajarans,id'],
            'statusGuru' => ['required', Rule::in(['aktif', 'tidak_aktif', 'arsip'])],
            'foto' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ], [
            'foto.mimes' => 'Format foto guru harus berupa berkas JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto guru maksimal 2 MB.',
        ]);

        try {
            $res = app(GuruManagementService::class)->updateGuru($guru, [
                'nip' => $normalizedNip ?: null,
                'nama_lengkap' => trim($this->namaLengkap),
                'jenis_kelamin' => $this->jenisKelamin,
                'tempat_lahir' => $this->tempatLahir ?: null,
                'tanggal_lahir' => $this->tanggalLahir ?: null,
                'email' => $normalizedEmail ?: null,
                'no_telepon' => $this->noTelepon ?: null,
                'alamat' => $this->alamat ?: null,
                'jabatan' => trim($this->jabatan),
                'tanggal_mulai_mengajar' => $this->tanggalMulaiMengajar ?: null,
                'wali_kelas_id' => $this->waliKelasId,
                'tahun_ajaran_id' => $this->tahunAjaranId,
                'status' => $this->statusGuru,
                'can_manage_teachers' => Auth::user()?->isAdmin() ? $this->canManageTeachers : $guru->can_manage_teachers,
            ], $this->foto, Auth::user());

            $msg = 'Data guru berhasil diperbarui.';
            if ($res['email_verification_sent']) {
                $msg .= ' Tautan verifikasi perubahan alamat email telah dikirimkan.';
            }

            session()->flash('success', $msg);
            return redirect()->route('gurus.index');
        } catch (\InvalidArgumentException $e) {
            $this->addError('email', $e->getMessage());
            return null;
        }
    }

    public function render()
    {
        $guru = Guru::findOrFail($this->guruId);
        $user = Auth::user();

        return view('livewire.guru.edit', [
            'guru' => $guru,
            'kelasOptions' => Kelas::with('tahunAjaran')->where('status', 'aktif')->orderBy('nama_kelas')->get(),
            'tahunAjaranOptions' => TahunAjaran::orderByDesc('status')->orderByDesc('nama')->get(),
            'canManage' => $user ? $user->canManageTeachers() : false,
            'isAdmin' => $user ? $user->isAdmin() : false,
        ]);
    }
}
