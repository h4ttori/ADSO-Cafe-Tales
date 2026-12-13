<?php
// tests/Feature/RegistroControllerTest.php

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('GET /registro shows the form', function () {
    $this->get('/registro')->assertOk()->assertSee('form', escape: false);
});

test('a guest can self-register and always gets the Cliente role', function () {
    $response = $this->post('/registro', [
        'nombre' => 'Cliente Nuevo',
        'email' => 'cliente.nuevo@cafesigev.com',
        'password' => 'Secreto123',
        'password_confirmation' => 'Secreto123',
        'tipo_cuenta' => 'comprador',
        'rol_id' => 1,
    ]);

    $response->assertRedirect('/login');
    $this->assertGuest();

    $creado = Usuario::where('email', 'cliente.nuevo@cafesigev.com')->first();
    expect($creado)->not->toBeNull();
    expect($creado->rol->nombre)->toBe('Cliente');
});

test('registering with a duplicate email fails validation', function () {
    $response = $this->post('/registro', [
        'nombre' => 'Duplicado',
        'email' => 'admin@cafesigev.com',
        'password' => 'Secreto123',
        'password_confirmation' => 'Secreto123',
        'tipo_cuenta' => 'comprador',
    ]);

    $response->assertSessionHasErrors('email');
});

test('registering with mismatched password confirmation fails', function () {
    $response = $this->post('/registro', [
        'nombre' => 'Mismatch',
        'email' => 'mismatch@cafesigev.com',
        'password' => 'Secreto123',
        'password_confirmation' => 'Otra12345',
        'tipo_cuenta' => 'comprador',
    ]);

    $response->assertSessionHasErrors('password');
});

test('an authenticated user cannot access /registro', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/registro')->assertRedirect('/');
});

test('the form offers the buyer and seller options', function () {
    $this->get('/registro')
        ->assertOk()
        ->assertSee('name="tipo_cuenta"', escape: false)
        ->assertSee('value="comprador"', escape: false)
        ->assertSee('value="vendedor"', escape: false);
});

test('a guest can register as a seller and gets an active Vendedor account', function () {
    $response = $this->post('/registro', [
        'nombre' => 'Caficultor Nuevo',
        'email' => 'caficultor.nuevo@cafesigev.com',
        'password' => 'Secreto123',
        'password_confirmation' => 'Secreto123',
        'tipo_cuenta' => 'vendedor',
    ]);

    $response->assertRedirect('/login');
    $this->assertGuest();

    $creado = Usuario::where('email', 'caficultor.nuevo@cafesigev.com')->first();
    expect($creado->rol->nombre)->toBe('Vendedor');
    expect($creado->estado)->toBe('activo');

    $this->post('/login', ['email' => 'caficultor.nuevo@cafesigev.com', 'password' => 'Secreto123']);
    $this->assertAuthenticatedAs($creado);
});

test('a tampered rol_id cannot turn a seller registration into an Administrador', function () {
    $this->post('/registro', [
        'nombre' => 'Tramposo',
        'email' => 'tramposo@cafesigev.com',
        'password' => 'Secreto123',
        'password_confirmation' => 'Secreto123',
        'tipo_cuenta' => 'vendedor',
        'rol_id' => 1,
    ]);

    expect(Usuario::where('email', 'tramposo@cafesigev.com')->first()->rol->nombre)->toBe('Vendedor');
});

test('registering without a valid tipo_cuenta fails validation', function (?string $tipo) {
    $datos = [
        'nombre' => 'Sin Tipo',
        'email' => 'sin.tipo@cafesigev.com',
        'password' => 'Secreto123',
        'password_confirmation' => 'Secreto123',
    ];
    if ($tipo !== null) {
        $datos['tipo_cuenta'] = $tipo;
    }

    $this->post('/registro', $datos)->assertSessionHasErrors('tipo_cuenta');
    expect(Usuario::where('email', 'sin.tipo@cafesigev.com')->exists())->toBeFalse();
})->with([null, 'administrador', 'Administrador']);

test('after registering, the login page shows the success message', function () {
    $this->followingRedirects()->post('/registro', [
        'nombre' => 'Con Aviso',
        'email' => 'con.aviso@cafesigev.com',
        'password' => 'Secreto123',
        'password_confirmation' => 'Secreto123',
        'tipo_cuenta' => 'comprador',
    ])->assertSee('Cuenta creada. Ya puedes iniciar sesión.');
});
