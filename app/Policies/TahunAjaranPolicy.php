<?php

namespace App\Policies;

use App\Models\User;
use App\Models\TahunAjaran;

class TahunAjaranPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAccountActive() && in_array($user->role, ['guru', 'admin'], true);
    }

    public function view(User $user, TahunAjaran $tahunAjaran): bool
    {
        return $user->isAccountActive() && in_array($user->role, ['guru', 'admin'], true);
    }

    public function create(User $user): bool
    {
        return $user->isAccountActive() && $user->isAdmin();
    }

    public function update(User $user, TahunAjaran $tahunAjaran): bool
    {
        return $user->isAccountActive() && $user->isAdmin();
    }

    public function delete(User $user, TahunAjaran $tahunAjaran): bool
    {
        return $user->isAccountActive() && $user->isAdmin();
    }
}
