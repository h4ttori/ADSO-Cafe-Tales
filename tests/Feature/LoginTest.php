<?php

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('GET /login shows the form', function () {
    $this->get('/login')->assertStatus(200)->assertSee('form', escape: false);
});

test('GET /login shows the Cafe Tales brand', function () {
    $this->get('/login')->assertSee('Cafe Tales');
});

test('correct credentials log in and load the role permission codes into session', function () {
    $response = $this->post('/login', [
        'email' => 'admin@cafesigev.com',
        'password' => 'CafeSigev2026!',
    ]);

    $response->assertRedirect('/');
    $this->assertAuthenticated();
    expect(session('permisos'))->toHaveCount(29);
});

test('wrong password shows a generic error and leaves no session', function () {
    $response = $this->post('/login', [
        'email' => 'admin@cafesigev.com',
        'password' => 'contraseña-equivocada',
    ]);

    $response->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toBe('Usuario o contraseña incorrectos.');
    $this->assertGuest();
});

test('inactive user with correct password gets the same generic error', function () {
    Usuario::where('email', 'admin@cafesigev.com')->update(['estado' => 'inactivo']);

    $response = $this->post('/login', [
        'email' => 'admin@cafesigev.com',
        'password' => 'CafeSigev2026!',
    ]);

    expect(session('errors')->first('email'))->toBe('Usuario o contraseña incorrectos.');
    $this->assertGuest();
});

test('session id changes after authenticating', function () {
    $this->get('/login');
    $idAntes = session()->getId();

    $this->post('/login', [
        'email' => 'admin@cafesigev.com',
        'password' => 'CafeSigev2026!',
    ]);

    expect(session()->getId())->not->toBe($idAntes);
});

test('logout invalidates the session', function () {
    $this->post('/login', [
        'email' => 'admin@cafesigev.com',
        'password' => 'CafeSigev2026!',
    ]);
    $this->assertAuthenticated();

    $this->post('/logout');

    $this->assertGuest();
});

test('a guest redirected to login from a protected route returns there after logging in', function () {
    $this->get('/mi-perfil'); // guarda '/mi-perfil' en session('url.intended')

    $response = $this->post('/login', [
        'email' => 'admin@cafesigev.com',
        'password' => 'CafeSigev2026!',
    ]);

    $response->assertRedirect('/mi-perfil');
});
