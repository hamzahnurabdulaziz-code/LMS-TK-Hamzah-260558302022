<?php

namespace App\Livewire\Siswa;

use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\SiswaKelas;
use App\Models\AuditLog;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use WithFileUploads;

    public string $nis = '';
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
    public ?string $kelas_id = '';
    public string $status = 'aktif';
    public $foto;
    public $foto_profil;

    public function save()
    {
        $this->validate([
            'nis' => 'required|string|max:50|unique:siswas,nis',
            'nik' => 'nullable|string|max:50|unique:siswas,nik',
            'nama_lengkap' => 'required|string|max:255',
            'nama_panggilan' => 'nullable|string|max:100',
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
            'status' => 'required|in:aktif,lulus,keluar,pindah',
            'foto' => 'nullable|file|mimes:jpeg,jpg|max:2048',
            'foto_profil' => 'nullable|file|mimes:jpeg,jpg|max:2048',
        ], [
            'foto.mimes' => 'Format foto santri harus berupa berkas JPG atau JPEG.',
            'foto.max' => 'Ukuran foto santri maksimal 2 MB.',
            'foto_profil.mimes' => 'Format foto profil santri harus berupa berkas JPG atau JPEG.',
            'foto_profil.max' => 'Ukuran foto profil santri maksimal 2 MB.',
        ]);

        $targetKelasId = !empty($this->kelas_id) ? (int) $this->kelas_id : null;
        \Illuminate\Support\Facades\Gate::authorize('create', [Siswa::class, $targetKelasId]);

        $kls = $targetKelasId ? Kelas::findOrFail($targetKelasId) : null;
        if ($kls && $kls->status !== 'aktif') {
            $this->addError('kelas_id', 'Santri hanya dapat ditempatkan pada rombel/kelas berstatus aktif.');
            return;
        }

        $fotoPath = null;
        $uploaded = $this->foto_profil ?? $this->foto;
        if ($uploaded) {
            $filename = Str::random(32) . '.jpg';
            $fotoPath = $uploaded->storeAs('foto-profil/siswas', $filename, 'public');
        }

        $namaKelas = $kls?->nama_kelas;
        $tahunAjaran = $kls?->tahun_ajaran;

        $siswa = \Illuminate\Support\Facades\DB::transaction(function () use ($fotoPath, $kls, $namaKelas, $tahunAjaran) {
            $siswa = Siswa::create([
                'nis' => $this->nis,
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
                'kelas_id' => $this->kelas_id ?: null,
                'kelas' => $namaKelas,
                'tahun_ajaran' => $tahunAjaran,
                'status' => $this->status,
                'foto' => $fotoPath,
                'foto_profil' => $fotoPath,
            ]);

            if ($siswa->kelas_id) {
                $taId = $kls?->tahun_ajaran_id ?? (TahunAjaran::active() ?? TahunAjaran::latest()->first())?->id;
                SiswaKelas::firstOrCreate([
                    'siswa_id' => $siswa->id,
                    'kelas_id' => $siswa->kelas_id,
                    'tahun_ajaran_id' => $taId,
                ], [
                    'status' => $siswa->status === 'aktif' ? 'aktif' : ($siswa->status === 'lulus' ? 'lulus' : 'pindah'),
                ]);
            }

            return $siswa;
        });

        AuditLog::log('create', 'siswas', $siswa->id, "Tambah data santri baru: {$siswa->nama_lengkap} (NIS: {$siswa->nis})");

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
