<?php

namespace App\Policies;

use App\Models\Kelas;
use App\Models\User;

class KelasPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAccountActive() && ($user->isAdmin() || $user->isGuru());
    }

    public function view(User $user, Kelas $kelas): bool
    {
        return $user->isAccountActive() && ($user->isAdmin() || $user->isGuru());
    }

    public function create(User $user): bool
    {
        return $user->isAccountActive() && ($user->isAdmin() || $user->canManageTeachers());
    }

    public function update(User $user, Kelas $kelas): bool
    {
        // Hanya Administrator yang boleh mengubah data kelas / penugasan wali kelas
        // untuk mencegah guru memindahkan wali_kelas_id ke dirinya sendiri.
        return $user->isAccountActive() && $user->isAdmin();
    }

    public function delete(User $user, Kelas $kelas): bool
    {
        return $user->isAccountActive() && $user->isAdmin();
    }
}
