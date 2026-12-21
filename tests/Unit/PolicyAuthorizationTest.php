<?php

namespace Tests\Unit;

use App\Models\FormKP;
use App\Models\FormMBKM;
use App\Models\User;
use App\Policies\FormKpPolicy;
use App\Policies\FormMbkmPolicy;
use PHPUnit\Framework\TestCase;

class PolicyAuthorizationTest extends TestCase
{
    public function test_form_kp_policy_update_authorization(): void
    {
        $policy = new FormKpPolicy();

        $owner = new User();
        $owner->id = 10;
        $owner->setRelation('roles', collect());

        $other = new User();
        $other->id = 99;
        $other->setRelation('roles', collect());

        $form = new FormKP();
        $form->mahasiswa_id = 10;

        $this->assertTrue($policy->update($owner, $form));
        $this->assertFalse($policy->update($other, $form));
    }

    public function test_form_mbkm_policy_update_authorization(): void
    {
        $policy = new FormMbkmPolicy();

        $owner = new User();
        $owner->id = 5;
        $owner->setRelation('roles', collect());

        $other = new User();
        $other->id = 12;
        $other->setRelation('roles', collect());

        $form = new FormMBKM();
        $form->mahasiswa_id = 5;

        $this->assertTrue($policy->update($owner, $form));
        $this->assertFalse($policy->update($other, $form));
    }
}
