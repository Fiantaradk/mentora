<?php

namespace Tests\Unit;

use App\Enums\Role;
use PHPUnit\Framework\TestCase;

class RoleTest extends TestCase
{
    public function test_role_enum_cases_and_values(): void
    {
        $values = Role::values();

        $this->assertContains('Admin', $values);
        $this->assertContains('Dosen', $values);
        $this->assertContains('Koordinator', $values);
        $this->assertContains('Mahasiswa', $values);
        $this->assertContains('Umum', $values);
        $this->assertCount(5, $values);
    }

    public function test_role_enum_cases(): void
    {
        $this->assertSame('Admin', Role::Admin->value);
        $this->assertSame('Dosen', Role::Dosen->value);
        $this->assertSame('Koordinator', Role::Koordinator->value);
        $this->assertSame('Mahasiswa', Role::Mahasiswa->value);
        $this->assertSame('Umum', Role::Umum->value);
    }
}
