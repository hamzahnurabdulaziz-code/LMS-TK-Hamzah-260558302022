<?php

namespace App\Livewire\Guru;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Services\GuruManagementService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use WithFileUploads;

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
    public bool $sendInvitation = false;
    public bool $canManageTeachers = false;
    public bool $isSubmitting = false;
    public $foto;

    public function mount(): void
    {
        Gate::authorize('create', Guru::class);
        $activeTa = TahunAjaran::active() ?? TahunAjaran::latest('id')->first();
        $this->tahunAjaranId = $activeTa?->id;
        $this->tanggalMulaiMengajar = now()->toDateString();
    }

    public function updatedStatusGuru(string $value): void
    {
        $this->isActive = $value === 'aktif';
    }

    public function save()
    {
        Gate::authorize('create', Guru::class);

        if ($this->isSubmitting) {
            return null;
        }
        $this->isSubmitting = true;

        try {
            $normalizedEmail = trim($this->email) !== '' ? strtolower(trim($this->email)) : '';
            $normalizedNip = trim($this->nip) !== '' ? trim($this->nip) : '';

            $this->nip = $normalizedNip;
            $this->email = $normalizedEmail;

            $rules = [
                'nip' => ['nullable', 'string', 'max:30', 'unique:gurus,nip'],
                'namaLengkap' => ['required', 'string', 'max:150'],
                'jenisKelamin' => ['required', Rule::in(['L', 'P'])],
                'tempatLahir' => ['nullable', 'string', 'max:100'],
                'tanggalLahir' => ['nullable', 'date'],
                'email' => [
                    $this->sendInvitation ? 'required' : 'nullable',
                    'email',
                    'max:100',
                    'unique:gurus,email',
                    'unique:users,email',
                ],
                'noTelepon' => ['nullable', 'string', 'max:25'],
                'alamat' => ['nullable', 'string'],
                'jabatan' => ['required', 'string', 'max:100'],
                'tanggalMulaiMengajar' => ['nullable', 'date'],
                'waliKelasId' => ['nullable', 'integer', 'exists:kelas,id'],
                'tahunAjaranId' => ['nullable', 'integer', 'exists:tahun_ajarans,id'],
                'statusGuru' => ['required', Rule::in(['aktif', 'tidak_aktif', 'arsip'])],
                'foto' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            ];

            $this->validate($rules, [
                'namaLengkap.required' => 'Nama lengkap dan gelar wajib diisi.',
                'email.required' => 'Alamat email wajib diisi jika ingin mengirim undangan pembuatan akun.',
                'email.unique' => 'Alamat email ini sudah digunakan pada data guru atau akun lain.',
                'nip.unique' => 'NIP ini sudah terdaftar pada data guru lain.',
                'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
                'foto.max' => 'Ukuran foto maksimal 2 MB.',
            ]);

            $fingerprint = md5(
                Auth::id() . '|' . strtolower(trim($this->namaLengkap)) . '|' . $normalizedEmail . '|' . $normalizedNip
            );
            $lock = Cache::lock('guru_create_' . $fingerprint, 8);
            if (!$lock->get()) {
                session()->flash('error', 'Permintaan sedang diproses. Hindari menekan tombol simpan berulang kali.');
                return null;
            }

            try {
                $status = $this->statusGuru ?: ($this->isActive ? 'aktif' : 'tidak_aktif');

                $result = app(GuruManagementService::class)->createGuru([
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
                    'status' => $status,
                    'can_manage_teachers' => Auth::user()?->isAdmin() ? $this->canManageTeachers : false,
                ], $this->foto, $this->sendInvitation, Auth::user());

                $msg = "Data guru {$result['guru']->nama_lengkap} berhasil ditambahkan.";
                if (!empty($result['email_status']['message'])) {
                    $msg .= ' ' . $result['email_status']['message'];
                }

                session()->flash('success', $msg);
                return redirect()->route('gurus.index');
            } finally {
                $lock->release();
            }
        } finally {
            $this->isSubmitting = false;
        }
    }

    public function render()
    {
        $jabatanSuggestions = collect([
            'Kepala Sekolah',
            'Guru Kelas',
            'Wali Kelas TK-A',
            'Wali Kelas TK-B',
            'Koordinator Tahfidz & PAI',
            'Guru Sentra',
            'Konselor Anak',
        ])->merge(Guru::whereNotNull('jabatan')->distinct()->pluck('jabatan'))->unique()->values();

        return view('livewire.guru.create', [
            'kelasOptions' => Kelas::with('tahunAjaran')->where('status', 'aktif')->orderBy('nama_kelas')->get(),
            'tahunAjaranOptions' => TahunAjaran::orderByDesc('status')->orderByDesc('nama')->get(),
            'jabatanSuggestions' => $jabatanSuggestions,
            'isAdmin' => Auth::user()?->isAdmin() ?? false,
        ]);
    }
}
