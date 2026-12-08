<?php

namespace App\Livewire\Pengumuman;

use App\Models\AuditLog;
use App\Models\Pengumuman;
use App\Services\PengumumanService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Show extends Component
{
    public Pengumuman $pengumuman;

    public function mount(Pengumuman $pengumuman, PengumumanService $service): void
    {
        $this->pengumuman = $pengumuman->load(['user', 'kelas', 'kelasTargets', 'tahunAjaran']);

        // Horizontal authorization guard
        if (!$service->canWaliView($this->pengumuman, Auth::user())) {
            abort(403, 'Anda tidak memiliki hak akses untuk membaca pengumuman ini.');
        }

        // Auto mark notification as read for wali murid
        $service->markAsReadForWali($this->pengumuman, Auth::user());
    }

    public function delete(PengumumanService $service)
    {
        $user = Auth::user();
        if (!$user || (!$user->isAdmin() && $this->pengumuman->user_id !== $user->id)) {
            abort(403, 'Anda tidak berwenang menghapus pengumuman ini.');
        }

        $judul = $this->pengumuman->judul;
        $id = $this->pengumuman->id;
        $oldLampiran = $this->pengumuman->lampiran;

        \Illuminate\Support\Facades\DB::transaction(function () use ($service, $judul, $id, $oldLampiran) {
            $this->pengumuman->delete();
            AuditLog::log('delete', 'pengumumans', $id, "Menghapus pengumuman: {$judul}");
            $service->deleteAttachmentAfterCommit($oldLampiran, $id);
        });

        session()->flash('success', "Pengumuman \"{$judul}\" berhasil dihapus.");
        return redirect()->route('pengumuman.index');
    }

    public function render()
    {
        return view('livewire.pengumuman.show');
    }
}
