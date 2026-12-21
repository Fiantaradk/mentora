<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\DigitalSign;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $user = User::with([
            'roles',
            'mahasiswa.pembimbing',
            'mahasiswa.academicInfo',
            'digitalSign',
        ])->findOrFail($request->user()->id);

        $roles = $user->roles;
        $isMahasiswa = $roles->contains(fn ($role) => strtolower($role->name) === 'mahasiswa') || $user->mahasiswa !== null;
        $isNonMahasiswa = $roles->contains(fn ($role) => strtolower($role->name) !== 'mahasiswa') || ! $isMahasiswa;

        return Inertia::render('settings/Profile', [
            'user' => $user,
            'isMahasiswa' => $isMahasiswa,
            'isNonMahasiswa' => $isNonMahasiswa,
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated, $request) {
            $userData = [
                'name' => $validated['name'],
                'npp_nim' => $validated['npp_nim'] ?? $user->npp_nim,
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
            ];

            if (! empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            if ($validated['email'] !== $user->email) {
                $userData['email_verified_at'] = null;
            }

            $user->update($userData);

            // Update Mahasiswa fields if user is Mahasiswa or has a Mahasiswa record
            if ($user->mahasiswa || $user->roles->contains(fn ($r) => strtolower($r->name) === 'mahasiswa')) {
                $mahasiswaData = [
                    'tempat_lahir' => $validated['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
                ];

                if ($request->hasFile('profile_photo')) {
                    $diskName = config('filesystems.default', 'public');
                    /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
                    $disk = Storage::disk($diskName);

                    $existingMhs = Mahasiswa::where('user_id', $user->id)->first();
                    if ($existingMhs && $existingMhs->profile && $disk->exists($existingMhs->profile)) {
                        $disk->delete($existingMhs->profile);
                    }

                    $mahasiswaData['profile'] = $request->file('profile_photo')->store('profiles', $diskName);
                }

                Mahasiswa::updateOrCreate(
                    ['user_id' => $user->id],
                    $mahasiswaData
                );
            }

            // Handle Digital Sign upload for Non-Mahasiswa / Dosen / Staff / Admin
            if ($request->hasFile('signature')) {
                $diskName = config('filesystems.default', 'public');
                $signaturePath = $request->file('signature')->store('signatures', $diskName);
                DigitalSign::updateOrCreate(
                    ['user_id' => $user->id],
                    ['signature' => $signaturePath]
                );
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Profil berhasil diperbarui.']);

        return redirect()->route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
