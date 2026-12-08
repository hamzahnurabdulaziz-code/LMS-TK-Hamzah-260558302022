<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Pengumuman;
use App\Services\PengumumanService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class PengumumanRealtime extends Component
{
    use WithPagination;

    public string $search = '';
    public string $kategori = '';
    public string $tab = 'semua'; // 'semua' | 'saya'

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingKategori(): void
    {
        $this->resetPage();
    }

    public function updatingTab(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['semua', 'saya']) ? $tab : 'semua';
        $this->resetPage();
    }

    public function filterKategori(string $kat): void
    {
        $this->kategori = $kat;
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        $pengumuman = Pengumuman::findOrFail($id);

        if (!$user->isAdmin() && $pengumuman->user_id !== $user->id) {
            abort(403, 'Anda tidak berhak menghapus pengumuman ini.');
        }

        $judul = $pengumuman->judul;
        $oldLampiran = $pengumuman->lampiran;
        $service = app(PengumumanService::class);

        \Illuminate\Support\Facades\DB::transaction(function () use ($pengumuman, $service, $id, $judul, $oldLampiran) {
            $pengumuman->delete();
            AuditLog::log('delete', 'pengumumans', $id, "Menghapus pengumuman: {$judul}");
            $service->deleteAttachmentAfterCommit($oldLampiran, $id);
        });
        session()->flash('success', "Pengumuman \"{$judul}\" berhasil dihapus.");
    }

    public function publishDraft(int $id): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        $pengumuman = Pengumuman::findOrFail($id);

        if (!$user->isAdmin() && $pengumuman->user_id !== $user->id) {
            abort(403, 'Anda tidak berhak mempublikasikan pengumuman ini.');
        }

        $service = app(PengumumanService::class);
        $service->publishAndNotify($pengumuman);
        session()->flash('success', "Pengumuman \"{$pengumuman->judul}\" berhasil diterbitkan ke wali murid!");
    }

    public function render(PengumumanService $service)
    {
        $user = Auth::user();
        $query = Pengumuman::with(['user', 'kelas', 'kelasTargets', 'tahunAjaran']);

        // Tab Filtering
        if ($this->tab === 'saya' && $user && ($user->isAdmin() || $user->isGuru())) {
            $query->where('user_id', $user->id);
        } else {
            $service->filterForUser($query, $user);
        }

        // Search
        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('judul', 'like', '%' . $this->search . '%')
                  ->orWhere('isi', 'like', '%' . $this->search . '%')
                  ->orWhere('tempat_kegiatan', 'like', '%' . $this->search . '%');
            });
        }

        // Kategori Filter
        if (!empty($this->kategori)) {
            $query->where('kategori', $this->kategori);
        }

        $pengumumans = $query->orderBy('tanggal_publish', 'desc')
                             ->orderBy('id', 'desc')
                             ->paginate(9);

        $kategoriList = ['Semua', 'Parenting', 'Kegiatan', 'Akademik', 'Umum'];

        // Track unread pengumuman IDs for logged-in Wali Murid
        $unreadPengumumanIds = [];
        if ($user && $user->isWaliMurid()) {
            $unreadPengumumanIds = \App\Models\Notifikasi::ownedBy($user)
                ->whereNull('dibaca_pada')
                ->pluck('pengumuman_id')
                ->filter()
                ->toArray();
        }

        $canCreate = $user && ($user->isAdmin() || $user->isGuru());
        $myAnnouncementsCount = ($user && $canCreate)
            ? Pengumuman::where('user_id', $user->id)->count()
            : 0;

        return view('livewire.pengumuman-realtime', [
            'pengumumans' => $pengumumans,
            'kategoriList' => $kategoriList,
            'unreadPengumumanIds' => $unreadPengumumanIds,
            'canCreate' => $canCreate,
            'myAnnouncementsCount' => $myAnnouncementsCount,
            'currentUser' => $user,
        ]);
    }
}
