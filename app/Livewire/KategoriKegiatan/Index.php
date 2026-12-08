<?php

namespace App\Livewire\KategoriKegiatan;

use App\Models\AuditLog;
use App\Models\KategoriKegiatan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Index extends Component
{
    public string $search = '';
    public bool $showModal = false;

    #[Locked]
    public ?int $editingId = null;

    public string $namaKategori = '';
    public string $deskripsi = '';
    public int $urutan = 1;
    public string $status = 'aktif';

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    protected function authorizeAdmin(): void
    {
        $user = Auth::user();
        abort_unless(
            $user && $user->isAdmin() && $user->isAccountActive(),
            403,
            'Pengelolaan master kategori kegiatan kurikulum hanya dapat diakses oleh Administrator.'
        );
    }

    public function openCreateModal(): void
    {
        $this->authorizeAdmin();
        $this->resetValidation();
        $this->editingId = null;
        $this->namaKategori = '';
        $this->deskripsi = '';
        $this->urutan = (int) KategoriKegiatan::max('urutan') + 1;
        $this->status = 'aktif';
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->authorizeAdmin();
        $this->resetValidation();
        $item = KategoriKegiatan::findOrFail($id);

        $this->editingId = $item->id;
        $this->namaKategori = (string) $item->nama_kategori;
        $this->deskripsi = (string) ($item->deskripsi ?? '');
        $this->urutan = (int) ($item->urutan ?? 1);
        $this->status = (string) ($item->status ?: 'aktif');
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->editingId = null;
    }

    public function save(): void
    {
        $this->authorizeAdmin();

        $uniqueRule = Rule::unique('kategori_kegiatans', 'nama_kategori');
        if ($this->editingId !== null) {
            $uniqueRule->ignore($this->editingId);
        }

        $validated = $this->validate([
            'namaKategori' => ['required', 'string', 'max:120', $uniqueRule],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'urutan' => ['required', 'integer', 'min:1', 'max:999'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ], [
            'namaKategori.required' => 'Nama aspek/kategori kegiatan wajib diisi.',
            'namaKategori.unique' => 'Nama kategori kegiatan sudah terdaftar.',
        ]);

        $payload = [
            'nama_kategori' => trim($validated['namaKategori']),
            'deskripsi' => trim((string) ($validated['deskripsi'] ?? '')) ?: null,
            'urutan' => (int) $validated['urutan'],
            'status' => $validated['status'],
        ];

        if ($this->editingId !== null) {
            $item = KategoriKegiatan::findOrFail($this->editingId);
            $item->update($payload);
            AuditLog::log('update', 'kategori_kegiatans', $item->id, "Memperbarui kategori kegiatan: {$item->nama_kategori}");
            session()->flash('success', "Kategori kegiatan \"{$item->nama_kategori}\" berhasil diperbarui.");
        } else {
            $item = KategoriKegiatan::create($payload);
            AuditLog::log('create', 'kategori_kegiatans', $item->id, "Menambahkan kategori kegiatan: {$item->nama_kategori}");
            session()->flash('success', "Kategori kegiatan \"{$item->nama_kategori}\" berhasil ditambahkan.");
        }

        $this->closeModal();
    }

    public function toggleStatus(int $id): void
    {
        $this->authorizeAdmin();
        $item = KategoriKegiatan::findOrFail($id);
        $newStatus = $item->status === 'aktif' ? 'nonaktif' : 'aktif';
        $item->update(['status' => $newStatus]);

        AuditLog::log('update', 'kategori_kegiatans', $item->id, "Mengubah status kategori {$item->nama_kategori} menjadi {$newStatus}");
        session()->flash('success', "Status kategori \"{$item->nama_kategori}\" diubah menjadi {$newStatus}.");
    }

    public function deleteKategori(int $id): void
    {
        $this->authorizeAdmin();
        $item = KategoriKegiatan::withCount('kegiatans')->findOrFail($id);

        if ($item->kegiatans_count > 0) {
            session()->flash(
                'error',
                "Kategori \"{$item->nama_kategori}\" tidak dapat dihapus karena sedang digunakan oleh {$item->kegiatans_count} kegiatan pembelajaran. Gunakan tombol Nonaktifkan bila tidak dipakai lagi."
            );

            return;
        }

        $nama = $item->nama_kategori;
        $item->delete();
        AuditLog::log('delete', 'kategori_kegiatans', $id, "Menghapus kategori kegiatan: {$nama}");
        session()->flash('success', "Kategori kegiatan \"{$nama}\" berhasil dihapus.");
    }

    public function render()
    {
        $this->authorizeAdmin();

        $kategoris = KategoriKegiatan::withCount('kegiatans')
            ->when(trim($this->search) !== '', function ($q) {
                $kw = '%' . trim($this->search) . '%';
                $q->where('nama_kategori', 'like', $kw)->orWhere('deskripsi', 'like', $kw);
            })
            ->orderBy('urutan')
            ->orderBy('nama_kategori')
            ->get();

        return view('livewire.kategori-kegiatan.index', [
            'kategoris' => $kategoris,
        ]);
    }
}
