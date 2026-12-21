<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\FormKP;
use App\Models\User;
use App\Services\ProdiService;

class FormKpPolicy
{
    /**
     * Determine if the given user can verify the KP application as Koordinator.
     */
    public function verifyByKoordinator(User $user, FormKP $formKp): bool
    {
        if (ProdiService::isActingAsAdmin($user)) {
            return true;
        }

        if (! $user->hasRole(Role::Koordinator)) {
            return false;
        }

        if ($formKp->prodi_id) {
            return $user->isKoordinatorForProdi(
                (int) $formKp->prodi_id,
                'KP',
                $formKp->matakuliah_id ? (int) $formKp->matakuliah_id : null
            );
        }

        return (int) $formKp->koordinator_id === (int) $user->id;
    }

    /**
     * Determine if the given user can verify the KP application as Dosen Wali.
     */
    public function verifyByDosenWali(User $user, FormKP $formKp): bool
    {
        if ($user->hasRole(Role::Admin)) {
            return true;
        }

        return (int) $formKp->dosen_wali_id === (int) $user->id
            && $formKp->status === 'MENUNGGU_DOSEN_WALI';
    }

    /**
     * Determine if the given user can verify the KP application as Dosen Pembimbing.
     */
    public function verifyByDosenPembimbing(User $user, FormKP $formKp): bool
    {
        if ($user->hasRole(Role::Admin)) {
            return true;
        }

        return (int) $formKp->pembimbing_id === (int) $user->id
            && $formKp->status === 'MENUNGGU_DOSEN_PEMBIMBING';
    }

    /**
     * Determine if the student can update their KP application.
     */
    public function update(User $user, FormKP $formKp): bool
    {
        if ($user->hasRole(Role::Admin)) {
            return true;
        }

        return (int) $formKp->mahasiswa_id === (int) $user->id;
    }
}
