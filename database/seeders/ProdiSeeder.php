<?php

namespace Database\Seeders;

use App\Models\Prodi;
use Illuminate\Database\Seeder;

class ProdiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Seed initial 3 prodis from existing application map.
     */
    public function run(): void
    {
        $prodis = [
            [
                'kode' => 'E11',
                'nama' => 'Teknik Elektro',
                'jenjang' => 'S1',
                'fakultas' => 'Teknologi Cerdas',
                'nim_prefixes' => 'E11',
                'kode_surat' => 'FT-TE',
                'format_nomor_surat' => '{NO}/UN.FT.TE/KP/{BULAN}/{TAHUN}',
                'is_active' => true,
            ],
            [
                'kode' => 'E12',
                'nama' => 'Teknik Industri',
                'jenjang' => 'S1',
                'fakultas' => 'Teknologi Cerdas',
                'nim_prefixes' => 'E12',
                'kode_surat' => 'FT-TI',
                'format_nomor_surat' => '{NO}/UN.FT.TI/KP/{BULAN}/{TAHUN}',
                'is_active' => true,
            ],
            [
                'kode' => 'E13',
                'nama' => 'Teknik Biomedis',
                'jenjang' => 'S1',
                'fakultas' => 'Teknologi Cerdas',
                'nim_prefixes' => 'E13',
                'kode_surat' => 'FT-TB',
                'format_nomor_surat' => '{NO}/UN.FT.TB/KP/{BULAN}/{TAHUN}',
                'is_active' => true,
            ],
        ];

        foreach ($prodis as $data) {
            Prodi::updateOrCreate(
                ['kode' => $data['kode']],
                $data
            );
        }
    }
}

