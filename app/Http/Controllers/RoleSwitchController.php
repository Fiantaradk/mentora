<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class RoleSwitchController extends Controller
{
    /**
     * Show the role selection page.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $user->load('roles');

        return Inertia::render('PilihRole', [
            'roles' => $user->roles,
            'activeRole' => session('active_role_id')
                ? $user->roles->firstWhere('id', session('active_role_id'))
                : $user->roles->first(),
        ]);
    }

    /**
     * Switch active role in session.
     */
    public function switch(Request $request)
    {
        $request->validate([
            'role_id' => 'required|exists:roles,id',
        ]);

        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $user->load('roles');

        $role = $user->roles->firstWhere('id', $request->role_id);
        if (! $role) {
            return back()->with('error', 'Anda tidak memiliki akses ke peran tersebut.');
        }

        session(['active_role_id' => $role->id]);

        return redirect()->route('dashboard')->with('success', "Berhasil berganti ke peran {$role->name}.");
    }
}
