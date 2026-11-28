<?php
// tests/Feature/UsuarioControllerTest.php

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('an Administrador can list, create, edit, and deactivate a usuario', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/usuarios')->assertOk();

    $this->post('/usuarios', [
        'nombre' => 'Nuevo Vendedor',
        'email' => 'nuevo.vendedor@cafesigev.com',
        'password' => 'Secreto123',
        'rol_id' => 2,
    ])->assertRedirect('/usuarios');

    $creado = Usuario::where('email', 'nuevo.vendedor@cafesigev.com')->first();
    expect($creado)->not->toBeNull();
    expect($creado->estado)->toBe('activo');

    $this->get("/usuarios/{$creado->id}/editar")->assertOk();

    $this->put("/usuarios/{$creado->id}", [
        'nombre' => 'Vendedor Renombrado',
        'email' => 'nuevo.vendedor@cafesigev.com',
        'rol_id' => 2,
    ])->assertRedirect('/usuarios');

    expect($creado->refresh()->nombre)->toBe('Vendedor Renombrado');

    $this->post("/usuarios/{$creado->id}/estado")->assertRedirect('/usuarios');
    expect($creado->refresh()->estado)->toBe('inactivo');
});

test('creating a usuario never stores or exposes the plain password', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post('/usuarios', [
        'nombre' => 'Otro Usuario',
        'email' => 'otro@cafesigev.com',
        'password' => 'Secreto123',
        'rol_id' => 2,
    ]);

    $creado = Usuario::where('email', 'otro@cafesigev.com')->first();
    expect($creado->password_hash)->not->toBe('Secreto123');
    expect(Hash::check('Secreto123', $creado->password_hash))->toBeTrue();

    $this->get("/usuarios/{$creado->id}/editar")->assertDontSee('Secreto123');
});

test('creating a usuario with a duplicate email fails validation', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $response = $this->post('/usuarios', [
        'nombre' => 'Duplicado',
        'email' => 'admin@cafesigev.com',
        'password' => 'Secreto123',
        'rol_id' => 2,
    ]);

    $response->assertSessionHasErrors('email');
});

test('a Vendedor cannot reach any usuarios route, even with a valid id', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $admin = Usuario::where('email', 'admin@cafesigev.com')->first();

    $this->get('/usuarios')->assertForbidden();
    $this->get("/usuarios/{$admin->id}/editar")->assertForbidden();
    $this->put("/usuarios/{$admin->id}", ['nombre' => 'x', 'email' => 'x@x.com', 'rol_id' => 1])->assertForbidden();
    $this->post("/usuarios/{$admin->id}/estado")->assertForbidden();
});
