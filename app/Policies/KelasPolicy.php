<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Kelas;
use App\Models\User;

class KelasPolicy
{
    /**
     * Determine if the user can view/access the class.
     */
    public function view(User $user, Kelas $kelas): bool
    {
        if ($user->hasRole(Role::Admin)) {
            return true;
        }

        if ($user->hasRole(Role::Koordinator)) {
            $koordinatorMkIds = Kelas::where('koordinator_id', $user->id)
                ->pluck('matakuliah_id')
                ->filter()
                ->toArray();

            return (int) $kelas->koordinator_id === (int) $user->id
                || in_array((int) $kelas->matakuliah_id, $koordinatorMkIds, true);
        }

        if ($user->hasRole(Role::Dosen)) {
            return (int) $kelas->dosen_id === (int) $user->id;
        }

        return false;
    }
}
