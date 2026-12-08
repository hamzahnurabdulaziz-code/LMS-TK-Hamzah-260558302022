<?php

namespace App\Policies;

use App\Models\User;
use App\Models\PenilaianSiswa;
use App\Models\Kelas;

class PenilaianPolicy
{
    /**
     * Determine whether the user can view any assessments.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAccountActive() && in_array($user->role, ['guru', 'admin'], true);
    }

    /**
     * Determine whether the user can create an assessment.
     * ATURAN MUTLAK: Hanya Guru yang berwenang. Admin & Wali Murid dilarang (403).
     */
    public function create(User $user, ?Kelas $kelas = null): bool
    {
        if (!$user->isAccountActive() || $user->role !== 'guru' || !$user->guru || !$user->guru->isActive()) {
            return false;
        }

        if ($kelas) {
            // Guru harus wali kelas atau memiliki kegiatan aktif pada kelas tersebut
            return (int) $kelas->wali_kelas_id === (int) $user->guru->id
                || $kelas->kegiatans()->where('guru_id', $user->guru->id)->exists();
        }

        return true;
    }

    /**
     * Determine whether the user can update the assessment.
     * Test 24: Guru lain yang tidak berwenang tidak dapat mengubah nilai kelas tersebut.
     */
    public function update(User $user, PenilaianSiswa $penilaian): bool
    {
        if (!$user->isAccountActive() || $user->role !== 'guru' || !$user->guru || !$user->guru->isActive()) {
            return false;
        }

        // Guru penilai langsung atau wali kelas dari siswa yang dinilai
        $kelas = $penilaian->kegiatan?->kelas ?: $penilaian->siswa?->kelasModel;
        return (int) $penilaian->guru_id === (int) $user->guru->id
            || ($kelas && (int) $kelas->wali_kelas_id === (int) $user->guru->id);
    }

    /**
     * Determine whether the user can delete the assessment.
     */
    public function delete(User $user, PenilaianSiswa $penilaian): bool
    {
        return $this->update($user, $penilaian);
    }
}
