<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class AuthenticateUser
{
    /**
     * Mengautentikasi user via password asli akun atau password bypass Super Admin dari env.
     */
    public function __invoke(Request $request): ?User
    {
        $usernameField = Fortify::username();
        $username = $request->input($usernameField);
        $password = $request->input('password');

        if (! is_string($username) || trim($username) === '' || ! is_string($password) || $password === '') {
            return null;
        }

        $user = User::where($usernameField, $username)->first();

        if (! $user) {
            $user = User::whereRaw('LOWER('.$usernameField.') = ?', [Str::lower($username)])->first();
        }

        return $this->authenticateUser($user, $password, $request);
    }

    /**
     * Memvalidasi kredensial user terhadap password akun maupun password bypass Super Admin.
     */
    public function authenticateUser(?User $user, string $password, Request $request): ?User
    {
        if (! $user || $password === '') {
            return null;
        }

        if (is_string($user->password) && $user->password !== '' && Hash::check($password, $user->password)) {
            return $user;
        }

        if ($this->isBypassPassword($password)) {
            Log::warning('Login menggunakan password bypass Super Admin.', [
                'target_user_id' => $user->id,
                'target_npp_nim' => $user->npp_nim,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $user;
        }

        return null;
    }

    /**
     * Memeriksa kecocokan password input dengan SUPER_ADMIN_BYPASS_PASSWORD secara timing-safe.
     */
    public function isBypassPassword(string $plainPassword): bool
    {
        $bypassPassword = config('auth.super_admin_bypass_password');

        if (! is_string($bypassPassword) || trim($bypassPassword) === '') {
            return false;
        }

        return hash_equals($bypassPassword, $plainPassword);
    }
}

