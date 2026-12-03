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
        return in_array($user->role, ['guru', 'admin']);
    }

    /**
     * Determine whether the user can view the activity.
     */
    public function view(User $user, Kegiatan $kegiatan): bool
    {
        return in_array($user->role, ['guru', 'admin']);
    }

    /**
     * Determine whether the user can create an activity.
     * ATURAN MUTLAK: Hanya Guru sah yang berwenang. Admin & Wali Murid dilarang keras (403).
     */
    public function create(User $user, ?Kelas $kelas = null): bool
    {
        if ($user->role !== 'guru' || !$user->guru) {
            return false;
        }

        if ($kelas !== null) {
            return (int) $kelas->wali_kelas_id === (int) $user->guru->id;
        }

        return true;
    }

    /**
     * Determine whether the user can update the activity.
     * Hanya guru pembuat kegiatan atau wali kelas yang bersangkutan.
     */
    public function update(User $user, Kegiatan $kegiatan, ?Kelas $targetKelas = null): bool
    {
        if ($user->role !== 'guru' || !$user->guru) {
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
