<?php
// tests/Feature/PerfilClienteControllerTest.php

use App\Models\Cliente;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
});

function datosPerfil(int $tipoDocumentoId, array $overrides = []): array
{
    return array_merge([
        'tipo_documento_id' => $tipoDocumentoId,
        'documento' => '800100200',
        'nombre' => 'Cliente Autoservicio',
        'telefono' => '3009876543',
        'email' => 'autoservicio@example.com',
        'direccion' => 'Carrera 7 # 12-34',
    ], $overrides);
}

test('a Cliente without a ficha sees the create form at GET /mi-perfil', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.uno@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.uno@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/mi-perfil')->assertOk()->assertSee('name="documento"', false);
});

test('a Cliente creates their ficha via POST /mi-perfil and it is linked to their usuario_id', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.uno@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $usuario = Usuario::where('email', 'cliente.uno@cafesigev.com')->first();
    $this->post('/login', ['email' => 'cliente.uno@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->post('/mi-perfil', datosPerfil($this->ccId))->assertRedirect('/mi-perfil');

    $ficha = Cliente::where('documento', '800100200')->first();
    expect($ficha)->not->toBeNull();
    expect($ficha->usuario_id)->toBe($usuario->id);
    expect($ficha->estado)->toBe('activo');
});

test('a Cliente with a ficha sees the edit form with tipo_documento and documento as read-only text', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.uno@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $usuarioId = DB::table('usuarios')->where('email', 'cliente.uno@cafesigev.com')->value('id');
    DB::table('clientes')->insert(datosPerfil($this->ccId, ['usuario_id' => $usuarioId, 'estado' => 'activo']));

    $this->post('/login', ['email' => 'cliente.uno@cafesigev.com', 'password' => 'Cliente2026!']);

    $response = $this->get('/mi-perfil');

    $response->assertOk()->assertSee('800100200')->assertDontSee('name="documento"', false);
});

test('PUT /mi-perfil updates nombre, telefono, email, and direccion', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.uno@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $usuarioId = DB::table('usuarios')->where('email', 'cliente.uno@cafesigev.com')->value('id');
    DB::table('clientes')->insert(datosPerfil($this->ccId, ['usuario_id' => $usuarioId, 'estado' => 'activo']));
    $ficha = Cliente::where('documento', '800100200')->first();

    $this->post('/login', ['email' => 'cliente.uno@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->put('/mi-perfil', datosPerfil($this->ccId, ['nombre' => 'Nombre Actualizado']))
        ->assertRedirect('/mi-perfil');

    expect($ficha->refresh()->nombre)->toBe('Nombre Actualizado');
});

test('PUT /mi-perfil ignores tipo_documento_id, documento, and estado even if submitted', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.uno@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $usuarioId = DB::table('usuarios')->where('email', 'cliente.uno@cafesigev.com')->value('id');
    $nitId = DB::table('tipos_documento')->where('codigo', 'NIT')->value('id');
    DB::table('clientes')->insert(datosPerfil($this->ccId, ['usuario_id' => $usuarioId, 'estado' => 'activo']));
    $ficha = Cliente::where('documento', '800100200')->first();

    $this->post('/login', ['email' => 'cliente.uno@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->put('/mi-perfil', datosPerfil($nitId, [
        'documento' => '999999999', 'estado' => 'inactivo', 'nombre' => 'Nombre Actualizado',
    ]))->assertRedirect('/mi-perfil');

    $ficha->refresh();
    expect($ficha->tipo_documento_id)->toBe($this->ccId);
    expect($ficha->documento)->toBe('800100200');
    expect($ficha->estado)->toBe('activo');
});

test('a Cliente with an inactive ficha can still update it via PUT /mi-perfil', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.uno@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $usuarioId = DB::table('usuarios')->where('email', 'cliente.uno@cafesigev.com')->value('id');
    DB::table('clientes')->insert(datosPerfil($this->ccId, ['usuario_id' => $usuarioId, 'estado' => 'inactivo']));
    $ficha = Cliente::where('documento', '800100200')->first();

    $this->post('/login', ['email' => 'cliente.uno@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->put('/mi-perfil', datosPerfil($this->ccId, ['nombre' => 'Nombre Actualizado']))
        ->assertRedirect('/mi-perfil');

    expect($ficha->refresh()->nombre)->toBe('Nombre Actualizado');
});

test('an Administrador or Vendedor can also create and edit their own ficha via /mi-perfil', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/mi-perfil')->assertOk();
    $this->post('/mi-perfil', datosPerfil($this->ccId))->assertRedirect('/mi-perfil');

    $admin = Usuario::where('email', 'admin@cafesigev.com')->first();
    $ficha = Cliente::where('documento', '800100200')->first();
    expect($ficha->usuario_id)->toBe($admin->id);

    $this->put('/mi-perfil', datosPerfil($this->ccId, ['nombre' => 'Admin Renombrado']))
        ->assertRedirect('/mi-perfil');
    expect($ficha->refresh()->nombre)->toBe('Admin Renombrado');
});

test('POST /mi-perfil fails with 409 when the user already has a ficha', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.uno@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $usuarioId = DB::table('usuarios')->where('email', 'cliente.uno@cafesigev.com')->value('id');
    DB::table('clientes')->insert(datosPerfil($this->ccId, ['usuario_id' => $usuarioId, 'estado' => 'activo']));

    $this->post('/login', ['email' => 'cliente.uno@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->post('/mi-perfil', datosPerfil($this->ccId, ['documento' => '800100299']))
        ->assertStatus(409);

    expect(Cliente::where('usuario_id', $usuarioId)->count())->toBe(1);
});
