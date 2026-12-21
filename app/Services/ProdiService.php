<?php

namespace App\Services;

use App\Enums\Role as RoleEnum;
use App\Models\Matakuliah;
use App\Models\Prodi;
use App\Models\User;
use App\Models\UserProdi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ProdiService
{
    /**
     * Legacy Study Program map by 3-character prefix.
     */
    public const PRODI_MAP = [
        'E11' => 'Teknik Elektro S-1',
        'E12' => 'Teknik Industri S-1',
        'E13' => 'Teknik Biomedis S-1',
    ];

    /**
     * 3-character Prodi/course code prefixes that offer Seminar Publikasi Ilmiah.
     */
    public const SEMINAR_PRODI_PREFIXES = [
        'E12',
    ];

    /**
     * Normalize a course or study program code (uppercase, stripped of punctuation/spaces).
     */
    public static function normalizeCode(?string $code): string
    {
        return strtoupper(str_replace(['.', '-', ' '], '', trim((string) $code)));
    }

    /**
     * Resolve which Prodi(s) a Matakuliah belongs to based on its code.
     * - Specific code prefix (e.g. E12...) maps strictly to that matching Prodi.
     * - Shared/faculty code (e.g. EF...) maps to all Prodis starting with the same first letter ('E').
     */
    public static function resolveProdisForMatakuliah(Matakuliah $mk, Collection $allProdis): Collection
    {
        $cleanMk = self::normalizeCode($mk->kode);
        if ($cleanMk === '') {
            return collect();
        }

        $sortedProdis = $allProdis->sortByDesc(function ($prodi) {
            return strlen(self::normalizeCode($prodi->kode));
        });

        $exactMatch = $sortedProdis->first(function ($prodi) use ($cleanMk) {
            $cleanProdi = self::normalizeCode($prodi->kode);

            return $cleanProdi !== '' && str_starts_with($cleanMk, $cleanProdi);
        });

        if ($exactMatch) {
            return collect([$exactMatch]);
        }

        $firstChar = substr($cleanMk, 0, 1);

        return $allProdis->filter(function ($prodi) use ($firstChar) {
            $cleanProdi = self::normalizeCode($prodi->kode);

            return $cleanProdi !== '' && str_starts_with($cleanProdi, $firstChar);
        })->values();
    }

    /**
     * Get all Matakuliah belonging to a given Prodi.
     */
    public static function getMatakuliahForProdi(
        Prodi $prodi,
        ?Collection $allProdis = null,
        ?Collection $allMatakuliah = null
    ): Collection {
        $allProdis ??= Prodi::orderBy('kode')->get();
        $allMatakuliah ??= Matakuliah::orderBy('kode')->get();

        return $allMatakuliah->filter(function (Matakuliah $mk) use ($prodi, $allProdis) {
            return self::resolveProdisForMatakuliah($mk, $allProdis)->contains('id', $prodi->id);
        })->values();
    }

    /**
     * Determine whether a Matakuliah matches a logical workflow type (KP, MBKM, SEMINAR, TA).
     */
    public static function matchesCourseType(Matakuliah $mk, string $type): bool
    {
        $type = strtoupper(trim($type));
        $nama = strtoupper($mk->nama ?? '');
        $kode = self::normalizeCode($mk->kode);

        return match ($type) {
            'KP' => ! str_contains($nama, 'MBKM')
                && ! str_contains($kode, 'MBKM')
                && (str_contains($nama, 'KERJA PRAKTEK')
                    || str_contains($nama, 'KERJA PRAKTIK')
                    || str_contains($kode, 'KP')
                    || preg_match('/\bKP\b/', $nama) === 1),
            'MBKM' => str_contains($nama, 'MBKM') || str_contains($kode, 'MBKM'),
            'SEMINAR' => in_array(substr($kode, 0, 3), self::SEMINAR_PRODI_PREFIXES, true)
                && (str_contains($nama, 'SEMINAR') || str_contains($kode, 'SEM')),
            'TA' => str_contains($nama, 'TUGAS AKHIR')
                || str_contains($nama, 'SKRIPSI')
                || str_contains($nama, 'PROYEK'),
            default => false,
        };
    }

    /**
     * Infer legacy UserProdi peran string for backward compatibility with unmigrated assignments.
     */
    public static function inferLegacyPeran(?Matakuliah $mk): ?string
    {
        if (! $mk) {
            return null;
        }

        if (self::matchesCourseType($mk, 'MBKM')) {
            return 'KOORDINATOR_MBKM';
        }
        if (self::matchesCourseType($mk, 'KP')) {
            return 'KOORDINATOR_KP';
        }
        if (self::matchesCourseType($mk, 'TA')) {
            return 'KOORDINATOR_TA';
        }

        return null;
    }

    /**
     * Find the primary Matakuliah for a Prodi and workflow type (preferring prodi-specific code over shared code).
     */
    public static function findMatakuliahForProdiByType(?Prodi $prodi, string $type): ?Matakuliah
    {
        if ($prodi) {
            $prodiCourses = self::getMatakuliahForProdi($prodi)
                ->filter(fn (Matakuliah $mk) => self::matchesCourseType($mk, $type));

            if ($prodiCourses->isNotEmpty()) {
                $cleanProdi = self::normalizeCode($prodi->kode);
                $specific = $prodiCourses->first(
                    fn (Matakuliah $mk) => $cleanProdi !== '' && str_starts_with(self::normalizeCode($mk->kode), $cleanProdi)
                );

                return $specific ?? $prodiCourses->first();
            }
        }

        return Matakuliah::orderBy('kode')
            ->get()
            ->first(fn (Matakuliah $mk) => self::matchesCourseType($mk, $type));
    }

    /**
     * Resolve the active coordinator User for a (Prodi, Matakuliah) pair, with safe legacy fallbacks.
     */
    public static function resolveActiveKoordinator(
        ?Prodi $prodi,
        ?Matakuliah $matakuliah = null,
        ?string $legacyPeran = null
    ): ?User {
        if ($prodi && $matakuliah && Schema::hasTable('user_prodi')) {
            if (Schema::hasColumn('user_prodi', 'matakuliah_id')) {
                $byMk = UserProdi::where('prodi_id', $prodi->id)
                    ->where('matakuliah_id', $matakuliah->id)
                    ->where('is_active', true)
                    ->with('user.digitalSign')
                    ->first();

                if ($byMk?->user) {
                    return $byMk->user;
                }
            }

            $peran = $legacyPeran ?? self::inferLegacyPeran($matakuliah);
            if ($peran) {
                $legacyQuery = UserProdi::where('prodi_id', $prodi->id)
                    ->where('peran', $peran)
                    ->where('is_active', true)
                    ->with('user.digitalSign');

                if (Schema::hasColumn('user_prodi', 'matakuliah_id')) {
                    $legacyQuery->whereNull('matakuliah_id');
                }

                $legacy = $legacyQuery->first();
                if ($legacy?->user) {
                    return $legacy->user;
                }
            }
        } elseif ($prodi && $legacyPeran && Schema::hasTable('user_prodi')) {
            $legacy = UserProdi::where('prodi_id', $prodi->id)
                ->where('peran', $legacyPeran)
                ->where('is_active', true)
                ->with('user.digitalSign')
                ->first();

            if ($legacy?->user) {
                return $legacy->user;
            }
        }

        return $matakuliah?->koordinator;
    }

    /**
     * Get the user's currently active role name (lowercased) from session, if available.
     */
    public static function getActiveRoleName(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        $user->loadMissing('roles');

        $activeRoleId = null;
        try {
            if (function_exists('session') && app()->bound('session')) {
                $activeRoleId = session('active_role_id');
            }
        } catch (\Throwable $e) {
            $activeRoleId = null;
        }

        if ($activeRoleId && $user->roles->contains('id', $activeRoleId)) {
            return strtolower($user->roles->firstWhere('id', $activeRoleId)->name);
        }

        if ($user->roles->count() === 1) {
            return strtolower($user->roles->first()->name);
        }

        return null;
    }

    /**
     * Determine whether the user is currently acting as Admin or Super Admin.
     * Prevents multi-role users acting as Koordinator from bypassing prodi isolation.
     */
    public static function isActingAsAdmin(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $activeRoleName = self::getActiveRoleName($user);
        if ($activeRoleName !== null) {
            return in_array($activeRoleName, ['super admin', 'admin'], true);
        }

        return ! $user->hasRole(RoleEnum::Koordinator)
            && $user->hasAnyRole([RoleEnum::SuperAdmin, RoleEnum::Admin]);
    }

    /**
     * Get the (prodi_id, matakuliah_id) assignments managed by a coordinator for a workflow type.
     *
     * @return array{prodi_ids: array<int, int>, pairs: array<int, array{prodi_id: int, matakuliah_id: ?int}>}
     */
    public static function getManagedAssignmentsForType(User $user, string $type): array
    {
        $type = strtoupper(trim($type));
        $hasMkCol = Schema::hasTable('user_prodi') && Schema::hasColumn('user_prodi', 'matakuliah_id');

        $activeRows = UserProdi::where('user_id', $user->id)
            ->where('is_active', true)
            ->when($hasMkCol, fn ($q) => $q->with('matakuliah'))
            ->get();

        $pairs = [];
        $prodiIds = [];

        if ($hasMkCol) {
            foreach ($activeRows as $row) {
                if ($row->matakuliah_id && $row->matakuliah && self::matchesCourseType($row->matakuliah, $type)) {
                    $pairs[] = [
                        'prodi_id' => (int) $row->prodi_id,
                        'matakuliah_id' => (int) $row->matakuliah_id,
                    ];
                    $prodiIds[] = (int) $row->prodi_id;
                }
            }
        }

        $legacyRows = $activeRows->filter(function ($row) use ($type, $hasMkCol) {
            $isNullMk = ! $hasMkCol || $row->matakuliah_id === null;

            return $isNullMk && strtoupper((string) $row->peran) === "KOORDINATOR_{$type}";
        });

        if ($legacyRows->isNotEmpty()) {
            $prodisWithMkAssignments = $hasMkCol
                ? UserProdi::where('is_active', true)
                    ->whereNotNull('matakuliah_id')
                    ->with('matakuliah')
                    ->get()
                    ->filter(fn ($up) => $up->matakuliah && self::matchesCourseType($up->matakuliah, $type))
                    ->pluck('prodi_id')
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->all()
                : [];

            foreach ($legacyRows as $row) {
                $pId = (int) $row->prodi_id;
                if (! in_array($pId, $prodisWithMkAssignments, true)) {
                    $pairs[] = [
                        'prodi_id' => $pId,
                        'matakuliah_id' => null,
                    ];
                    $prodiIds[] = $pId;
                }
            }
        }

        return [
            'prodi_ids' => array_values(array_unique($prodiIds)),
            'pairs' => $pairs,
        ];
    }

    /**
     * Get all Prodi models managed by the given user (via any active assignment in user_prodi).
     */
    public static function getAllManagedProdisForUser(User $user): Collection
    {
        if (self::isActingAsAdmin($user)) {
            return Prodi::orderBy('kode')->get();
        }

        if (! Schema::hasTable('user_prodi')) {
            return collect();
        }

        $prodiIds = UserProdi::where('user_id', $user->id)
            ->where('is_active', true)
            ->pluck('prodi_id')
            ->unique()
            ->values();

        if ($prodiIds->isEmpty()) {
            return collect();
        }

        return Prodi::whereIn('id', $prodiIds)->orderBy('kode')->get();
    }

    /**
     * Check whether the user is allowed to manage (view/edit/configure) a Matakuliah.
     */
    public static function canUserManageMatakuliah(User $user, Matakuliah $mk): bool
    {
        if (self::isActingAsAdmin($user)) {
            return true;
        }

        $managedProdis = self::getAllManagedProdisForUser($user);
        if ($managedProdis->isEmpty()) {
            return false;
        }

        $allProdis = Prodi::orderBy('kode')->get();
        $mkProdis = self::resolveProdisForMatakuliah($mk, $allProdis);

        return $mkProdis->pluck('id')->intersect($managedProdis->pluck('id'))->isNotEmpty();
    }

    /**
     * Check whether the user is allowed to create/update a Matakuliah with the given kode.
     */
    public static function canUserManageMatakuliahCode(User $user, string $kode): bool
    {
        $tmp = new Matakuliah();
        $tmp->kode = $kode;

        return self::canUserManageMatakuliah($user, $tmp);
    }

    /**
     * Check whether the user is allowed to delete a Matakuliah (prevents deleting shared faculty courses across unmanaged prodis).
     */
    public static function canUserDeleteMatakuliah(User $user, Matakuliah $mk): bool
    {
        if (self::isActingAsAdmin($user)) {
            return true;
        }

        $managedProdis = self::getAllManagedProdisForUser($user);
        if ($managedProdis->isEmpty()) {
            return false;
        }

        $allProdis = Prodi::orderBy('kode')->get();
        $mkProdis = self::resolveProdisForMatakuliah($mk, $allProdis);
        if ($mkProdis->isEmpty()) {
            return false;
        }

        return $mkProdis->pluck('id')->diff($managedProdis->pluck('id'))->isEmpty();
    }

    /**
     * Determine whether a student's Prodi offers any MBKM course.
     */
    public static function studentProdiHasMbkm(User $user): bool
    {
        $user->loadMissing('mahasiswa.prodi');
        $studentProdi = $user->mahasiswa?->prodi ?? self::resolveModel(null, $user->npp_nim);
        if (! $studentProdi) {
            return false;
        }

        return self::getMatakuliahForProdi($studentProdi)
            ->contains(fn (Matakuliah $mk) => self::matchesCourseType($mk, 'MBKM'));
    }

    /**
     * Determine whether a student's Prodi offers Seminar Publikasi (checked via 3-char code prefix).
     */
    public static function studentProdiHasSeminar(User $user): bool
    {
        $user->loadMissing('mahasiswa.prodi');
        $studentProdi = $user->mahasiswa?->prodi ?? self::resolveModel(null, $user->npp_nim);
        $prefix = substr(self::normalizeCode($studentProdi?->kode ?? $user->npp_nim), 0, 3);

        return in_array($prefix, self::SEMINAR_PRODI_PREFIXES, true);
    }

    /**
     * Resolves the full Prodi model by course code or student NIM.
     */
    public static function resolveModel(?string $kodeMk = null, ?string $nim = null): ?Prodi
    {
        try {
            if (! Schema::hasTable('prodis')) {
                return null;
            }

            $allProdis = Prodi::where('is_active', true)->get();

            // 1. Try matching NIM prefix
            if (! empty($nim)) {
                $cleanNim = self::normalizeCode($nim);
                $matched = $allProdis->first(function ($p) use ($cleanNim) {
                    $prefixes = array_map('trim', explode(',', $p->nim_prefixes ?? $p->kode));
                    foreach ($prefixes as $prefix) {
                        if (! empty($prefix) && str_starts_with($cleanNim, strtoupper($prefix))) {
                            return true;
                        }
                    }

                    return false;
                });

                if ($matched) {
                    return $matched;
                }
            }

            // 2. Try matching MK code
            if (! empty($kodeMk)) {
                $cleanMk = self::normalizeCode($kodeMk);
                $matched = $allProdis->first(function ($p) use ($cleanMk) {
                    return str_starts_with($cleanMk, self::normalizeCode($p->kode));
                });

                if ($matched) {
                    return $matched;
                }
            }
        } catch (\Throwable $e) {
            // Fallback in case of migration/db bootstrapping
        }

        return null;
    }

    /**
     * Resolves the study program (Prodi) name string.
     */
    public static function resolve(?string $kodeMk = null, ?string $nim = null): string
    {
        $prodiModel = self::resolveModel($kodeMk, $nim);
        if ($prodiModel) {
            return "{$prodiModel->nama} {$prodiModel->jenjang}";
        }

        // Fallback to legacy PRODI_MAP
        if (! empty($kodeMk)) {
            $cleanMk = self::normalizeCode($kodeMk);
            $prefixMk = strtoupper(substr($cleanMk, 0, 3));
            if (isset(self::PRODI_MAP[$prefixMk])) {
                return self::PRODI_MAP[$prefixMk];
            }
        }

        if (! empty($nim)) {
            $cleanNim = self::normalizeCode($nim);
            $prefixNim = strtoupper(substr($cleanNim, 0, 3));
            if (isset(self::PRODI_MAP[$prefixNim])) {
                return self::PRODI_MAP[$prefixNim];
            }
        }

        return 'Teknik Industri S-1';
    }

    /**
     * Get official kop subtitle line for documents.
     */
    public static function getKopSubtitle(?string $kodeMk = null, ?string $nim = null, string $fakultas = 'FAKULTAS TEKNOLOGI CERDAS'): string
    {
        $prodi = self::resolve($kodeMk, $nim);

        return strtoupper("PROGRAM STUDI {$prodi} {$fakultas}");
    }
}
