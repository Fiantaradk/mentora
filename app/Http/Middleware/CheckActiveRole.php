<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckActiveRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $user->loadMissing('roles');

        $activeRoleId = session('active_role_id');
        $activeRole = null;

        if ($activeRoleId && $user->roles->contains('id', $activeRoleId)) {
            $activeRole = $user->roles->firstWhere('id', $activeRoleId);
        } elseif ($user->roles->count() === 1) {
            $activeRole = $user->roles->first();
            if ($activeRole) {
                session(['active_role_id' => $activeRole->id]);
            }
        } elseif ($user->roles->count() > 1) {
            if (! $request->routeIs('pilih-role.*')) {
                return redirect()->route('pilih-role.index');
            }
        }

        if (! $activeRole && ! $request->routeIs('pilih-role.*')) {
            return redirect()->route('pilih-role.index');
        }

        $allowedRoles = array_map('strtolower', $roles);
        $currentRoleName = strtolower($activeRole->name);

        if (! in_array($currentRoleName, $allowedRoles, true)) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Akses ditolak untuk peran ini.'], 403);
            }

            return redirect()->route('dashboard')->with('error', "Peran aktif Anda ({$activeRole->name}) tidak memiliki akses ke halaman tersebut.");
        }

        return $next($request);
    }
}
