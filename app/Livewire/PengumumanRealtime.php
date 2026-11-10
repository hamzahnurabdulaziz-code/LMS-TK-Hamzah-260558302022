<?php

namespace App\Livewire;

use App\Models\Pengumuman;
use Livewire\Component;
use Livewire\WithPagination;

class PengumumanRealtime extends Component
{
    use WithPagination;

    public string $search = '';
    public string $kategori = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingKategori()
    {
        $this->resetPage();
    }

    public function filterKategori(string $kat)
    {
        $this->kategori = $kat;
        $this->resetPage();
    }

    public function render()
    {
        $query = Pengumuman::with('user')->where('is_active', true);

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('judul', 'like', '%' . $this->search . '%')
                  ->orWhere('isi', 'like', '%' . $this->search . '%');
            });
        }

        if (!empty($this->kategori)) {
            $query->where('kategori', $this->kategori);
        }

        $pengumumans = $query->orderBy('tanggal_publish', 'desc')->paginate(9);

        // Counts per category
        $kategoriList = ['Semua', 'Parenting', 'Kegiatan', 'Akademik', 'Umum'];

        return view('livewire.pengumuman-realtime', [
            'pengumumans' => $pengumumans,
            'kategoriList' => $kategoriList,
        ]);
    }
}
