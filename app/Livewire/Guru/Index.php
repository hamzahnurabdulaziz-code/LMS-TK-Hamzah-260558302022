<?php

namespace App\Livewire\Guru;

use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'aktif'; // 'aktif' (default) | 'tidak_aktif' | 'arsip' | '' (semua)
    public int $perPage = 10;

    // Modal Nonaktifkan Guru
    public bool $showDeactivateModal = false;
    public ?int $selectedGuruId = null;
    public ?Guru $selectedGuru = null;
    public string $alasanNonaktif = '';
    public ?int $replacementWaliId = null;
    public bool $unassignWaliKelas = false;
    public $activeKelasAmpuan = [];

    // Modal Arsip & Hapus
    public bool $showArchiveModal = false;
    public bool $showDeleteModal = false;

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => 'aktif'],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function filterByStatus(string $status): void
    {
        $this->statusFilter = $status;
        $this->resetPage();
    }

    /**
     * Buka modal konfirmasi penonaktifan guru.
     */
    public function confirmDeactivate(int $guruId): void
    {
        $this->authorizeAdmin();

        $this->selectedGuruId = $guruId;
        $this->selectedGuru = Guru::with('kelasAmpuan')->findOrFail($guruId);
        $this->activeKelasAmpuan = $this->selectedGuru->getActiveKelasAmpuan();
        $this->alasanNonaktif = '';
        $this->replacementWaliId = null;
        $this->unassignWaliKelas = false;
        $this->showDeactivateModal = true;
    }

    public function closeDeactivateModal(): void
    {
        $this->showDeactivateModal = false;
        $this->selectedGuruId = null;
        $this->selectedGuru = null;
    }

    /**
     * Eksekusi penonaktifan guru dengan mitigasi pelepasan/penggantian wali kelas aktif.
     */
    public function deactivateGuru(): void
    {
        $this->authorizeAdmin();

        $guru = Guru::findOrFail($this->selectedGuruId);
        $activeClasses = $guru->getActiveKelasAmpuan();

        if ($activeClasses->isNotEmpty()) {
            if (!$this->unassignWaliKelas && empty($this->replacementWaliId)) {
                $this->addError('replacementWaliId', 'Guru ini masih bertugas sebagai Wali Kelas. Pilih guru pengganti atau centang opsi lepaskan penugasan.');
                return;
            }

            // Tangani penugasan kelas aktif
            foreach ($activeClasses as $cls) {
                if (!empty($this->replacementWaliId)) {
                    $replacementGuru = Guru::find($this->replacementWaliId);
                    $cls->update(['wali_kelas_id' => $this->replacementWaliId]);
                    AuditLog::log('update', 'kelas', $cls->id, "Pengalihan wali kelas {$cls->nama_kelas} dari {$guru->nama_lengkap} ke {$replacementGuru?->nama_lengkap}");
                } else {
                    $cls->update(['wali_kelas_id' => null]);
                    AuditLog::log('update', 'kelas', $cls->id, "Pelepasan penugasan wali kelas {$cls->nama_kelas} akibat guru dinonaktifkan");
                }
            }
        }

        $guru->update([
            'is_active' => false,
            'status' => 'tidak_aktif',
            'alasan_nonaktif' => $this->alasanNonaktif ?: 'Dinonaktifkan oleh administrator',
            'tanggal_nonaktif' => now()->toDateString(),
        ]);

        AuditLog::log('update', 'gurus', $guru->id, "Menonaktifkan guru {$guru->nama_lengkap}. Alasan: {$this->alasanNonaktif}");

        $this->showDeactivateModal = false;
        $this->selectedGuruId = null;
        session()->flash('success', "Tenaga Pendidik {$guru->nama_lengkap} berhasil dinonaktifkan. Data historis tetap aman.");
    }

    /**
     * Arsipkan data guru lama.
     */
    public function archiveGuru(int $guruId): void
    {
        $this->authorizeAdmin();

        $guru = Guru::findOrFail($guruId);
        $activeClasses = $guru->getActiveKelasAmpuan();

        if ($activeClasses->isNotEmpty()) {
            session()->flash('error', "Guru {$guru->nama_lengkap} masih menjadi Wali Kelas aktif. Harap alihkan penugasan sebelum mengarsipkan.");
            return;
        }

        $guru->update([
            'is_active' => false,
            'status' => 'arsip',
        ]);

        AuditLog::log('update', 'gurus', $guru->id, "Mengarsipkan data guru: {$guru->nama_lengkap}");
        session()->flash('success', "Data guru {$guru->nama_lengkap} berhasil dipindahkan ke Arsip Guru.");
    }

    /**
     * Aktifkan kembali guru yang nonaktif atau diarsipkan.
     */
    public function restoreGuru(int $guruId): void
    {
        $this->authorizeAdmin();

        $guru = Guru::findOrFail($guruId);
        $guru->update([
            'is_active' => true,
            'status' => 'aktif',
            'alasan_nonaktif' => null,
            'tanggal_nonaktif' => null,
        ]);

        AuditLog::log('update', 'gurus', $guru->id, "Mengaktifkan kembali guru {$guru->nama_lengkap}");
        session()->flash('success', "Alhamdulillah, guru {$guru->nama_lengkap} berhasil diaktifkan kembali.");
    }

    /**
     * Hapus permanen hanya jika benar-benar aman (tanpa relasi historis penting).
     */
    public function deletePermanently(int $guruId): void
    {
        $this->authorizeAdmin();

        $guru = Guru::findOrFail($guruId);
        $safetyCheck = $guru->checkSafeDeletion();

        if (!$safetyCheck['can_delete']) {
            session()->flash('error', "Penghapusan ditolak: {$safetyCheck['reason']} Silakan gunakan opsi Nonaktifkan atau Arsipkan.");
            return;
        }

        $nama = $guru->nama_lengkap;
        $fotoPath = $guru->foto;

        $guru->delete();

        if ($fotoPath && !str_starts_with($fotoPath, 'http') && Storage::disk('public')->exists($fotoPath)) {
            Storage::disk('public')->delete($fotoPath);
        }

        AuditLog::log('delete', 'gurus', $guruId, "Menghapus permanen data guru: {$nama}");
        session()->flash('success', "Data guru {$nama} berhasil dihapus permanen karena tidak memiliki keterkaitan relasi akademik.");
    }

    protected function authorizeAdmin(): void
    {
        $user = Auth::user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Akses Terbatas: Hanya Administrator sekolah yang berwenang mengelola keaktifan dan arsip guru.');
        }
    }

    public function render()
    {
        $query = Guru::query();

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('nama_lengkap', 'like', '%' . $this->search . '%')
                  ->orWhere('nip', 'like', '%' . $this->search . '%')
                  ->orWhere('jabatan', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%');
            });
        }

        // Filter status
        if ($this->statusFilter === 'aktif') {
            $query->where('is_active', true)->where('status', 'aktif');
        } elseif ($this->statusFilter === 'tidak_aktif') {
            $query->where(function ($q) {
                $q->where('is_active', false)->orWhere('status', 'tidak_aktif');
            })->where('status', '!=', 'arsip');
        } elseif ($this->statusFilter === 'arsip') {
            $query->where('status', 'arsip');
        }

        $gurus = $query->orderBy('nama_lengkap')->paginate($this->perPage);

        // Statistik dinamis dari database
        $totalGurus = Guru::count();
        $totalAktif = Guru::where('is_active', true)->where('status', 'aktif')->count();
        $totalTidakAktif = Guru::where('status', 'tidak_aktif')->orWhere(function ($q) {
            $q->where('is_active', false)->where('status', '!=', 'arsip');
        })->count();
        $totalArsip = Guru::where('status', 'arsip')->count();

        $activeTa = TahunAjaran::active();
        $kelasQuery = Kelas::where('status', 'aktif')->whereNotNull('wali_kelas_id');
        if ($activeTa) {
            $kelasQuery->where('tahun_ajaran_id', $activeTa->id);
        }
        $totalWaliKelas = $kelasQuery->distinct('wali_kelas_id')->count('wali_kelas_id');

        $availableReplacementGurus = Guru::where('is_active', true)
            ->where('status', 'aktif')
            ->where('id', '!=', $this->selectedGuruId ?? 0)
            ->orderBy('nama_lengkap')
            ->get();

        return view('livewire.guru.index', [
            'gurus' => $gurus,
            'totalGurus' => $totalGurus,
            'totalAktif' => $totalAktif,
            'totalTidakAktif' => $totalTidakAktif,
            'totalArsip' => $totalArsip,
            'totalWaliKelas' => $totalWaliKelas,
            'availableReplacementGurus' => $availableReplacementGurus,
            'isAdmin' => Auth::check() && Auth::user()->isAdmin(),
        ]);
    }
}
