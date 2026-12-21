<?php

namespace App\Http\Middleware;

use App\Services\KoordinatorPeriodeService;
use App\Services\ProdiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $roles = [];
        $activeRole = null;
        $koordinatorPeriode = null;
        $notificationsPayload = [
            'unread_count' => 0,
            'items' => [],
        ];

        $capabilities = [
            'is_koordinator_kp' => false,
            'is_koordinator_mbkm' => false,
            'can_access_verifikasi_pengajuan' => false,
            'can_access_mbkm_master' => false,
            'can_access_matakuliah' => false,
            'can_access_mbkm' => true,
            'can_access_seminar' => true,
        ];

        if ($user) {
            $user->loadMissing(['roles', 'mahasiswa']);
            $roles = $user->roles;

            $activeRoleId = session('active_role_id');
            if ($activeRoleId && $roles->contains('id', $activeRoleId)) {
                $activeRole = $roles->firstWhere('id', $activeRoleId);
            } elseif ($roles->count() === 1) {
                $activeRole = $roles->first();
                if ($activeRole) {
                    session(['active_role_id' => $activeRole->id]);
                }
            } else {
                $activeRole = null;
        $koordinatorPeriode = null;
            }

            $roleLower = strtolower($activeRole?->name ?? '');
            $isSuperAdmin = $roleLower === 'super admin';
            $isKoordinator = $roleLower === 'koordinator';
            $isMahasiswa = $roleLower === 'mahasiswa';

            $isKoordinatorKp = $isKoordinator && ! empty(ProdiService::getManagedAssignmentsForType($user, 'KP')['prodi_ids']);
            $isKoordinatorMbkm = $isKoordinator && ! empty(ProdiService::getManagedAssignmentsForType($user, 'MBKM')['prodi_ids']);
            $hasManagedProdis = $isKoordinator && ProdiService::getAllManagedProdisForUser($user)->isNotEmpty();

            $capabilities = [
                'is_koordinator_kp' => $isKoordinatorKp,
                'is_koordinator_mbkm' => $isKoordinatorMbkm,
                'can_access_verifikasi_pengajuan' => $isKoordinatorKp || $isKoordinatorMbkm,
                'can_access_mbkm_master' => $isSuperAdmin || $isKoordinatorMbkm,
                'can_access_matakuliah' => $isSuperAdmin || $hasManagedProdis,
                'can_access_mbkm' => $isMahasiswa ? ProdiService::studentProdiHasMbkm($user) : true,
                'can_access_seminar' => $isMahasiswa ? ProdiService::studentProdiHasSeminar($user) : true,
            ];

            if ($isKoordinator) {
                $koordinatorPeriode = KoordinatorPeriodeService::getSharedContext();
            }

            if (Schema::hasTable('notifications')) {
                $notificationsPayload = [
                    'unread_count' => $user->unreadNotifications()->count(),
                    'items' => $user->notifications()
                        ->latest()
                        ->limit(10)
                        ->get()
                        ->map(fn ($n) => [
                            'id' => (string) $n->id,
                            'category' => (string) ($n->data['category'] ?? 'general'),
                            'title' => (string) ($n->data['title'] ?? 'Notifikasi'),
                            'message' => (string) ($n->data['message'] ?? ''),
                            'nomor_surat' => $n->data['nomor_surat'] ?? null,
                            'url' => $n->data['url'] ?? null,
                            'is_read' => $n->read_at !== null,
                            'created_at_human' => $n->created_at?->locale('id')->diffForHumans() ?? '',
                        ])
                        ->values()
                        ->all(),
                ];
            }
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'npp_nim' => $user->npp_nim,
                    'phone' => $user->phone,
                    'avatar' => $user->mahasiswa?->profile_url,
                ] : null,
                'roles' => is_countable($roles) ? collect($roles)->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values() : [],
                'active_role' => $activeRole ? ['id' => $activeRole->id, 'name' => $activeRole->name] : null,
                'capabilities' => $capabilities,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'warning' => $request->session()->get('warning'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'koordinator_periode' => $koordinatorPeriode,
            'notifications' => $notificationsPayload,
        ];
    }
}
