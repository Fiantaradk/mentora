<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'Super Admin';
    case Admin = 'Admin';
    case Dosen = 'Dosen';
    case Koordinator = 'Koordinator';
    case Mahasiswa = 'Mahasiswa';
    case Umum = 'Umum';

    /**
     * Get all role string values.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
