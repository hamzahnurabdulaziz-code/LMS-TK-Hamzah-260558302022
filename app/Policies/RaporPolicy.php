<?php

namespace App\Policies;

use App\Models\User;
use App\Models\RaporSiswa;

class RaporPolicy
{
    /**
     * Determine whether the user can view any report cards.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAccountActive() && in_array($user->role, ['guru', 'admin', 'wali_murid'], true);
    }

    /**
     * Determine whether the user can view the report card.
     * Wali murid hanya melihat rapor anak sendiri dan yang berstatus sudah dibagikan.
     */
    public function view(User $user, RaporSiswa $rapor): bool
    {
        if (!$user->isAccountActive()) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'guru' && $user->guru && $user->guru->isActive()) {
            return $rapor->kelas
                && $rapor->kelas->wali_kelas_id !== null
                && (int) $rapor->kelas->wali_kelas_id === (int) $user->guru->id;
        }

        if ($user->role === 'wali_murid') {
            // Cek apakah user adalah wali sah terverifikasi dari siswa yang tertera di rapor
            $isParent = $rapor->siswa && $rapor->siswa->walis->contains('user_id', $user->id);
            return $isParent && $rapor->isPublished();
        }

        return false;
    }

    /**
     * Determine whether the user can create a report card.
     */
    public function create(User $user): bool
    {
        if (!$user->isAccountActive()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isGuru() && $user->guru !== null && $user->guru->isActive();
    }

    /**
     * Determine whether the user can update the report card.
     */
    public function update(User $user, RaporSiswa $rapor): bool
    {
        if (!$user->isAccountActive()) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'guru' && $user->guru && $user->guru->isActive()) {
            return $rapor->kelas
                && $rapor->kelas->wali_kelas_id !== null
                && (int) $rapor->kelas->wali_kelas_id === (int) $user->guru->id;
        }

        return false;
    }

    /**
     * Determine whether the user can publish the report card.
     */
    public function publish(User $user, RaporSiswa $rapor): bool
    {
        return $this->update($user, $rapor);
    }

    /**
     * Determine whether the user can correct attendance via the report card.
     */
    public function koreksiPresensi(User $user, RaporSiswa $rapor): bool
    {
        return $this->update($user, $rapor);
    }

    /**
     * Determine whether the user can submit revisions.
     */
    public function revisi(User $user, RaporSiswa $rapor): bool
    {
        return $this->update($user, $rapor);
    }
}
