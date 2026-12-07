<?php

namespace App\Livewire\Siswa;

use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\SiswaKelas;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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

        $this->validate([
            'nis' => ['required', 'string', 'max:50', Rule::unique('siswas', 'nis')->ignore($siswa->id)],
            'nisn' => ['nullable', 'string', 'max:20', 'regex:/^\d{10}$/', Rule::unique('siswas', 'nisn')->ignore($siswa->id)],
            'nik' => ['nullable', 'string', 'regex:/^\d{16}$/', Rule::unique('siswas', 'nik')->ignore($siswa->id)],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nama_panggilan' => ['nullable', 'string', 'max:100'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'agama' => ['required', 'string', 'max:50'],
            'alamat' => ['nullable', 'string'],
            'nama_ayah' => ['nullable', 'string', 'max:255'],
            'nama_ibu' => ['nullable', 'string', 'max:255'],
            'nama_wali' => ['nullable', 'string', 'max:255'],
            'nama_orang_tua' => ['nullable', 'string', 'max:255'],
            'no_telepon_orang_tua' => ['nullable', 'string', 'max:30'],
            'no_hp_orang_tua' => ['nullable', 'string', 'max:30'],
            'email_wali' => ['nullable', 'email', 'max:150'],
            'kelas_id' => ['nullable', 'exists:kelas,id'],
            'status' => ['required', Rule::in(['aktif', 'lulus', 'keluar', 'pindah'])],
            'foto' => ['nullable', 'file', 'mimes:jpeg,jpg', 'max:2048'],
            'foto_profil' => ['nullable', 'file', 'mimes:jpeg,jpg', 'max:2048'],
        ], [
            'nik.regex' => 'NIK harus terdiri dari tepat 16 digit angka (atau kosongkan jika belum tersedia).',
            'nisn.regex' => 'NISN harus terdiri dari tepat 10 digit angka (atau kosongkan jika belum diterbitkan).',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh berada di masa depan.',
            'email_wali.email' => 'Format email wali murid tidak valid.',
            'foto.mimes' => 'Format foto santri harus berupa berkas JPG atau JPEG.',
            'foto.max' => 'Ukuran foto santri maksimal 2 MB.',
            'foto_profil.mimes' => 'Format foto profil santri harus berupa berkas JPG atau JPEG.',
            'foto_profil.max' => 'Ukuran foto profil santri maksimal 2 MB.',
        ]);

        $targetKelasId = !empty($this->kelas_id) ? (int) $this->kelas_id : null;
        \Illuminate\Support\Facades\Gate::authorize('update', [$siswa, $targetKelasId]);

        $fotoPath = $siswa->foto_profil ?: $siswa->foto;
        $oldFotoToDelete = null;
        $uploaded = $this->foto_profil ?? $this->foto;
        if ($uploaded) {
            $filename = Str::random(32) . '.jpg';
            $newPath = $uploaded->storeAs('foto-profil/siswas', $filename, 'public');
            if ($fotoPath && !Str::startsWith($fotoPath, ['http://', 'https://'])) {
                $oldFotoToDelete = $fotoPath;
            }
            $fotoPath = $newPath;
        }

        $namaKelas = null;
        $tahunAjaran = $siswa->tahun_ajaran;

        \Illuminate\Support\Facades\DB::transaction(function () use ($siswa, $fotoPath, $oldFotoToDelete, &$namaKelas, &$tahunAjaran) {
            $defaultTaId = (TahunAjaran::active() ?? TahunAjaran::latest()->first())?->id;

            if (!empty($this->kelas_id)) {
                $kls = Kelas::findOrFail($this->kelas_id);
                $namaKelas = $kls->nama_kelas;
                $tahunAjaran = $kls->tahun_ajaran ?: $tahunAjaran;
                $taId = $kls->tahun_ajaran_id ?? $defaultTaId;

                SiswaKelas::where('siswa_id', $siswa->id)
                    ->where('status', 'aktif')
                    ->where('kelas_id', '!=', (int) $this->kelas_id)
                    ->when($taId, fn ($q) => $q->where('tahun_ajaran_id', $taId))
                    ->update(['status' => 'pindah']);

                $skStatus = $this->status === 'aktif' ? 'aktif' : ($this->status === 'lulus' ? 'lulus' : 'pindah');
                SiswaKelas::updateOrCreate([
                    'siswa_id' => $siswa->id,
                    'kelas_id' => (int) $this->kelas_id,
                    'tahun_ajaran_id' => $taId,
                ], [
                    'status' => $skStatus,
                ]);
            } else {
                SiswaKelas::where('siswa_id', $siswa->id)
                    ->where('status', 'aktif')
                    ->update(['status' => $this->status === 'lulus' ? 'lulus' : 'pindah']);
            }

            if ($this->status !== 'aktif') {
                SiswaKelas::where('siswa_id', $siswa->id)
                    ->where('status', 'aktif')
                    ->update(['status' => $this->status === 'lulus' ? 'lulus' : 'pindah']);
            }

            $siswa->update([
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
                'kelas_id' => $this->kelas_id ?: null,
                'kelas' => $namaKelas,
                'tahun_ajaran' => $tahunAjaran,
                'status' => $this->status,
                'foto' => $fotoPath,
                'foto_profil' => $fotoPath,
            ]);

            if ($oldFotoToDelete) {
                \Illuminate\Support\Facades\DB::afterCommit(function () use ($oldFotoToDelete) {
                    if (Storage::disk('public')->exists($oldFotoToDelete)) {
                        Storage::disk('public')->delete($oldFotoToDelete);
                    }
                });
            }
        });

        AuditLog::log('update', 'siswas', $siswa->id, "Perbarui data santri: {$siswa->nama_lengkap} (NIS: {$siswa->nis})");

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
