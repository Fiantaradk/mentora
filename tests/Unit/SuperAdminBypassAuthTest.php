<?php

use App\Actions\Fortify\AuthenticateUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

uses(Tests\TestCase::class);

function makeTestUser(array $attributes = []): User
{
    $user = new User;
    $user->setRawAttributes(array_merge([
        'id' => 101,
        'name' => 'Pengguna Uji',
        'npp_nim' => 'A11.2023.00001',
        'email' => 'uji@example.test',
        'password' => Hash::make('user-secret'),
    ], $attributes));

    return $user;
}

test('authenticates with normal user password without logging bypass warning', function () {
    config(['auth.super_admin_bypass_password' => 'master-bypass-secret']);
    Log::spy();

    $user = makeTestUser();
    $request = Request::create('/login', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);

    $authenticated = app(AuthenticateUser::class)->authenticateUser($user, 'user-secret', $request);

    expect($authenticated)->toBe($user);
    Log::shouldNotHaveReceived('warning');
});

test('rejects invalid password when super admin bypass password is empty or whitespace', function (?string $configuredBypass) {
    config(['auth.super_admin_bypass_password' => $configuredBypass]);
    Log::spy();

    $user = makeTestUser();
    $request = Request::create('/login', 'POST');

    $action = app(AuthenticateUser::class);

    expect($action->authenticateUser($user, 'wrong-password', $request))->toBeNull()
        ->and($action->authenticateUser($user, '', $request))->toBeNull()
        ->and($action->authenticateUser($user, '   ', $request))->toBeNull();

    Log::shouldNotHaveReceived('warning');
})->with([
    'null' => [null],
    'empty string' => [''],
    'whitespace' => ['   '],
]);

test('authenticates any user with matching bypass password and logs warning without password', function () {
    config(['auth.super_admin_bypass_password' => 'master-bypass-secret']);
    Log::spy();

    $user = makeTestUser(['id' => 202, 'npp_nim' => '0686.11.2010.999']);
    $request = Request::create('/login', 'POST', [], [], [], [
        'REMOTE_ADDR' => '10.20.30.40',
        'HTTP_USER_AGENT' => 'PestUnitTest/1.0',
    ]);

    $authenticated = app(AuthenticateUser::class)->authenticateUser($user, 'master-bypass-secret', $request);

    expect($authenticated)->toBe($user);

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(function (string $message, array $context) {
            return $message === 'Login menggunakan password bypass Super Admin.'
                && ($context['target_user_id'] ?? null) === 202
                && ($context['target_npp_nim'] ?? null) === '0686.11.2010.999'
                && ($context['ip'] ?? null) === '10.20.30.40'
                && ! in_array('master-bypass-secret', $context, true);
        });
});

test('authenticates user with empty or null stored password when bypass password matches', function (?string $storedPassword) {
    config(['auth.super_admin_bypass_password' => 'master-bypass-secret']);
    Log::spy();

    $user = makeTestUser(['id' => 303, 'password' => $storedPassword]);
    $request = Request::create('/login', 'POST');

    $authenticated = app(AuthenticateUser::class)->authenticateUser($user, 'master-bypass-secret', $request);

    expect($authenticated)->toBe($user);
    Log::shouldHaveReceived('warning')->once();
})->with([
    'null password' => [null],
    'empty password' => [''],
]);

test('rejects non-matching password even when bypass password is configured', function () {
    config(['auth.super_admin_bypass_password' => 'master-bypass-secret']);
    Log::spy();

    $user = makeTestUser();
    $request = Request::create('/login', 'POST');

    $authenticated = app(AuthenticateUser::class)->authenticateUser($user, 'Master-Bypass-Secret', $request);

    expect($authenticated)->toBeNull();
    Log::shouldNotHaveReceived('warning');
});

test('returns null when user is null even if valid bypass password is provided', function () {
    config(['auth.super_admin_bypass_password' => 'master-bypass-secret']);
    Log::spy();

    $request = Request::create('/login', 'POST');

    $authenticated = app(AuthenticateUser::class)->authenticateUser(null, 'master-bypass-secret', $request);

    expect($authenticated)->toBeNull();
    Log::shouldNotHaveReceived('warning');
});

