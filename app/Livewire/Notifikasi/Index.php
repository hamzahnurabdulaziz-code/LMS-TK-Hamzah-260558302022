<?php

namespace App\Livewire\Notifikasi;

use App\Models\AuditLog;
use App\Models\Notifikasi;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $statusFilter = 'semua';

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function markAsRead(int $id): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 401);

        $notif = Notifikasi::ownedBy($user)->where('id', $id)->first();
        if (!$notif) {
            abort(403, 'Anda tidak berwenang mengakses notifikasi ini.');
        }

        if ($notif->dibaca_pada === null) {
            $notif->update(['dibaca_pada' => now()]);
        }
        Notifikasi::flushUserHeaderCache((int) $user->id);

        session()->flash('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 401);

        Notifikasi::ownedBy($user)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);
        Notifikasi::flushUserHeaderCache((int) $user->id);

        session()->flash('success', 'Semua notifikasi Anda ditandai sudah dibaca.');
    }

    public function deleteNotification(int $id): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 401);

        $notif = Notifikasi::ownedBy($user)->where('id', $id)->first();
        if (!$notif) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus notifikasi ini.');
        }

        $notif->delete();
        Notifikasi::flushUserHeaderCache((int) $user->id);
        AuditLog::log('delete_notifikasi', 'notifikasis', $id, "Pengguna menghapus notifikasi ID {$id}", $user->id);

        session()->flash('success', 'Notifikasi berhasil dihapus.');
    }

    public function clearRead(): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 401);

        $deleted = Notifikasi::ownedBy($user)->whereNotNull('dibaca_pada')->delete();
        Notifikasi::flushUserHeaderCache((int) $user->id);
        AuditLog::log('clear_read_notifikasi', 'notifikasis', null, "Pengguna menghapus {$deleted} notifikasi yang sudah dibaca", $user->id);

        session()->flash('success', "{$deleted} notifikasi yang sudah dibaca telah dibersihkan.");
    }

    public function clearAll(): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 401);

        $deleted = Notifikasi::ownedBy($user)->delete();
        Notifikasi::flushUserHeaderCache((int) $user->id);
        AuditLog::log('clear_all_notifikasi', 'notifikasis', null, "Pengguna membersihkan {$deleted} seluruh notifikasi miliknya", $user->id);

        session()->flash('success', 'Seluruh kotak masuk notifikasi Anda berhasil dikosongkan.');
    }

    public function render()
    {
        $user = Auth::user();
        abort_unless($user !== null, 401);

        $baseQuery = Notifikasi::ownedBy($user);

        $unreadCount = (clone $baseQuery)->whereNull('dibaca_pada')->count();
        $totalCount = (clone $baseQuery)->count();

        if ($this->statusFilter === 'belum_dibaca') {
            $baseQuery->whereNull('dibaca_pada');
        } elseif ($this->statusFilter === 'sudah_dibaca') {
            $baseQuery->whereNotNull('dibaca_pada');
        }

        $notifikasis = $baseQuery->latest()->paginate(12);

        return view('livewire.notifikasi.index', [
            'notifikasis' => $notifikasis,
            'unreadCount' => $unreadCount,
            'totalCount' => $totalCount,
        ]);
    }
}
