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
    ]);

    $response->assertSessionHasErrors('email');
});

test('registering with mismatched password confirmation fails', function () {
    $response = $this->post('/registro', [
        'nombre' => 'Mismatch',
        'email' => 'mismatch@cafesigev.com',
        'password' => 'Secreto123',
        'password_confirmation' => 'Otra12345',
    ]);

    $response->assertSessionHasErrors('password');
});

test('an authenticated user cannot access /registro', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/registro')->assertRedirect('/');
});
