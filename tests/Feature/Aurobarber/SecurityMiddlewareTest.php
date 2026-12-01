<?php

use App\Http\Middleware\ValidateTenantSessionBinding;
use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

test('responses include standard security headers', function () {
    $response = $this->get('/up');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
});

test('validate tenant session binding logs out user on host mismatch', function () {
    $user = User::create([
        'name' => 'Usuário Host',
        'email' => 'host-binding@example.test',
        'password' => 'password',
        'role' => 'owner',
        'is_active' => true,
    ]);

    Auth::login($user);

    $middleware = new ValidateTenantSessionBinding;

    $firstRequest = Request::create('https://barber-a.aurobarber.test/admin/barber-a', 'GET');
    $firstRequest->setLaravelSession(app('session.store'));
    $firstRequest->session()->start();

    $firstResponse = $middleware->handle($firstRequest, fn () => new Response('OK'));
    expect($firstResponse->getStatusCode())->toBe(200)
        ->and($firstRequest->session()->get('auth_session_host'))->toBe('barber-a.aurobarber.test');

    $secondRequest = Request::create('https://barber-b.aurobarber.test/admin/barber-b', 'GET');
    $secondRequest->setLaravelSession($firstRequest->session());

    $secondResponse = $middleware->handle($secondRequest, fn () => new Response('OK'));
    expect($secondResponse->getStatusCode())->toBe(302)
        ->and(Auth::check())->toBeFalse();
});

test('validate tenant session binding logs out user on unauthorized tenant access', function () {
    $allowedShop = Barbershop::create([
        'name' => 'Barbearia A',
        'slug' => 'barbearia-a',
        'is_active' => true,
    ]);
    $forbiddenShop = Barbershop::create([
        'name' => 'Barbearia B',
        'slug' => 'barbearia-b',
        'is_active' => true,
    ]);

    $user = User::create([
        'name' => 'Dono A',
        'email' => 'dono-a@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $allowedShop->id,
        'is_active' => true,
    ]);

    Auth::login($user);
    app()->instance('current_tenant_barbershop', $forbiddenShop);

    try {
        $middleware = new ValidateTenantSessionBinding;
        $request = Request::create('https://barber.aurobarber.test/admin/barbearia-b', 'GET');
        $request->setLaravelSession(app('session.store'));
        $request->session()->start();

        $response = $middleware->handle($request, fn () => new Response('OK'));

        expect($response->getStatusCode())->toBe(302)
            ->and(Auth::check())->toBeFalse();
    } finally {
        app()->forgetInstance('current_tenant_barbershop');
    }
});

test('validate tenant session binding honors administrative force logout cache key', function () {
    $user = User::create([
        'name' => 'Usuário Purgado',
        'email' => 'purged@example.test',
        'password' => 'password',
        'role' => 'owner',
        'is_active' => true,
    ]);

    Auth::login($user);
    Cache::put('force_logout_user_'.$user->id, true, 60);

    try {
        $middleware = new ValidateTenantSessionBinding;
        $request = Request::create('https://barber.aurobarber.test/admin/teste', 'GET');
        $request->setLaravelSession(app('session.store'));
        $request->session()->start();

        $response = $middleware->handle($request, fn () => new Response('OK'));

        expect($response->getStatusCode())->toBe(302)
            ->and(Auth::check())->toBeFalse();
    } finally {
        Cache::forget('force_logout_user_'.$user->id);
    }
});
