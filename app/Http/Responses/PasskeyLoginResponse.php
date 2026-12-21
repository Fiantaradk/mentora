<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class PasskeyLoginResponse implements PasskeyLoginResponseContract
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

            if ($user->roles->count() > 1) {
                session()->forget('active_role_id');
                $redirectUrl = route('pilih-role.index');

                if ($request->wantsJson()) {
                    return new JsonResponse(['redirect' => $redirectUrl], 200);
                }

                return redirect()->route('pilih-role.index');
            }

            if ($user->roles->count() === 1) {
                session(['active_role_id' => $user->roles->first()->id]);
            }
        }

        $redirectUrl = route('dashboard');

        if ($request->wantsJson()) {
            return new JsonResponse(['redirect' => $redirectUrl], 200);
        }

        return redirect()->intended($redirectUrl);
    }
}
