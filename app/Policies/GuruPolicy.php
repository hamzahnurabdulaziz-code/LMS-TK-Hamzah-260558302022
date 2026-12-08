<?php

namespace App\Policies;

use App\Models\Guru;
use App\Models\User;

class GuruPolicy
{
    public function viewAny(User $user): bool
    {
        if (!$user->isAccountActive()) {
            return false;
        }

        return $user->isAdmin() || $user->isGuru();
    }

    public function view(User $user, Guru $guru): bool
    {
        if (!$user->isAccountActive()) {
            return false;
        }

        if ($user->canManageTeachers()) {
            return true;
        }

        return $user->isGuru() && ((int) ($user->guru?->id ?? 0) === (int) $guru->id || $guru->isActive());
    }

    public function create(User $user): bool
    {
        return $user->canManageTeachers();
    }

    public function update(User $user, Guru $guru): bool
    {
        if (!$user->isAccountActive()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->canManageTeachers()) {
            return !$guru->user || !$guru->user->isAdmin();
        }

        // Guru biasa hanya dapat memperbarui profil miliknya sendiri selama berstatus aktif
        return $user->isGuru() && (int) ($user->guru?->id ?? 0) === (int) $guru->id && $guru->isActive();
    }

    public function deactivate(User $user, Guru $guru): bool
    {
        if (!$user->canManageTeachers()) {
            return false;
        }

        if ((int) ($user->guru?->id ?? 0) === (int) $guru->id) {
            return false;
        }

        return !$guru->user || !$guru->user->isAdmin();
    }

    public function archive(User $user, Guru $guru): bool
    {
        return $this->deactivate($user, $guru);
    }

    public function restore(User $user, Guru $guru): bool
    {
        if (!$user->canManageTeachers()) {
            return false;
        }

        return $user->isAdmin() || !$guru->user || !$guru->user->isAdmin();
    }

    public function delete(User $user, Guru $guru): bool
    {
        if (!$user->isAdmin() || !$user->isAccountActive()) {
            return false;
        }

        if ((int) ($user->guru?->id ?? 0) === (int) $guru->id) {
            return false;
        }

        return !$guru->user || !$guru->user->isAdmin();
    }

    public function import(User $user): bool
    {
        return $user->canManageTeachers();
    }

    public function export(User $user): bool
    {
        return $user->canManageTeachers();
    }

    public function assignWaliKelas(User $user): bool
    {
        return $user->canManageTeachers();
    }

    public function invite(User $user, Guru $guru): bool
    {
        return $user->canManageTeachers() && (!$guru->user || !$guru->user->isAdmin());
    }

    public function managePermissions(User $user, Guru $guru): bool
    {
        return $user->isAdmin() && $user->isAccountActive() && (!$guru->user || !$guru->user->isAdmin());
    }
}
