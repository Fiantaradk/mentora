<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  Request  $request
     * @return Response
     */
    public function toResponse($request)
    {
        $user = $request->user();

        if ($user) {
            $user->load('roles');

            // Jika user memiliki lebih dari 1 role, arahkan langsung ke halaman pilih role
            if ($user->roles->count() > 1) {
                session()->forget('active_role_id');

                if ($request->wantsJson()) {
                    return response()->json(['redirect' => route('pilih-role.index')]);
                }

                return redirect()->route('pilih-role.index');
            }

            // Jika hanya memiliki 1 role, langsung set role tersebut sebagai aktif
            if ($user->roles->count() === 1) {
                session(['active_role_id' => $user->roles->first()->id]);
            }
        }

        return $request->wantsJson()
            ? response()->json(['redirect' => route('dashboard')])
            : redirect()->intended(route('dashboard'));
    }
}
