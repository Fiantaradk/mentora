<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\FormMBKM;
use App\Models\User;
use App\Services\ProdiService;

class FormMbkmPolicy
{
    /**
     * Determine if the given user can verify the MBKM application as Koordinator.
     */
    public function verifyByKoordinator(User $user, FormMBKM $formMbkm): bool
    {
        if (ProdiService::isActingAsAdmin($user)) {
            return true;
        }

        if (! $user->hasRole(Role::Koordinator)) {
            return false;
        }

        $prodiId = $formMbkm->prodi_id ?? ProdiService::resolveModel(null, $formMbkm->nim)?->id;
        if ($prodiId) {
            return $user->isKoordinatorForProdi((int) $prodiId, 'MBKM');
        }

        return (int) $formMbkm->koordinator_id === (int) $user->id;
    }

    /**
     * Determine if the student can update their MBKM application.
     */
    public function update(User $user, FormMBKM $formMbkm): bool
    {
        if ($user->hasRole(Role::Admin)) {
            return true;
        }

        return (int) $formMbkm->mahasiswa_id === (int) $user->id;
    }
}
