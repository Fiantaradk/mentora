<?php

namespace App\Services;

use App\Models\AcademicInfo;
use App\Models\DigitalSign;
use App\Models\Mahasiswa;
use App\Models\Matakuliah;
use App\Models\PeriodeAkademik;
use App\Models\RegistrasiMk;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    /**
     * Get form options for creating or editing users.
     */
    public function getFormOptions(): array
    {
        return [
            'roles' => Role::all(),
            'dosen' => User::select('id', 'name', 'npp_nim')->get(),
            'matakuliah' => Matakuliah::select('id', 'kode', 'nama')->orderBy('kode')->get(),
            'periode' => PeriodeAkademik::select('id', 'tahun_ajaran', 'semester', 'is_active')
                ->orderBy('tahun_ajaran', 'desc')
                ->orderBy('semester', 'desc')
                ->get(),
        ];
    }

    /**
     * Create a new user with associated relations.
     */
    public function createUser(array $validated, Request $request): User
    {
        return DB::transaction(function () use ($validated, $request) {
            $user = User::create([
                'name' => $validated['name'],
                'npp_nim' => $validated['npp_nim'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $selectedRoles = Role::whereIn('id', $validated['role_ids'])->get();
            $user->roles()->sync($selectedRoles->pluck('id'));

            $hasMahasiswaRole = $selectedRoles->contains(fn ($role) => strtolower($role->name) === 'mahasiswa');
            $hasNonMahasiswaRole = $selectedRoles->contains(fn ($role) => strtolower($role->name) !== 'mahasiswa');

            if ($hasMahasiswaRole) {
                $mahasiswa = Mahasiswa::create([
                    'user_id' => $user->id,
                    'pembimbing_id' => $validated['pembimbing_id'] ?? null,
                    'tempat_lahir' => $validated['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
                    'profile' => $validated['profile'] ?? null,
                ]);

                AcademicInfo::create([
                    'mahasiswa_id' => $mahasiswa->id,
                    'semester' => $validated['semester'] ?? null,
                    'sks' => $validated['sks'] ?? null,
                    'ipk' => $validated['ipk'] ?? null,
                    'lulus_statistika' => $request->boolean('lulus_statistika'),
                    'ambil_metopel' => $request->boolean('ambil_metopel'),
                    'ambil_ppt_2' => $request->boolean('ambil_ppt_2'),
                ]);

                if (! empty($validated['registrasi_mk'])) {
                    foreach ($validated['registrasi_mk'] as $reg) {
                        RegistrasiMk::create([
                            'user_id' => $user->id,
                            'matakuliah_id' => $reg['matakuliah_id'],
                            'periode_id' => $reg['periode_id'],
                        ]);
                    }
                }
            }

            $diskName = config('filesystems.default', 'public');

            if ($hasNonMahasiswaRole) {
                $signaturePath = null;
                if ($request->hasFile('signature')) {
                    $signaturePath = $request->file('signature')->store('signatures', $diskName);
                }

                DigitalSign::create([
                    'user_id' => $user->id,
                    'signature' => $signaturePath,
                ]);
            }

            return $user;
        });
    }

    /**
     * Update an existing user with associated relations.
     */
    public function updateUser(User $user, array $validated, Request $request): User
    {
        return DB::transaction(function () use ($user, $validated, $request) {
            $userData = [
                'name' => $validated['name'],
                'npp_nim' => $validated['npp_nim'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'],
            ];

            if (! empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $user->update($userData);

            $selectedRoles = Role::whereIn('id', $validated['role_ids'])->get();
            $user->roles()->sync($selectedRoles->pluck('id'));

            $hasMahasiswaRole = $selectedRoles->contains(fn ($role) => strtolower($role->name) === 'mahasiswa');
            $hasNonMahasiswaRole = $selectedRoles->contains(fn ($role) => strtolower($role->name) !== 'mahasiswa');

            if ($hasMahasiswaRole) {
                $mahasiswa = Mahasiswa::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'pembimbing_id' => $validated['pembimbing_id'] ?? null,
                        'tempat_lahir' => $validated['tempat_lahir'] ?? null,
                        'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
                        'profile' => $validated['profile'] ?? null,
                    ]
                );

                AcademicInfo::updateOrCreate(
                    ['mahasiswa_id' => $mahasiswa->id],
                    [
                        'semester' => $validated['semester'] ?? null,
                        'sks' => $validated['sks'] ?? null,
                        'ipk' => $validated['ipk'] ?? null,
                        'lulus_statistika' => $request->boolean('lulus_statistika'),
                        'ambil_metopel' => $request->boolean('ambil_metopel'),
                        'ambil_ppt_2' => $request->boolean('ambil_ppt_2'),
                    ]
                );

                $user->registrasiMk()->delete();
                if (! empty($validated['registrasi_mk'])) {
                    foreach ($validated['registrasi_mk'] as $reg) {
                        RegistrasiMk::create([
                            'user_id' => $user->id,
                            'matakuliah_id' => $reg['matakuliah_id'],
                            'periode_id' => $reg['periode_id'],
                        ]);
                    }
                }
            }

            $diskName = config('filesystems.default', 'public');
            if ($hasNonMahasiswaRole) {
                if ($request->hasFile('signature')) {
                    $signaturePath = $request->file('signature')->store('signatures', $diskName);
                    DigitalSign::updateOrCreate(
                        ['user_id' => $user->id],
                        ['signature' => $signaturePath]
                    );
                }
            }

            return $user;
        });
    }
}
