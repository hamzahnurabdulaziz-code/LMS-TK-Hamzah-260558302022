<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Kegiatan;
use App\Models\Kelas;

class KegiatanPolicy
{
    /**
     * Determine whether the user can view any activities.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAccountActive() && in_array($user->role, ['guru', 'admin'], true);
    }

    /**
     * Determine whether the user can view the activity.
     */
    public function view(User $user, Kegiatan $kegiatan): bool
    {
        if (!$user->isAccountActive()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (!$user->isGuru() || !$user->guru || !$user->guru->isActive()) {
            return false;
        }

        return (int) $user->guru->id === (int) $kegiatan->guru_id
            || ($kegiatan->kelas && (int) $kegiatan->kelas->wali_kelas_id === (int) $user->guru->id);
    }

    /**
     * Determine whether the user can create an activity.
     * Administrator (seluruh kelas aktif) dan Guru aktif (pada kelas ampuannya) berwenang membuat kegiatan.
     * Wali Murid dan akun nonaktif dilarang (403).
     */
    public function create(User $user, ?Kelas $kelas = null): bool
    {
        if (!$user->isAccountActive()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (!$user->isGuru() || !$user->guru || !$user->guru->isActive()) {
            return false;
        }

        if ($kelas !== null) {
            return (int) $kelas->wali_kelas_id === (int) $user->guru->id;
        }

        return $user->guru->kelasAmpuan()->where('status', 'aktif')->exists();
    }

    /**
     * Determine whether the user can update the activity.
     * Administrator dapat memperbarui semua kegiatan; Guru hanya untuk kelas/kegiatannya sendiri.
     */
    public function update(User $user, Kegiatan $kegiatan, ?Kelas $targetKelas = null): bool
    {
        if (!$user->isAccountActive()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (!$user->isGuru() || !$user->guru || !$user->guru->isActive()) {
            return false;
        }

        $ownsSource = (int) $user->guru->id === (int) $kegiatan->guru_id
            || ($kegiatan->kelas && (int) $kegiatan->kelas->wali_kelas_id === (int) $user->guru->id);
        if (!$ownsSource) {
            return false;
        }

        if ($targetKelas !== null) {
            return (int) $targetKelas->wali_kelas_id === (int) $user->guru->id;
        }

        return true;
    }

    /**
     * Determine whether the user can delete/archive the activity.
     */
    public function delete(User $user, Kegiatan $kegiatan): bool
    {
        return $this->update($user, $kegiatan);
    }
}
