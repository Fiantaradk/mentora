<?php

namespace Database\Seeders;

use App\Models\FormKP;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\User;
use App\Models\UserProdi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BackfillProdiDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Safely backfills prodi_id to existing Mahasiswa and FormKP records without modifying other data.
     */
    public function run(): void
    {
        $allProdis = Prodi::all();

        // 1. Backfill Mahasiswa prodi_id
        $mahasiswaList = Mahasiswa::with('user')->whereNull('prodi_id')->get();
        $mhsCount = 0;
        foreach ($mahasiswaList as $mhs) {
            $nim = $mhs->user?->npp_nim;
            if (! $nim) {
                continue;
            }

            $cleanNim = strtoupper(str_replace(['.', '-', ' '], '', trim($nim)));
            $matchedProdi = $allProdis->first(function ($p) use ($cleanNim) {
                $prefixes = array_map('trim', explode(',', $p->nim_prefixes ?? $p->kode));
                foreach ($prefixes as $prefix) {
                    if (str_starts_with($cleanNim, strtoupper($prefix))) {
                        return true;
                    }
                }

                return false;
            });

            if ($matchedProdi) {
                $mhs->update(['prodi_id' => $matchedProdi->id]);
                $mhsCount++;
            }
        }

        // 2. Backfill FormKP prodi_id
        $formKps = FormKP::with('mahasiswa.mahasiswa')->whereNull('prodi_id')->get();
        $kpCount = 0;
        foreach ($formKps as $kp) {
            $prodiId = $kp->mahasiswa?->mahasiswa?->prodi_id;
            if (! $prodiId) {
                $nim = $kp->mahasiswa?->npp_nim;
                if ($nim) {
                    $cleanNim = strtoupper(str_replace(['.', '-', ' '], '', trim($nim)));
                    $matchedProdi = $allProdis->first(function ($p) use ($cleanNim) {
                        $prefixes = array_map('trim', explode(',', $p->nim_prefixes ?? $p->kode));
                        foreach ($prefixes as $prefix) {
                            if (str_starts_with($cleanNim, strtoupper($prefix))) {
                                return true;
                            }
                        }

                        return false;
                    });
                    $prodiId = $matchedProdi?->id;
                }
            }

            if ($prodiId) {
                $kp->update(['prodi_id' => $prodiId]);
                $kpCount++;
            }
        }

        // 3. Connect existing Koordinator users to initial prodis in user_prodi
        $koordinatorUsers = User::whereHas('roles', fn ($q) => $q->where('name', 'Koordinator'))->get();
        foreach ($koordinatorUsers as $koorUser) {
            foreach ($allProdis as $prodi) {
                UserProdi::firstOrCreate(
                    [
                        'user_id' => $koorUser->id,
                        'prodi_id' => $prodi->id,
                        'peran' => 'KOORDINATOR_KP',
                    ],
                    [
                        'is_active' => true,
                    ]
                );
            }
        }

        // 4. Ensure Super Admin role is attached to the first Admin user
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin']);
        $firstAdmin = User::whereHas('roles', fn ($q) => $q->where('name', 'Admin'))->first();
        if ($firstAdmin && ! $firstAdmin->hasRole('Super Admin')) {
            $firstAdmin->roles()->syncWithoutDetaching([$superAdminRole->id]);
        }

        $this->command?->info("Backfill complete: {$mhsCount} mahasiswa and {$kpCount} FormKP linked to prodi.");
    }
}

