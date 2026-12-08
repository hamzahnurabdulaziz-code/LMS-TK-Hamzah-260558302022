<?php

namespace App\Policies;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;

class SiswaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAccountActive() && ($user->isAdmin() || $user->isGuru());
    }

    public function view(User $user, Siswa $siswa): bool
    {
        if (!$user->isAccountActive()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isGuru() && $user->guru && $user->guru->isActive()) {
            if ($siswa->kelas_id === null) {
                return $user->canManageTeachers();
            }
            $siswa->loadMissing('kelasModel');

            return $user->canManageTeachers()
                || (int) ($siswa->kelasModel?->wali_kelas_id ?? 0) === (int) $user->guru->id;
        }

        return false;
    }

    public function create(User $user, ?int $targetKelasId = null): bool
    {
        if (!$user->isAccountActive()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (!$user->isGuru() || !$user->guru) {
            return false;
        }

        if ($targetKelasId === null) {
            return (bool) $user->guru->can_manage_teachers
                || $user->guru->kelasAmpuan()->where('status', 'aktif')->exists();
        }

        $kelas = Kelas::find($targetKelasId);

        return $kelas !== null && (int) $kelas->wali_kelas_id === (int) $user->guru->id;
    }

    public function import(User $user): bool
    {
        return $this->create($user);
    }

    public function update(User $user, Siswa $siswa, ?int $targetKelasId = null): bool
    {
        if (!$user->isAccountActive()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (!$user->isGuru() || !$user->guru) {
            return false;
        }

        $siswa->loadMissing('kelasModel');
        if ($siswa->kelas_id === null || (int) ($siswa->kelasModel?->wali_kelas_id ?? 0) !== (int) $user->guru->id) {
            return false;
        }

        if ($targetKelasId !== null) {
            $targetKelas = Kelas::find($targetKelasId);

            return $targetKelas !== null && (int) $targetKelas->wali_kelas_id === (int) $user->guru->id;
        }

        return true;
    }

    public function delete(User $user, Siswa $siswa): bool
    {
        return $user->isAccountActive() && $user->isAdmin();
    }
}
