<?php

namespace App\Livewire\Jadwal;

use App\Models\AuditLog;
use App\Models\Jadwal;
use App\Models\Kelas;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterKategori = '';
    public string $filterKelasId = '';

    public bool $showFormModal = false;

    #[Locked]
    public ?int $editingId = null;

    public string $kegiatan = '';
    public string $kategori = 'akademik';
    public string $tanggal = '';
    public string $waktu = '08:00 - 10:00 WIB';
    public string $lokasi = 'Lingkungan TKIT Al-Kautsar';
    public string $keterangan = '';
    public ?string $kelasId = '';
    public bool $isPublished = true;

    public const KATEGORI_OPTIONS = [
        'akademik' => 'Kegiatan Akademik & KBM',
        'keagamaan' => 'Pembiasaan Ibadah & Keagamaan',
        'kunjungan' => 'Outing Class / Kunjungan Edukatif',
        'pertemuan_wali' => 'Pertemuan Orang Tua / Parenting',
        'libur' => 'Hari Libur / Cuti Akademik',
        'umum' => 'Agenda Sekolah Umum',
    ];

    public function mount(): void
    {
        $this->authorizeStaff();
        $this->tanggal = now()->toDateString();
    }

    protected function authorizeStaff(): void
    {
        $user = Auth::user();
        abort_unless(
            $user && $user->isAccountActive() && ($user->isAdmin() || $user->isGuru()),
            403,
            'Hanya Administrator dan Tenaga Pendidik aktif yang dapat mengelola jadwal kegiatan.'
        );
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterKategori(): void
    {
        $this->resetPage();
    }

    public function updatingFilterKelasId(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->authorizeStaff();
        $this->resetValidation();
        $this->editingId = null;
        $this->kegiatan = '';
        $this->kategori = 'akademik';
        $this->tanggal = now()->toDateString();
        $this->waktu = '08:00 - 10:00 WIB';
        $this->lokasi = 'Lingkungan TKIT Al-Kautsar';
        $this->keterangan = '';
        $this->isPublished = true;

        $user = Auth::user();
        $allowedKelasIds = Kelas::authorizedIdsFor($user);
        if ($allowedKelasIds !== null) {
            if (empty($allowedKelasIds)) {
                abort(403, 'Anda belum ditugaskan sebagai wali kelas aktif untuk menambahkan jadwal kelas.');
            }
            $this->kelasId = (string) $allowedKelasIds[0];
        } else {
            $this->kelasId = '';
        }

        $this->showFormModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->authorizeStaff();
        $this->resetValidation();

        $jadwal = Jadwal::findOrFail($id);
        $this->authorizeJadwalMutation($jadwal);

        $this->editingId = $jadwal->id;
        $this->kegiatan = (string) $jadwal->kegiatan;
        $this->kategori = (string) ($jadwal->kategori ?: 'akademik');
        $this->tanggal = $jadwal->tanggal ? $jadwal->tanggal->format('Y-m-d') : now()->toDateString();
        $this->waktu = (string) ($jadwal->waktu ?? '');
        $this->lokasi = (string) ($jadwal->lokasi ?? '');
        $this->keterangan = (string) ($jadwal->keterangan ?? '');
        $this->kelasId = $jadwal->kelas_id ? (string) $jadwal->kelas_id : '';
        $this->isPublished = (bool) $jadwal->is_published;
        $this->showFormModal = true;
    }

    public function closeModal(): void
    {
        $this->showFormModal = false;
        $this->editingId = null;
    }

    protected function authorizeJadwalMutation(Jadwal $jadwal): void
    {
        $user = Auth::user();
        if ($user->isAdmin()) {
            return;
        }

        $allowedKelasIds = Kelas::authorizedIdsFor($user) ?? [];
        if ($jadwal->kelas_id === null || !in_array((int) $jadwal->kelas_id, $allowedKelasIds, true)) {
            abort(403, 'Guru hanya dapat mengubah atau menghapus jadwal pada kelas ampuannya sendiri.');
        }
    }

    public function save(): void
    {
        $this->authorizeStaff();
        $user = Auth::user();

        $validated = $this->validate([
            'kegiatan' => ['required', 'string', 'max:200'],
            'kategori' => ['required', Rule::in(array_keys(self::KATEGORI_OPTIONS))],
            'tanggal' => ['required', 'date'],
            'waktu' => ['nullable', 'string', 'max:80'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'kelasId' => ['nullable', 'exists:kelas,id'],
            'isPublished' => ['boolean'],
        ], [
            'kegiatan.required' => 'Nama agenda atau kegiatan wajib diisi.',
            'tanggal.required' => 'Tanggal pelaksanaan kegiatan wajib diisi.',
        ]);

        $targetKelasId = !empty($validated['kelasId']) ? (int) $validated['kelasId'] : null;
        $allowedKelasIds = Kelas::authorizedIdsFor($user);

        if ($allowedKelasIds !== null) {
            if ($targetKelasId === null || !in_array($targetKelasId, $allowedKelasIds, true)) {
                abort(403, 'Guru wajib memilih kelas ampuan sendiri saat menyimpan jadwal.');
            }
        }

        $kelasObj = $targetKelasId ? Kelas::find($targetKelasId) : null;
        $sasaranLabel = $kelasObj ? "Kelas {$kelasObj->nama_kelas}" : 'Seluruh Santri & Wali Murid';

        $payload = [
            'kegiatan' => trim($validated['kegiatan']),
            'kategori' => $validated['kategori'],
            'tanggal' => $validated['tanggal'],
            'waktu' => trim((string) ($validated['waktu'] ?? '')) ?: null,
            'lokasi' => trim((string) ($validated['lokasi'] ?? '')) ?: null,
            'keterangan' => trim((string) ($validated['keterangan'] ?? '')) ?: null,
            'sasaran' => $sasaranLabel,
            'kelas_id' => $targetKelasId,
            'is_published' => (bool) $validated['isPublished'],
        ];

        if ($this->editingId !== null) {
            $jadwal = Jadwal::findOrFail($this->editingId);
            $this->authorizeJadwalMutation($jadwal);
            $jadwal->update($payload);
            AuditLog::log('update', 'jadwals', $jadwal->id, "Memperbarui jadwal kegiatan: {$jadwal->kegiatan}");
            session()->flash('success', "Jadwal kegiatan \"{$jadwal->kegiatan}\" berhasil diperbarui.");
        } else {
            $payload['created_by'] = $user->id;
            $jadwal = Jadwal::create($payload);
            AuditLog::log('create', 'jadwals', $jadwal->id, "Menambahkan jadwal kegiatan: {$jadwal->kegiatan}");
            session()->flash('success', "Jadwal kegiatan \"{$jadwal->kegiatan}\" berhasil ditambahkan.");
        }

        $this->closeModal();
    }

    public function togglePublish(int $id): void
    {
        $this->authorizeStaff();
        $jadwal = Jadwal::findOrFail($id);
        $this->authorizeJadwalMutation($jadwal);

        $jadwal->update(['is_published' => !$jadwal->is_published]);
        $stateLabel = $jadwal->is_published ? 'dipublikasikan ke portal wali' : 'disembunyikan (draf)';
        AuditLog::log('update', 'jadwals', $jadwal->id, "Mengubah status publikasi jadwal {$jadwal->kegiatan}: {$stateLabel}");
        session()->flash('success', "Jadwal \"{$jadwal->kegiatan}\" kini {$stateLabel}.");
    }

    public function deleteJadwal(int $id): void
    {
        $this->authorizeStaff();
        $jadwal = Jadwal::findOrFail($id);
        $this->authorizeJadwalMutation($jadwal);

        $title = $jadwal->kegiatan;
        $jadwal->delete();
        AuditLog::log('delete', 'jadwals', $id, "Menghapus jadwal kegiatan: {$title}");
        session()->flash('success', "Jadwal kegiatan \"{$title}\" berhasil dihapus.");
    }

    public function render()
    {
        $this->authorizeStaff();
        $user = Auth::user();
        $allowedKelasIds = Kelas::authorizedIdsFor($user);

        $kelasOptionsQuery = Kelas::where('status', 'aktif')->orderBy('nama_kelas');
        if ($allowedKelasIds !== null) {
            $kelasOptionsQuery->whereIn('id', $allowedKelasIds ?: [-1]);
        }
        $kelasOptions = $kelasOptionsQuery->get();

        $query = Jadwal::with(['kelas', 'creator']);
        if ($allowedKelasIds !== null) {
            $query->where(function ($q) use ($allowedKelasIds) {
                $q->whereNull('kelas_id');
                if (!empty($allowedKelasIds)) {
                    $q->orWhereIn('kelas_id', $allowedKelasIds);
                }
            });
        }

        if (trim($this->search) !== '') {
            $kw = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('kegiatan', 'like', $kw)
                    ->orWhere('lokasi', 'like', $kw)
                    ->orWhere('keterangan', 'like', $kw);
            });
        }

        if ($this->filterKategori !== '') {
            $query->where('kategori', $this->filterKategori);
        }

        if ($this->filterKelasId === 'umum') {
            $query->whereNull('kelas_id');
        } elseif ($this->filterKelasId !== '' && is_numeric($this->filterKelasId)) {
            $query->where('kelas_id', (int) $this->filterKelasId);
        }

        return view('livewire.jadwal.index', [
            'jadwals' => $query->orderByDesc('tanggal')->orderByDesc('id')->paginate(12),
            'kelasOptions' => $kelasOptions,
            'kategoriOptions' => self::KATEGORI_OPTIONS,
            'isAdmin' => $user->isAdmin(),
            'allowedKelasIds' => $allowedKelasIds,
        ]);
    }
}
